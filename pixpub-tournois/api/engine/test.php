<?php
/**
 * engine/test.php — Validation CLI du moteur (DoD Track A).
 *
 * Exécute les 5 scénarios imposés contre une base SQLite en mémoire (une base
 * neuve par scénario). Aucun serveur MySQL/HTTP requis.
 *
 *   php api/engine/test.php
 *
 * Sortie : un PASS/FAIL par assertion + un récapitulatif. Code de sortie 1 si
 * au moins un test échoue (exploitable en CI).
 */

declare(strict_types=1);

require_once __DIR__ . '/poules.php';
require_once __DIR__ . '/classement.php';
require_once __DIR__ . '/bracket.php';
require_once __DIR__ . '/scores.php';

/* ============================ Micro-framework ============================ */
$GLOBALS['ok'] = 0; $GLOBALS['ko'] = 0;
function check(string $label, bool $cond): void {
    if ($cond) { $GLOBALS['ok']++; echo "  \033[32mPASS\033[0m  {$label}\n"; }
    else       { $GLOBALS['ko']++; echo "  \033[31mFAIL\033[0m  {$label}\n"; }
}
function titre(string $t): void { echo "\n\033[36m== {$t} ==\033[0m\n"; }

/* ============================ Helpers DB/seed ============================ */
function freshDb(): PDO {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents(__DIR__ . '/../schema.sqlite.sql'));
    return $pdo;
}

function creerTournoi(PDO $db, int $nbQ = 2, int $max = 64): int {
    $db->prepare(
        "INSERT INTO tournois (nom, date_event, max_equipes, nb_qualifies_par_poule, etat)
         VALUES ('Test', '2026-07-01', ?, ?, 'inscriptions_fermees')"
    )->execute([$max, $nbQ]);
    return (int) $db->lastInsertId();
}

function ajouterEquipes(PDO $db, int $tid, int $n): array {
    $ids = [];
    $st = $db->prepare(
        "INSERT INTO equipes (tournoi_id, nom_equipe, joueur1_nom, contact_type, contact_value,
                              consentement_rgpd, statut)
         VALUES (?, ?, ?, 'email', 'a@b.fr', 1, 'validee')"
    );
    for ($i = 1; $i <= $n; $i++) {
        $st->execute([$tid, "Equipe {$i}", "Joueur {$i}"]);
        $ids[] = (int) $db->lastInsertId();
    }
    return $ids;
}

/** Joue tous les matchs de poule : equipe_a gagne 10-5 (classement déterministe). */
function jouerTousPoules(PDO $db, int $tid): void {
    $st = $db->prepare("SELECT id FROM matchs WHERE tournoi_id = ? AND phase = 'poule' ORDER BY id");
    $st->execute([$tid]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $mid) {
        saisirScore($db, (int) $mid, 10, 5);
    }
}

/** Joue tous les matchs de bracket jouables (equipe_a gagne) jusqu'à épuisement. */
function jouerTousBracket(PDO $db, int $tid): void {
    do {
        $st = $db->prepare(
            "SELECT id FROM matchs
             WHERE tournoi_id = ? AND phase = 'bracket' AND statut = 'a_jouer'
               AND equipe_a_id IS NOT NULL AND equipe_b_id IS NOT NULL
             ORDER BY round, position_bracket"
        );
        $st->execute([$tid]);
        $jouables = $st->fetchAll(PDO::FETCH_COLUMN);
        foreach ($jouables as $mid) saisirScore($db, (int) $mid, 7, 3);
    } while ($jouables);
}

function compter(PDO $db, string $sql, array $args = []): int {
    $st = $db->prepare($sql); $st->execute($args);
    return (int) $st->fetchColumn();
}

/* ================================================================
 * Scénario 1 — 16 équipes : 4 poules de 4, 2 qualifiés, bracket de 8
 * ================================================================ */
titre('Scénario 1 — 16 équipes pleines');
$db = freshDb();
$t = creerTournoi($db, 2, 16);
ajouterEquipes($db, $t, 16);
$resP = genererPoules($db, $t);
check('4 poules générées', $resP['nb_poules'] === 4);
check('chaque poule a 4 équipes',
    compter($db, "SELECT COUNT(*) FROM poule_equipes pe JOIN poules p ON p.id=pe.poule_id WHERE p.tournoi_id=?", [$t]) === 16
    && (function() use ($db, $t) {
        $st = $db->prepare("SELECT poule_id, COUNT(*) c FROM poule_equipes pe JOIN poules p ON p.id=pe.poule_id WHERE p.tournoi_id=? GROUP BY poule_id", );
        $st->execute([$t]);
        foreach ($st->fetchAll() as $r) if ((int)$r['c'] !== 4) return false;
        return true;
    })());
check('24 matchs de poule (4×6)', compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='poule'", [$t]) === 24);
jouerTousPoules($db, $t);
check('poules terminées', poulesTerminees($db, $t) === true);
$resB = genererBracket($db, $t);
check('bracket taille 8',  $resB['taille'] === 8);
check('8 qualifiés',       $resB['nb_qualifies'] === 8);
check('0 bye',             $resB['byes'] === 0);
check('3 rounds',          $resB['rounds'] === 3);
check('7 matchs de bracket', compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='bracket'", [$t]) === 7);
check('aucun slot vide au 1er tour',
    compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=1 AND (equipe_a_id IS NULL OR equipe_b_id IS NULL)", [$t]) === 0);
jouerTousBracket($db, $t);
terminerTournoi($db, $t);
check('finale jouée, 1 champion',
    compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=3 AND vainqueur_id IS NOT NULL", [$t]) === 1);

/* ================================================================
 * Scénario 2 — 11 équipes : poules inégales + byes
 * ================================================================ */
titre('Scénario 2 — 11 équipes (poules inégales, byes)');
$db = freshDb();
$t = creerTournoi($db, 2, 16);
ajouterEquipes($db, $t, 11);
$resP = genererPoules($db, $t);
check('3 poules', $resP['nb_poules'] === 3);
$tailles = array_map(fn($p) => count($p['equipes']), $resP['poules']);
sort($tailles);
check('tailles 3,4,4 (écart ≤ 1)', $tailles === [3, 4, 4]);
jouerTousPoules($db, $t);
$resB = genererBracket($db, $t);
check('6 qualifiés', $resB['nb_qualifies'] === 6);
check('bracket taille 8', $resB['taille'] === 8);
check('2 byes', $resB['byes'] === 2);
check('2 matchs bye déjà terminés au 1er tour',
    compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=1 AND statut='termine'", [$t]) === 2);
check('vainqueurs de bye propagés au 2e tour',
    compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=2 AND (equipe_a_id IS NOT NULL OR equipe_b_id IS NOT NULL)", [$t]) === 2);
jouerTousBracket($db, $t);
check('bracket complet, 1 champion',
    compter($db, "SELECT COUNT(*) FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=3 AND vainqueur_id IS NOT NULL", [$t]) === 1);

/* ================================================================
 * Scénario 3 — égalité parfaite à 3 équipes
 * ================================================================ */
titre('Scénario 3 — égalité parfaite à 3 équipes');
$db = freshDb();
$t = creerTournoi($db, 2, 8);
$eq = ajouterEquipes($db, $t, 3);   // 1 poule de 3 (X=eq0, Y=eq1, Z=eq2)
genererPoules($db, $t);
// Récupère les matchs (paires X-Y, X-Z, Y-Z dans l'ordre d'id)
$st = $db->prepare("SELECT id, equipe_a_id, equipe_b_id FROM matchs WHERE tournoi_id=? AND phase='poule' ORDER BY id");
$st->execute([$t]);
$ms = $st->fetchAll();
// Cycle : X bat Y, Y bat Z, Z bat X — tous 5-3 => diff/gobelets identiques
foreach ($ms as $m) {
    $a = (int)$m['equipe_a_id']; $b = (int)$m['equipe_b_id'];
    [$X, $Y, $Z] = $eq;
    if (($a===$X && $b===$Y)) saisirScore($db,(int)$m['id'],5,3);       // X bat Y
    elseif (($a===$X && $b===$Z)) saisirScore($db,(int)$m['id'],3,5);   // Z bat X
    elseif (($a===$Y && $b===$Z)) saisirScore($db,(int)$m['id'],5,3);   // Y bat Z
}
$pid = (int) $db->query("SELECT id FROM poules WHERE tournoi_id={$t}")->fetchColumn();
$classe = calculerClassementPoule($db, $pid);
check('classement renvoyé sans erreur (3 équipes)', count($classe) === 3);
$tousExAequo = array_reduce($classe, fn($c, $r) => $c && $r['ex_aequo'] === true, true);
check('les 3 équipes sont marquées ex æquo', $tousExAequo);
$tousRang1 = array_reduce($classe, fn($c, $r) => $c && $r['rang'] === 1, true);
check('les 3 équipes partagent le rang 1', $tousRang1);
check('chaque équipe : 1V/1D, 8 gobelets pour/contre',
    array_reduce($classe, fn($c,$r) => $c && $r['victoires']===1 && $r['defaites']===1
        && $r['gobelets_pour']===8 && $r['gobelets_contre']===8, true));

/* ================================================================
 * Scénario 4 — forfait en plein bracket
 * ================================================================ */
titre('Scénario 4 — forfait en bracket');
$db = freshDb();
$t = creerTournoi($db, 2, 8);
ajouterEquipes($db, $t, 8);          // 2 poules de 4 => 4 qualifiés => bracket de 4
genererPoules($db, $t);
jouerTousPoules($db, $t);
$resB = genererBracket($db, $t);
check('bracket taille 4 (2 demies + finale)', $resB['taille'] === 4 && $resB['rounds'] === 2);
// Une demi-finale : l'équipe B ne se présente pas -> A gagne par forfait 1-0
$demi = $db->prepare("SELECT id, equipe_a_id, match_suivant_id, slot_suivant FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=1 ORDER BY position_bracket");
$demi->execute([$t]);
$demis = $demi->fetchAll();
$forfaitMatch = (int) $demis[0]['id'];
$gagnantForfait = (int) $demis[0]['equipe_a_id'];
$finaleId = (int) $demis[0]['match_suivant_id'];
$slot = $demis[0]['slot_suivant'];
saisirScore($db, $forfaitMatch, 1, 0);   // forfait : A passe
$colFinale = $slot === 'a' ? 'equipe_a_id' : 'equipe_b_id';
$finaleSlot = (int) $db->query("SELECT {$colFinale} FROM matchs WHERE id={$finaleId}")->fetchColumn();
check('le qualifié par forfait est propagé en finale', $finaleSlot === $gagnantForfait);
// On joue l'autre demie puis la finale
jouerTousBracket($db, $t);
check('arbre cohérent : finale a un vainqueur',
    compter($db, "SELECT COUNT(*) FROM matchs WHERE id=? AND vainqueur_id IS NOT NULL", [$finaleId]) === 1);

/* ================================================================
 * Scénario 5 — correction d'une demi-finale + rollback
 * ================================================================ */
titre('Scénario 5 — rollback d\'une demi-finale');
$db = freshDb();
$t = creerTournoi($db, 2, 8);
ajouterEquipes($db, $t, 8);
genererPoules($db, $t);
jouerTousPoules($db, $t);
genererBracket($db, $t);
$demi = $db->prepare("SELECT id, equipe_a_id, equipe_b_id, match_suivant_id, slot_suivant FROM matchs WHERE tournoi_id=? AND phase='bracket' AND round=1 ORDER BY position_bracket");
$demi->execute([$t]);
$d = $demi->fetch();
$demiId = (int)$d['id']; $eqA = (int)$d['equipe_a_id']; $eqB = (int)$d['equipe_b_id'];
$finaleId = (int)$d['match_suivant_id']; $col = $d['slot_suivant'] === 'a' ? 'equipe_a_id' : 'equipe_b_id';

saisirScore($db, $demiId, 7, 3);     // A gagne -> propagé en finale
$slotApresA = (int) $db->query("SELECT {$col} FROM matchs WHERE id={$finaleId}")->fetchColumn();
check('après saisie : A est en finale', $slotApresA === $eqA);

annulerScore($db, $demiId);           // finale pas encore jouée -> annulation OK
$mDemi = chargerMatch($db, $demiId);
check('demi-finale revenue à a_jouer', $mDemi['statut'] === 'a_jouer' && $mDemi['vainqueur_id'] === null);
$slotVide = $db->query("SELECT {$col} FROM matchs WHERE id={$finaleId}")->fetchColumn();
check('slot de finale vidé (dé-propagation)', $slotVide === null);

saisirScore($db, $demiId, 3, 7);     // correction : B gagne désormais
$slotApresB = (int) $db->query("SELECT {$col} FROM matchs WHERE id={$finaleId}")->fetchColumn();
check('après correction : B est en finale', $slotApresB === $eqB);

// Garde-fou : finale jouée -> annulation de la demie refusée
jouerTousBracket($db, $t);
$refus = false;
try { annulerScore($db, $demiId); } catch (RuntimeException $e) { $refus = true; }
check('annulation refusée si la finale est déjà jouée', $refus === true);

/* ============================ Récapitulatif ============================ */
echo "\n";
$total = $GLOBALS['ok'] + $GLOBALS['ko'];
if ($GLOBALS['ko'] === 0) {
    echo "\033[32m✔ TOUS LES TESTS PASSENT ({$GLOBALS['ok']}/{$total})\033[0m\n";
    exit(0);
}
echo "\033[31mX {$GLOBALS['ko']} ECHEC(S) sur {$total}\033[0m\n";
exit(1);
