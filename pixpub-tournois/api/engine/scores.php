<?php
/**
 * engine/scores.php — Saisie de score, propagation bracket et rollback.
 *
 * saisirScore  : valide, fixe le vainqueur, journalise (audit_scores), puis
 *                recalcule le classement (poule) ou propage le vainqueur (bracket).
 * annulerScore : rollback sûr. Refuse l'annulation tant que le match suivant
 *                (où le vainqueur a été propagé) a déjà commencé/été joué.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/classement.php';

/** Charge un match avec champs numériques typés, ou null. */
function chargerMatch(PDO $db, int $matchId): ?array
{
    $st = $db->prepare('SELECT * FROM matchs WHERE id = ?');
    $st->execute([$matchId]);
    $m = $st->fetch();
    if (!$m) return null;
    foreach (['id','tournoi_id','poule_id','round','position_bracket',
              'equipe_a_id','equipe_b_id','score_a','score_b','vainqueur_id',
              'match_suivant_id','table_num'] as $k) {
        $m[$k] = isset($m[$k]) && $m[$k] !== null ? (int) $m[$k] : null;
    }
    return $m;
}

/** Écrit le vainqueur d'un match dans le slot du match suivant (bracket). */
function propagerVainqueur(PDO $db, array $match, int $vainqueurId): void
{
    if (empty($match['match_suivant_id']) || empty($match['slot_suivant'])) return;
    $col = $match['slot_suivant'] === 'a' ? 'equipe_a_id' : 'equipe_b_id';
    $db->prepare("UPDATE matchs SET {$col} = ? WHERE id = ?")
       ->execute([$vainqueurId, $match['match_suivant_id']]);
}

/** Retire le vainqueur du slot du match suivant (rollback bracket). */
function depropagerVainqueur(PDO $db, array $match): void
{
    if (empty($match['match_suivant_id']) || empty($match['slot_suivant'])) return;
    $col = $match['slot_suivant'] === 'a' ? 'equipe_a_id' : 'equipe_b_id';
    $db->prepare("UPDATE matchs SET {$col} = NULL WHERE id = ?")
       ->execute([$match['match_suivant_id']]);
}

/**
 * Saisit (ou corrige) le score d'un match.
 *
 * @throws RuntimeException sur match introuvable, équipes manquantes, score
 *         invalide, ou correction bloquée par un match suivant déjà joué.
 */
function saisirScore(PDO $db, int $matchId, int $a, int $b, ?int $staffId = null): array
{
    $m = chargerMatch($db, $matchId);
    if (!$m) throw new RuntimeException('Match introuvable.');

    if ($a < 0 || $b < 0) {
        throw new RuntimeException('Les scores doivent être positifs.');
    }
    if ($m['equipe_a_id'] === null || $m['equipe_b_id'] === null) {
        throw new RuntimeException('Les deux équipes doivent être déterminées avant la saisie.');
    }

    $estBracket = $m['phase'] === 'bracket';
    if ($estBracket && $a === $b) {
        throw new RuntimeException('Un match de bracket ne peut pas être nul : il faut un vainqueur.');
    }

    // Vainqueur (null = nul, possible uniquement en poule)
    $vainqueur = null;
    if ($a > $b)      $vainqueur = $m['equipe_a_id'];
    elseif ($b > $a)  $vainqueur = $m['equipe_b_id'];

    $estCorrection = $m['statut'] === 'termine';

    // Garde-fou bracket : interdit de corriger si le match suivant a déjà avancé.
    if ($estBracket && $estCorrection && !empty($m['match_suivant_id'])) {
        $suivant = chargerMatch($db, (int) $m['match_suivant_id']);
        if ($suivant && $suivant['statut'] !== 'a_jouer') {
            throw new RuntimeException(
                "Impossible de corriger : le match suivant a déjà commencé. Annulez-le d'abord."
            );
        }
    }

    $db->beginTransaction();
    try {
        // Journal d'audit
        $db->prepare(
            'INSERT INTO audit_scores
               (match_id, ancien_score_a, ancien_score_b, ancien_vainqueur_id,
                nouveau_score_a, nouveau_score_b, nouveau_vainqueur_id, action, staff_id)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([
            $matchId, $m['score_a'], $m['score_b'], $m['vainqueur_id'],
            $a, $b, $vainqueur,
            $estCorrection ? 'correction' : 'saisie', $staffId,
        ]);

        // Mise à jour du match
        $db->prepare(
            "UPDATE matchs SET score_a = ?, score_b = ?, vainqueur_id = ?, statut = 'termine'
             WHERE id = ?"
        )->execute([$a, $b, $vainqueur, $matchId]);

        if ($estBracket) {
            // (Re)propage le vainqueur dans le match suivant.
            if ($vainqueur !== null) propagerVainqueur($db, $m, (int) $vainqueur);
        } else {
            // Poule : recalcule le classement.
            calculerClassementPoule($db, (int) $m['poule_id']);
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return ['match_id' => $matchId, 'vainqueur_id' => $vainqueur, 'correction' => $estCorrection];
}

/**
 * Annule le score d'un match (retour à 'a_jouer').
 * Bracket : refuse si le match suivant a déjà commencé/été joué.
 *
 * @throws RuntimeException
 */
function annulerScore(PDO $db, int $matchId, ?int $staffId = null): array
{
    $m = chargerMatch($db, $matchId);
    if (!$m) throw new RuntimeException('Match introuvable.');
    if ($m['statut'] !== 'termine') {
        throw new RuntimeException("Ce match n'a pas de score à annuler.");
    }

    $estBracket = $m['phase'] === 'bracket';
    if ($estBracket && !empty($m['match_suivant_id'])) {
        $suivant = chargerMatch($db, (int) $m['match_suivant_id']);
        if ($suivant && $suivant['statut'] !== 'a_jouer') {
            throw new RuntimeException(
                "Impossible d'annuler : le match suivant a déjà commencé. Annulez-le d'abord."
            );
        }
    }

    $db->beginTransaction();
    try {
        $db->prepare(
            'INSERT INTO audit_scores
               (match_id, ancien_score_a, ancien_score_b, ancien_vainqueur_id,
                action, staff_id)
             VALUES (?,?,?,?,?,?)'
        )->execute([
            $matchId, $m['score_a'], $m['score_b'], $m['vainqueur_id'],
            'annulation', $staffId,
        ]);

        if ($estBracket) {
            depropagerVainqueur($db, $m);
        }

        $db->prepare(
            "UPDATE matchs SET score_a = NULL, score_b = NULL, vainqueur_id = NULL,
                    statut = 'a_jouer' WHERE id = ?"
        )->execute([$matchId]);

        if (!$estBracket) {
            calculerClassementPoule($db, (int) $m['poule_id']);
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return ['match_id' => $matchId, 'statut' => 'a_jouer'];
}

/** Termine le tournoi si la finale est jouée. */
function terminerTournoi(PDO $db, int $tournoiId): void
{
    $db->prepare("UPDATE tournois SET etat = 'termine' WHERE id = ?")->execute([$tournoiId]);
}
