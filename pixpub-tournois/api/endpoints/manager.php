<?php
/**
 * endpoints/manager.php — API staff (authentifiée par session).
 *
 * Routeur interne : manager_router($db, $seg, $method) où $seg est le chemin
 * APRÈS le segment 'manager'. Toutes les routes sauf /login, /logout, /me
 * exigent une session staff valide.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../engine/poules.php';
require_once __DIR__ . '/../engine/classement.php';
require_once __DIR__ . '/../engine/bracket.php';
require_once __DIR__ . '/../engine/scores.php';

/* ----------------------------- Session/auth ----------------------------- */
function manager_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('PIXPUBSTAFF');
        session_start();
    }
}
function manager_staff_id(): ?int
{
    manager_session();
    return isset($_SESSION['staff_id']) ? (int) $_SESSION['staff_id'] : null;
}
function manager_exiger_auth(): int
{
    $id = manager_staff_id();
    if ($id === null) json_error('Authentification requise', 401);
    return $id;
}

/* ------------------------------- Routeur -------------------------------- */
function manager_router(PDO $db, array $seg, string $method)
{
    $r0 = $seg[0] ?? '';

    // --- Routes publiques (auth) ---
    if ($r0 === 'login' && $method === 'POST')  { manager_login($db); }
    if ($r0 === 'logout' && $method === 'POST') { manager_logout(); }
    if ($r0 === 'me' && $method === 'GET')      { manager_me(); }

    // --- À partir d'ici : auth obligatoire ---
    $staffId = manager_exiger_auth();

    switch ($r0) {
        case 'tournois':
            if ($method === 'GET') return manager_liste_tournois($db);
            break;

        case 'tournoi':
            $id = isset($seg[1]) ? (int) $seg[1] : 0;
            $action = $seg[2] ?? null;
            if ($method === 'POST' && !isset($seg[1]))  return manager_save_tournoi($db);
            if ($method === 'GET' && $id && !$action)   return manager_get_tournoi($db, $id);
            if ($method === 'DELETE' && $id)            return manager_delete_tournoi($db, $id);
            if ($method === 'GET' && $id && $action === 'etat')  return manager_etat_complet($db, $id);
            if ($method === 'POST' && $id && $action === 'ouvrir-inscriptions')  return manager_transition($db, $id, 'inscriptions_ouvertes');
            if ($method === 'POST' && $id && $action === 'fermer-inscriptions')  return manager_transition($db, $id, 'inscriptions_fermees');
            if ($method === 'POST' && $id && $action === 'generer-poules')       return manager_generer_poules($db, $id);
            if ($method === 'POST' && $id && $action === 'generer-bracket')      return manager_generer_bracket($db, $id);
            if ($method === 'POST' && $id && $action === 'terminer')             return manager_terminer($db, $id);
            break;

        case 'inscriptions':
            if ($method === 'GET' && isset($seg[1])) return manager_inscriptions($db, (int) $seg[1]);
            break;

        case 'inscription':
            $id = isset($seg[1]) ? (int) $seg[1] : 0;
            $action = $seg[2] ?? '';
            if ($method === 'POST' && $id) {
                if ($action === 'valider')  return manager_inscription_statut($db, $id, 'validee');
                if ($action === 'refuser')  return manager_inscription_statut($db, $id, 'refusee');
                if ($action === 'editer')   return manager_inscription_editer($db, $id);
                if ($action === 'apparier') return manager_inscription_apparier($db, $id);
            }
            break;

        case 'match':
            $id = isset($seg[1]) ? (int) $seg[1] : 0;
            $action = $seg[2] ?? '';
            if ($method === 'POST' && $id) {
                if ($action === 'score')         return manager_saisir_score($db, $id, $staffId);
                if ($action === 'annuler-score') return manager_annuler_score($db, $id, $staffId);
                if ($action === 'en-cours')      return manager_match_en_cours($db, $id);
            }
            break;

        case 'poule-equipe':
            if ($method === 'POST' && isset($seg[1], $seg[2]) && ($seg[3] ?? '') === 'forcer-rang') {
                return manager_forcer_rang($db, (int) $seg[1], (int) $seg[2]);
            }
            break;
    }

    json_error('Route manager inconnue', 404);
}

/* ------------------------------- Auth ----------------------------------- */
function manager_login(PDO $db): void
{
    $b = json_body();
    $login = trim((string) ($b['login'] ?? ''));
    $pass  = (string) ($b['password'] ?? '');
    if ($login === '' || $pass === '') json_error('Login et mot de passe requis', 422);

    $st = $db->prepare('SELECT * FROM staff WHERE login = ?');
    $st->execute([$login]);
    $staff = $st->fetch();
    if (!$staff || !password_verify($pass, $staff['password_hash'])) {
        json_error('Identifiants invalides', 401);
    }
    manager_session();
    session_regenerate_id(true);
    $_SESSION['staff_id'] = (int) $staff['id'];
    $_SESSION['staff_login'] = $staff['login'];
    json_out(['ok' => true, 'login' => $staff['login']]);
}
function manager_logout(): void
{
    manager_session();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    json_out(['ok' => true]);
}
function manager_me(): void
{
    $id = manager_staff_id();
    if ($id === null) json_out(['authenticated' => false]);
    json_out(['authenticated' => true, 'login' => $_SESSION['staff_login'] ?? null]);
}

/* ----------------------------- Tournois --------------------------------- */
function manager_liste_tournois(PDO $db): void
{
    $rows = $db->query(
        "SELECT t.*,
                (SELECT COUNT(*) FROM equipes e WHERE e.tournoi_id=t.id AND e.statut='validee') AS nb_validees,
                (SELECT COUNT(*) FROM equipes e WHERE e.tournoi_id=t.id AND e.statut='en_attente') AS nb_attente
         FROM tournois t ORDER BY t.date_event DESC, t.id DESC"
    )->fetchAll();
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['nb_validees'] = (int) $r['nb_validees'];
        $r['nb_attente'] = (int) $r['nb_attente'];
    }
    json_out($rows);
}

function manager_get_tournoi(PDO $db, int $id): void
{
    $st = $db->prepare('SELECT * FROM tournois WHERE id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) json_error('Tournoi introuvable', 404);
    json_out($t);
}

function manager_save_tournoi(PDO $db): void
{
    $b = json_body();
    $champs = [
        'nom'                     => trim((string) ($b['nom'] ?? '')),
        'date_event'              => (string) ($b['date_event'] ?? ''),
        'heure'                   => $b['heure'] ?? null,
        'max_equipes'             => (int) ($b['max_equipes'] ?? 16),
        'date_limite_inscription' => $b['date_limite_inscription'] ?? null,
        'dotation'                => $b['dotation'] ?? null,
        'prix_entree'             => (float) ($b['prix_entree'] ?? 0),
        'nb_qualifies_par_poule'  => max(1, (int) ($b['nb_qualifies_par_poule'] ?? 2)),
    ];
    if ($champs['nom'] === '' || $champs['date_event'] === '') {
        json_error('Nom et date sont obligatoires', 422);
    }

    $id = isset($b['id']) ? (int) $b['id'] : 0;
    if ($id > 0) {
        $st = $db->prepare(
            'UPDATE tournois SET nom=?, date_event=?, heure=?, max_equipes=?,
                date_limite_inscription=?, dotation=?, prix_entree=?, nb_qualifies_par_poule=?
             WHERE id=?'
        );
        $st->execute([...array_values($champs), $id]);
        json_out(['ok' => true, 'id' => $id]);
    }
    $st = $db->prepare(
        'INSERT INTO tournois (nom, date_event, heure, max_equipes, date_limite_inscription,
            dotation, prix_entree, nb_qualifies_par_poule, etat)
         VALUES (?,?,?,?,?,?,?,?, "brouillon")'
    );
    $st->execute(array_values($champs));
    json_out(['ok' => true, 'id' => (int) $db->lastInsertId()], 201);
}

function manager_delete_tournoi(PDO $db, int $id): void
{
    $db->prepare('DELETE FROM tournois WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

/** Transition d'état contrôlée par la machine à états. */
function manager_transition(PDO $db, int $id, string $cible): void
{
    $courant = etat_tournoi($db, $id);
    if ($courant === null) json_error('Tournoi introuvable', 404);
    if (!transition_autorisee($courant, $cible)) {
        json_error("Transition interdite : {$courant} -> {$cible}", 409);
    }
    $db->prepare('UPDATE tournois SET etat = ? WHERE id = ?')->execute([$cible, $id]);
    json_out(['ok' => true, 'etat' => $cible]);
}

function manager_generer_poules(PDO $db, int $id): void
{
    exiger_etat($db, $id, ['inscriptions_fermees']);
    try {
        $res = genererPoules($db, $id);   // passe l'état à 'poules'
    } catch (RuntimeException $e) {
        json_error($e->getMessage(), 422);
    }
    json_out(['ok' => true, 'resultat' => $res]);
}

function manager_generer_bracket(PDO $db, int $id): void
{
    exiger_etat($db, $id, ['poules']);
    try {
        $res = genererBracket($db, $id);  // passe l'état à 'bracket'
    } catch (RuntimeException $e) {
        json_error($e->getMessage(), 422);
    }
    json_out(['ok' => true, 'resultat' => $res]);
}

function manager_terminer(PDO $db, int $id): void
{
    exiger_etat($db, $id, ['bracket']);
    terminerTournoi($db, $id);
    json_out(['ok' => true, 'etat' => 'termine']);
}

/* -------------------------- Inscriptions -------------------------------- */
function manager_inscriptions(PDO $db, int $tournoiId): void
{
    $st = $db->prepare('SELECT * FROM equipes WHERE tournoi_id = ? ORDER BY created_at ASC, id ASC');
    $st->execute([$tournoiId]);
    json_out($st->fetchAll());
}

function manager_inscription_statut(PDO $db, int $id, string $statut): void
{
    // Validation : refuse si plus de place disponible.
    if ($statut === 'validee') {
        $st = $db->prepare('SELECT tournoi_id FROM equipes WHERE id = ?');
        $st->execute([$id]);
        $tid = (int) $st->fetchColumn();
        $st = $db->prepare('SELECT max_equipes FROM tournois WHERE id = ?');
        $st->execute([$tid]);
        $max = (int) $st->fetchColumn();
        $st = $db->prepare("SELECT COUNT(*) FROM equipes WHERE tournoi_id=? AND statut='validee'");
        $st->execute([$tid]);
        if ((int) $st->fetchColumn() >= $max) json_error('Plus de place disponible', 409);
    }
    $db->prepare('UPDATE equipes SET statut = ? WHERE id = ?')->execute([$statut, $id]);
    json_out(['ok' => true, 'statut' => $statut]);
}

function manager_inscription_editer(PDO $db, int $id): void
{
    $b = json_body();
    $st = $db->prepare('SELECT * FROM equipes WHERE id = ?');
    $st->execute([$id]);
    $e = $st->fetch();
    if (!$e) json_error('Inscription introuvable', 404);

    $nom      = trim((string) ($b['nom_equipe'] ?? $e['nom_equipe']));
    $j1       = trim((string) ($b['joueur1_nom'] ?? $e['joueur1_nom']));
    $j2       = array_key_exists('joueur2_nom', $b) ? ($b['joueur2_nom'] !== '' ? $b['joueur2_nom'] : null) : $e['joueur2_nom'];
    $cherche  = array_key_exists('cherche_binome', $b) ? (!empty($b['cherche_binome']) ? 1 : 0) : (int) $e['cherche_binome'];
    $cType    = ($b['contact_type'] ?? $e['contact_type']) === 'tel' ? 'tel' : 'email';
    $cValue   = trim((string) ($b['contact_value'] ?? $e['contact_value']));

    $db->prepare(
        'UPDATE equipes SET nom_equipe=?, joueur1_nom=?, joueur2_nom=?, cherche_binome=?,
            contact_type=?, contact_value=? WHERE id=?'
    )->execute([$nom, $j1, $j2, $cherche, $cType, $cValue, $id]);
    json_out(['ok' => true]);
}

/** Apparie deux équipes "cherche binôme" : B fusionne dans A puis B est supprimée. */
function manager_inscription_apparier(PDO $db, int $idA): void
{
    $b = json_body();
    $idB = (int) ($b['equipe_id_b'] ?? 0);
    if ($idB <= 0) json_error('equipe_id_b requis', 422);

    $st = $db->prepare('SELECT * FROM equipes WHERE id = ?');
    $st->execute([$idA]); $A = $st->fetch();
    $st->execute([$idB]); $B = $st->fetch();
    if (!$A || !$B) json_error('Équipe introuvable', 404);
    if ((int) $A['tournoi_id'] !== (int) $B['tournoi_id']) json_error('Tournois différents', 409);

    $db->beginTransaction();
    try {
        $db->prepare('UPDATE equipes SET joueur2_nom = ?, cherche_binome = 0 WHERE id = ?')
           ->execute([$B['joueur1_nom'], $idA]);
        $db->prepare('DELETE FROM equipes WHERE id = ?')->execute([$idB]);
        $db->commit();
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
    json_out(['ok' => true]);
}

/* ------------------------------ Matchs ---------------------------------- */
function manager_saisir_score(PDO $db, int $matchId, int $staffId): void
{
    $b = json_body();
    if (!isset($b['score_a'], $b['score_b'])) json_error('score_a et score_b requis', 422);

    $m = chargerMatch($db, $matchId);
    if (!$m) json_error('Match introuvable', 404);
    // Cohérence avec la machine à états.
    $etatRequis = $m['phase'] === 'poule' ? 'poules' : 'bracket';
    exiger_etat($db, (int) $m['tournoi_id'], [$etatRequis]);

    try {
        $res = saisirScore($db, $matchId, (int) $b['score_a'], (int) $b['score_b'], $staffId);
    } catch (RuntimeException $e) {
        json_error($e->getMessage(), 422);
    }
    json_out(['ok' => true, 'resultat' => $res]);
}

function manager_annuler_score(PDO $db, int $matchId, int $staffId): void
{
    try {
        $res = annulerScore($db, $matchId, $staffId);
    } catch (RuntimeException $e) {
        json_error($e->getMessage(), 422);
    }
    json_out(['ok' => true, 'resultat' => $res]);
}

function manager_match_en_cours(PDO $db, int $matchId): void
{
    $m = chargerMatch($db, $matchId);
    if (!$m) json_error('Match introuvable', 404);
    if ($m['statut'] === 'termine') json_error('Match déjà terminé', 409);
    $db->prepare("UPDATE matchs SET statut='en_cours' WHERE id=?")->execute([$matchId]);
    json_out(['ok' => true]);
}

function manager_forcer_rang(PDO $db, int $pouleId, int $equipeId): void
{
    $b = json_body();
    $rang = array_key_exists('rang', $b) && $b['rang'] !== '' ? (int) $b['rang'] : null;
    forcerRang($db, $pouleId, $equipeId, $rang);
    json_out(['ok' => true]);
}

/* ---------------- État complet (pilotage poules + bracket) -------------- */
function manager_etat_complet(PDO $db, int $id): void
{
    $st = $db->prepare('SELECT * FROM tournois WHERE id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) json_error('Tournoi introuvable', 404);

    // noms
    $st = $db->prepare('SELECT id, nom_equipe FROM equipes WHERE tournoi_id = ?');
    $st->execute([$id]);
    $noms = [];
    foreach ($st->fetchAll() as $e) $noms[(int) $e['id']] = $e['nom_equipe'];
    $nom = fn($x) => $x !== null && isset($noms[(int) $x]) ? $noms[(int) $x] : null;

    // poules + classement + matchs de poule
    $poules = [];
    $st = $db->prepare('SELECT * FROM poules WHERE tournoi_id = ? ORDER BY id');
    $st->execute([$id]);
    foreach ($st->fetchAll() as $p) {
        $pid = (int) $p['id'];
        $stm = $db->prepare("SELECT * FROM matchs WHERE poule_id = ? AND phase='poule' ORDER BY id");
        $stm->execute([$pid]);
        $matchs = array_map(fn($m) => [
            'id' => (int) $m['id'],
            'equipe_a' => $nom($m['equipe_a_id']), 'equipe_a_id' => $m['equipe_a_id'] !== null ? (int)$m['equipe_a_id'] : null,
            'equipe_b' => $nom($m['equipe_b_id']), 'equipe_b_id' => $m['equipe_b_id'] !== null ? (int)$m['equipe_b_id'] : null,
            'score_a' => $m['score_a'] !== null ? (int) $m['score_a'] : null,
            'score_b' => $m['score_b'] !== null ? (int) $m['score_b'] : null,
            'statut' => $m['statut'],
        ], $stm->fetchAll());
        $poules[] = [
            'id' => $pid, 'nom' => $p['nom'],
            'classement' => lireClassementPoule($db, $pid),
            'matchs' => $matchs,
        ];
    }

    // bracket
    $bracket = [];
    $st = $db->prepare("SELECT * FROM matchs WHERE tournoi_id=? AND phase='bracket' ORDER BY round, position_bracket");
    $st->execute([$id]);
    $parRound = [];
    foreach ($st->fetchAll() as $m) $parRound[(int) $m['round']][] = $m;
    foreach ($parRound as $r => $ms) {
        $items = array_map(fn($m) => [
            'id' => (int) $m['id'], 'position' => (int) $m['position_bracket'],
            'equipe_a' => $nom($m['equipe_a_id']), 'equipe_b' => $nom($m['equipe_b_id']),
            'score_a' => $m['score_a'] !== null ? (int) $m['score_a'] : null,
            'score_b' => $m['score_b'] !== null ? (int) $m['score_b'] : null,
            'vainqueur_id' => $m['vainqueur_id'] !== null ? (int) $m['vainqueur_id'] : null,
            'statut' => $m['statut'],
        ], $ms);
        $bracket[] = ['round' => $r, 'nb_matchs' => count($ms), 'matchs' => $items];
    }

    json_out([
        'tournoi'  => $t,
        'poules'   => $poules,
        'bracket'  => $bracket,
    ]);
}
