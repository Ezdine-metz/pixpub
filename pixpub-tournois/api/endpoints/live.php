<?php
/**
 * endpoints/live.php — GET /api/live/{tournoi_id}
 *
 * Renvoie UN SEUL JSON suffisant pour dessiner tout l'écran TV (lecture seule,
 * interrogé en polling ~4 s). Voir le contrat dans api/stubs/live.json.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../engine/classement.php';

/** Libellé d'un round bracket selon le nombre de matchs qu'il contient. */
function libelle_round(int $nbMatchs): string
{
    switch ($nbMatchs) {
        case 1:  return 'Finale';
        case 2:  return 'Demi-finales';
        case 4:  return 'Quarts de finale';
        case 8:  return '8es de finale';
        case 16: return '16es de finale';
        default: return "Tour ({$nbMatchs} matchs)";
    }
}

function live_payload(PDO $db, int $tournoiId): void
{
    $st = $db->prepare('SELECT * FROM tournois WHERE id = ?');
    $st->execute([$tournoiId]);
    $t = $st->fetch();
    if (!$t || $t['etat'] === 'brouillon') json_error('Tournoi introuvable', 404);

    // Map equipe_id => nom_equipe (pour résoudre les noms partout).
    $st = $db->prepare('SELECT id, nom_equipe FROM equipes WHERE tournoi_id = ?');
    $st->execute([$tournoiId]);
    $noms = [];
    foreach ($st->fetchAll() as $e) $noms[(int) $e['id']] = $e['nom_equipe'];
    $nom = fn($id) => $id !== null && isset($noms[(int) $id]) ? $noms[(int) $id] : null;

    $etat = $t['etat'];

    /* ---- Bracket (groupé par round) ---- */
    $bracket = [];
    $roundsInfo = [];   // round => nb matchs
    if (in_array($etat, ['bracket', 'termine'], true)) {
        $st = $db->prepare(
            "SELECT * FROM matchs WHERE tournoi_id = ? AND phase = 'bracket'
             ORDER BY round ASC, position_bracket ASC"
        );
        $st->execute([$tournoiId]);
        $parRound = [];
        foreach ($st->fetchAll() as $m) {
            $parRound[(int) $m['round']][] = $m;
        }
        foreach ($parRound as $r => $matchs) {
            $roundsInfo[$r] = count($matchs);
            $items = [];
            foreach ($matchs as $m) {
                $items[] = [
                    'id'           => (int) $m['id'],
                    'position'     => (int) $m['position_bracket'],
                    'equipe_a'     => $nom($m['equipe_a_id']),
                    'equipe_b'     => $nom($m['equipe_b_id']),
                    'score_a'      => $m['score_a'] !== null ? (int) $m['score_a'] : null,
                    'score_b'      => $m['score_b'] !== null ? (int) $m['score_b'] : null,
                    'vainqueur_id' => $m['vainqueur_id'] !== null ? (int) $m['vainqueur_id'] : null,
                    'statut'       => $m['statut'],
                ];
            }
            $bracket[] = ['round' => $r, 'round_label' => libelle_round(count($matchs)), 'matchs' => $items];
        }
    }

    /* ---- Phase label ---- */
    $phaseLabels = [
        'inscriptions_ouvertes' => 'Inscriptions ouvertes',
        'inscriptions_fermees'  => 'Inscriptions fermées',
        'poules'                => 'Phase de poules',
        'termine'               => 'Tournoi terminé',
    ];
    $phaseLabel = $phaseLabels[$etat] ?? 'Tournoi';
    if ($etat === 'bracket') {
        // libellé du round courant (premier round non terminé)
        $phaseLabel = 'Phase finale';
        foreach ($bracket as $rg) {
            $reste = array_filter($rg['matchs'], fn($m) => $m['statut'] !== 'termine');
            if ($reste) { $phaseLabel = $rg['round_label']; break; }
        }
    }

    /* ---- Matchs en cours + file d'attente ---- */
    $phaseActive = $etat === 'bracket' ? 'bracket' : 'poule';
    $st = $db->prepare(
        "SELECT m.*, p.nom AS poule_nom
         FROM matchs m LEFT JOIN poules p ON p.id = m.poule_id
         WHERE m.tournoi_id = ? AND m.phase = ?
         ORDER BY m.round ASC, m.poule_id ASC, m.id ASC"
    );
    $st->execute([$tournoiId, $phaseActive]);
    $matchsEnCours = [];
    $fileAttente = [];
    foreach ($st->fetchAll() as $m) {
        if ($m['equipe_a_id'] === null || $m['equipe_b_id'] === null) continue;
        $label = $phaseActive === 'poule'
            ? ($m['poule_nom'] ?? 'Poule')
            : libelle_round($roundsInfo[(int) $m['round']] ?? 0);
        $bloc = [
            'id'          => (int) $m['id'],
            'phase_label' => $label,
            'equipe_a'    => $nom($m['equipe_a_id']),
            'equipe_b'    => $nom($m['equipe_b_id']),
            'score_a'     => $m['score_a'] !== null ? (int) $m['score_a'] : null,
            'score_b'     => $m['score_b'] !== null ? (int) $m['score_b'] : null,
        ];
        if ($m['statut'] === 'en_cours')      $matchsEnCours[] = $bloc;
        elseif ($m['statut'] === 'a_jouer')   $fileAttente[] = $bloc;
    }
    $fileAttente = array_slice($fileAttente, 0, 6);

    /* ---- Classement des poules ---- */
    $classementPoules = [];
    if (in_array($etat, ['poules', 'bracket', 'termine'], true)) {
        $st = $db->prepare('SELECT id, nom FROM poules WHERE tournoi_id = ? ORDER BY id');
        $st->execute([$tournoiId]);
        foreach ($st->fetchAll() as $p) {
            $rows = lireClassementPoule($db, (int) $p['id']);
            $equipes = [];
            foreach ($rows as $r) {
                $equipes[] = [
                    'rang'            => (int) ($r['rang_force'] ?? $r['rang']),
                    'nom_equipe'      => $r['nom_equipe'],
                    'victoires'       => (int) $r['victoires'],
                    'defaites'        => (int) $r['defaites'],
                    'points'          => (int) $r['points'],
                    'gobelets_pour'   => (int) $r['gobelets_pour'],
                    'gobelets_contre' => (int) $r['gobelets_contre'],
                    'diff'            => (int) $r['diff'],
                    'ex_aequo'        => (bool) $r['ex_aequo'],
                ];
            }
            $classementPoules[] = ['poule' => $p['nom'], 'equipes' => $equipes];
        }
    }

    /* ---- Équipes restantes ---- */
    if (in_array($etat, ['bracket', 'termine'], true)) {
        // Encore en lice = participants au bracket qui n'ont jamais perdu.
        $st = $db->prepare(
            "SELECT equipe_a_id, equipe_b_id, vainqueur_id, statut
             FROM matchs WHERE tournoi_id = ? AND phase = 'bracket'"
        );
        $st->execute([$tournoiId]);
        $participants = [];
        $perdants = [];
        foreach ($st->fetchAll() as $m) {
            foreach (['equipe_a_id', 'equipe_b_id'] as $k) {
                if ($m[$k] !== null) $participants[(int) $m[$k]] = true;
            }
            if ($m['statut'] === 'termine' && $m['vainqueur_id'] !== null) {
                $perd = (int) $m['vainqueur_id'] === (int) $m['equipe_a_id']
                    ? $m['equipe_b_id'] : $m['equipe_a_id'];
                if ($perd !== null) $perdants[(int) $perd] = true;
            }
        }
        $equipesRestantes = count(array_diff_key($participants, $perdants));
    } else {
        $st = $db->prepare("SELECT COUNT(*) FROM equipes WHERE tournoi_id = ? AND statut = 'validee'");
        $st->execute([$tournoiId]);
        $equipesRestantes = (int) $st->fetchColumn();
    }

    json_out([
        'tournoi_id'        => (int) $t['id'],
        'nom_tournoi'       => $t['nom'],
        'etat'              => $etat,
        'phase_label'       => $phaseLabel,
        'dotation'          => $t['dotation'],
        'equipes_restantes' => $equipesRestantes,
        'matchs_en_cours'   => $matchsEnCours,
        'file_attente'      => $fileAttente,
        'classement_poules' => $classementPoules,
        'bracket'           => $bracket,
    ]);
}
