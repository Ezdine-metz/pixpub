<?php
/**
 * engine/bracket.php — Génération de l'arbre à élimination directe.
 *
 * Prend les nb_qualifies_par_poule premiers de chaque poule (rang effectif),
 * construit un arbre complet de taille puissance de 2 ≥ nb qualifiés, insère
 * les byes pour les têtes de série, et remplit match_suivant_id / slot_suivant
 * (chaque match sait où envoyer son vainqueur).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/poules.php';
require_once __DIR__ . '/classement.php';
require_once __DIR__ . '/scores.php';

/**
 * Génère le bracket d'un tournoi. Passe l'état à 'bracket'.
 *
 * @return array ['taille'=>int, 'nb_qualifies'=>int, 'rounds'=>int, 'byes'=>int]
 * @throws RuntimeException si poules non terminées, bracket déjà généré, ou <2 qualifiés.
 */
function genererBracket(PDO $db, int $tournoiId): array
{
    // Garde-fou double génération.
    $st = $db->prepare("SELECT COUNT(*) FROM matchs WHERE tournoi_id = ? AND phase = 'bracket'");
    $st->execute([$tournoiId]);
    if ((int) $st->fetchColumn() > 0) {
        throw new RuntimeException('Le bracket existe déjà pour ce tournoi.');
    }
    if (!poulesTerminees($db, $tournoiId)) {
        throw new RuntimeException('Toutes les poules doivent être terminées avant de générer le bracket.');
    }

    // nb qualifiés par poule
    $st = $db->prepare('SELECT nb_qualifies_par_poule FROM tournois WHERE id = ?');
    $st->execute([$tournoiId]);
    $nbQ = max(1, (int) $st->fetchColumn());

    // Poules du tournoi, dans l'ordre
    $st = $db->prepare('SELECT id FROM poules WHERE tournoi_id = ? ORDER BY id ASC');
    $st->execute([$tournoiId]);
    $poules = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));

    // Recalcule chaque poule puis prend les qualifiés (rang effectif).
    // Seeding par « niveau » : tous les 1ers, puis tous les 2es, etc.
    // => les têtes de série (vainqueurs de poule) sont réparties.
    $parRang = [];   // parRang[rang] = [equipe_id, ...]
    foreach ($poules as $pid) {
        calculerClassementPoule($db, $pid);
        $classe = lireClassementPoule($db, $pid);   // ordonné par rang effectif
        $pris = 0;
        foreach ($classe as $row) {
            if ($pris >= $nbQ) break;
            $pris++;
            $parRang[$pris][] = (int) $row['equipe_id'];
        }
    }
    ksort($parRang);
    $seeds = [];     // liste ordonnée des équipes par force (seed 1 = meilleur)
    foreach ($parRang as $liste) {
        foreach ($liste as $eqId) $seeds[] = $eqId;
    }

    $nbQual = count($seeds);
    if ($nbQual < 2) {
        throw new RuntimeException("Au moins 2 qualifiés sont nécessaires (trouvé: {$nbQual}).");
    }

    // Taille = puissance de 2 ≥ nb qualifiés
    $taille = 1;
    while ($taille < $nbQual) $taille <<= 1;
    $rounds = (int) round(log($taille, 2));
    $byes = $taille - $nbQual;

    // Position des seeds dans les slots du 1er tour (algo de bracket standard).
    $slotsSeeds = ordreSeeds($taille);   // ex. taille 8 => [1,8,5,4,3,6,7,2]

    $db->beginTransaction();
    try {
        // 1) Crée tous les matchs, round par round, et mémorise les ids.
        $insMatch = $db->prepare(
            "INSERT INTO matchs (tournoi_id, phase, round, position_bracket, statut)
             VALUES (?, 'bracket', ?, ?, 'a_jouer')"
        );
        $matchIds = [];   // [round][position] = id
        for ($r = 1; $r <= $rounds; $r++) {
            $nbMatchs = (int) ($taille / (2 ** $r));
            for ($p = 0; $p < $nbMatchs; $p++) {
                $insMatch->execute([$tournoiId, $r, $p]);
                $matchIds[$r][$p] = (int) $db->lastInsertId();
            }
        }

        // 2) Liens de propagation : match[r][p] -> match[r+1][p/2], slot a/b.
        $updLien = $db->prepare(
            'UPDATE matchs SET match_suivant_id = ?, slot_suivant = ? WHERE id = ?'
        );
        for ($r = 1; $r < $rounds; $r++) {
            foreach ($matchIds[$r] as $p => $mid) {
                $suivant = $matchIds[$r + 1][intdiv($p, 2)];
                $slot = ($p % 2 === 0) ? 'a' : 'b';
                $updLien->execute([$suivant, $slot, $mid]);
            }
        }

        // 3) Remplit le 1er tour avec les équipes selon le seeding.
        $seedVersEquipe = static function (int $seed) use ($seeds): ?int {
            return ($seed >= 1 && $seed <= count($seeds)) ? $seeds[$seed - 1] : null;
        };
        $updEquipes = $db->prepare(
            'UPDATE matchs SET equipe_a_id = ?, equipe_b_id = ? WHERE id = ?'
        );
        $nbMatchsR1 = (int) ($taille / 2);
        $byeMatchs = [];   // matchs du 1er tour à résoudre (bye) après commit logique
        for ($p = 0; $p < $nbMatchsR1; $p++) {
            $seedA = $slotsSeeds[2 * $p];
            $seedB = $slotsSeeds[2 * $p + 1];
            $eqA = $seedVersEquipe($seedA);
            $eqB = $seedVersEquipe($seedB);
            $updEquipes->execute([$eqA, $eqB, $matchIds[1][$p]]);
            if ($eqA === null xor $eqB === null) {
                $byeMatchs[] = $matchIds[1][$p];   // exactement un présent => bye
            }
        }

        // 4) État du tournoi -> bracket
        $db->prepare("UPDATE tournois SET etat = 'bracket' WHERE id = ?")->execute([$tournoiId]);

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    // 5) Résout les byes (hors transaction de structure) : le présent passe.
    foreach ($byeMatchs as $mid) {
        resoudreBye($db, $mid);
    }

    return [
        'taille'       => $taille,
        'nb_qualifies' => $nbQual,
        'rounds'       => $rounds,
        'byes'         => $byes,
    ];
}

/**
 * Ordre des numéros de seed pour chaque slot du 1er tour (bracket standard).
 * Ex. taille 8 -> [1,8,5,4,3,6,7,2] : slots (0,1)=1v8, (2,3)=5v4, ...
 */
function ordreSeeds(int $taille): array
{
    $pls = [1, 2];
    while (count($pls) < $taille) {
        $somme = count($pls) * 2 + 1;
        $out = [];
        foreach ($pls as $s) {
            $out[] = $s;
            $out[] = $somme - $s;
        }
        $pls = $out;
    }
    return $pls;
}

/**
 * Résout un match « bye » du 1er tour : l'équipe présente est déclarée
 * vainqueur et propagée au match suivant, sans score.
 */
function resoudreBye(PDO $db, int $matchId): void
{
    $m = chargerMatch($db, $matchId);
    if (!$m) return;
    $vainqueur = $m['equipe_a_id'] ?? null;
    if ($vainqueur === null) $vainqueur = $m['equipe_b_id'] ?? null;
    if ($vainqueur === null) return;

    $db->prepare(
        "UPDATE matchs SET vainqueur_id = ?, statut = 'termine' WHERE id = ?"
    )->execute([$vainqueur, $matchId]);

    propagerVainqueur($db, $m, (int) $vainqueur);
}
