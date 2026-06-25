<?php
/**
 * engine/poules.php — Génération des poules (round-robin).
 *
 * Logique pure : reçoit une PDO, ne fait aucun I/O HTTP.
 * Répartit les équipes VALIDÉES en poules équilibrées (écart ≤ 1 équipe),
 * crée les lignes poule_equipes et tous les matchs round-robin.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Taille de poule visée (4 = standard beer pong). nb_poules = ceil(n / cible). */
const TAILLE_POULE_CIBLE = 4;

/**
 * Génère les poules d'un tournoi à partir de ses équipes validées.
 * Passe l'état du tournoi à 'poules'.
 *
 * @return array Résumé : ['nb_poules'=>int, 'poules'=>[['id','nom','equipes'=>[ids]]]]
 * @throws RuntimeException si déjà généré, ou moins de 2 équipes validées.
 */
function genererPoules(PDO $db, int $tournoiId): array
{
    // Garde-fou : pas de double génération.
    $st = $db->prepare('SELECT COUNT(*) FROM poules WHERE tournoi_id = ?');
    $st->execute([$tournoiId]);
    if ((int) $st->fetchColumn() > 0) {
        throw new RuntimeException('Les poules existent déjà pour ce tournoi.');
    }

    // Équipes validées, ordre d'inscription (déterministe).
    $st = $db->prepare(
        "SELECT id FROM equipes
         WHERE tournoi_id = ? AND statut = 'validee'
         ORDER BY id ASC"
    );
    $st->execute([$tournoiId]);
    $equipes = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));

    $n = count($equipes);
    if ($n < 2) {
        throw new RuntimeException("Au moins 2 équipes validées sont nécessaires (trouvé: {$n}).");
    }

    $nbPoules = max(1, (int) ceil($n / TAILLE_POULE_CIBLE));

    // Répartition serpentin par modulo => écart ≤ 1 garanti.
    $repartition = array_fill(0, $nbPoules, []);
    foreach ($equipes as $i => $eqId) {
        $repartition[$i % $nbPoules][] = $eqId;
    }

    $resume = ['nb_poules' => $nbPoules, 'poules' => []];

    $insPoule   = $db->prepare('INSERT INTO poules (tournoi_id, nom) VALUES (?, ?)');
    // rang initial séquentiel (1,2,3...) : évite des rangs NULL avant le 1er score.
    $insPE      = $db->prepare(
        'INSERT INTO poule_equipes (poule_id, equipe_id, rang) VALUES (?, ?, ?)'
    );
    $insMatch   = $db->prepare(
        "INSERT INTO matchs (tournoi_id, phase, poule_id, equipe_a_id, equipe_b_id, statut)
         VALUES (?, 'poule', ?, ?, ?, 'a_jouer')"
    );

    $db->beginTransaction();
    try {
        foreach ($repartition as $idx => $membres) {
            $nomPoule = 'Poule ' . chr(65 + $idx);          // Poule A, B, C...
            $insPoule->execute([$tournoiId, $nomPoule]);
            $pouleId = (int) $db->lastInsertId();

            foreach ($membres as $rangInit => $eqId) {
                $insPE->execute([$pouleId, $eqId, $rangInit + 1]);
            }

            // Round-robin : chaque paire de la poule s'affronte une fois.
            $m = count($membres);
            for ($a = 0; $a < $m; $a++) {
                for ($b = $a + 1; $b < $m; $b++) {
                    $insMatch->execute([$tournoiId, $pouleId, $membres[$a], $membres[$b]]);
                }
            }

            $resume['poules'][] = [
                'id'      => $pouleId,
                'nom'     => $nomPoule,
                'equipes' => $membres,
            ];
        }

        $db->prepare("UPDATE tournois SET etat = 'poules' WHERE id = ?")
           ->execute([$tournoiId]);

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return $resume;
}

/** Vrai si tous les matchs de poule du tournoi sont terminés (et qu'il y en a). */
function poulesTerminees(PDO $db, int $tournoiId): bool
{
    $st = $db->prepare(
        "SELECT
            SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) AS finis,
            COUNT(*) AS total
         FROM matchs
         WHERE tournoi_id = ? AND phase = 'poule'"
    );
    $st->execute([$tournoiId]);
    $row = $st->fetch();
    $total = (int) ($row['total'] ?? 0);
    return $total > 0 && (int) $row['finis'] === $total;
}
