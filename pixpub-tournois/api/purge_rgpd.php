<?php
/**
 * purge_rgpd.php — Purge RGPD des données personnelles d'inscription.
 *
 * Supprime les données nominatives (joueurs, contacts) des équipes d'un tournoi
 * terminé. Conserve le tournoi, les poules, les scores et le bracket (résultats
 * sportifs non personnels) en anonymisant les noms d'équipe en "Équipe #N".
 *
 *   php api/purge_rgpd.php <tournoi_id>
 *   php api/purge_rgpd.php --tous-termines-avant 2026-01-01
 *
 * À planifier (cron Hostinger) après chaque événement, ou à lancer à la main.
 */

declare(strict_types=1);
require_once __DIR__ . '/db.php';

$db = db();

/** Anonymise/supprime les données personnelles des équipes d'un tournoi. */
function purger_tournoi(PDO $db, int $tournoiId): int
{
    $st = $db->prepare('SELECT id FROM equipes WHERE tournoi_id = ?');
    $st->execute([$tournoiId]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);

    $upd = $db->prepare(
        "UPDATE equipes
         SET nom_equipe = ?, joueur1_nom = 'Anonymisé', joueur2_nom = NULL,
             contact_type = 'email', contact_value = 'anonyme@rgpd.local',
             annulation_token = NULL
         WHERE id = ?"
    );
    $n = 0;
    foreach ($ids as $i => $id) {
        $upd->execute(['Équipe #' . ($i + 1), (int) $id]);
        $n++;
    }
    return $n;
}

if (($argv[1] ?? '') === '--tous-termines-avant') {
    $date = $argv[2] ?? null;
    if (!$date) { fwrite(STDERR, "Date requise.\n"); exit(1); }
    $st = $db->prepare("SELECT id FROM tournois WHERE etat='termine' AND date_event < ?");
    $st->execute([$date]);
    $total = 0;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $tid) {
        $total += purger_tournoi($db, (int) $tid);
        echo "Tournoi #{$tid} purgé.\n";
    }
    echo "Total équipes anonymisées : {$total}\n";
    exit(0);
}

$tid = isset($argv[1]) ? (int) $argv[1] : 0;
if ($tid <= 0) {
    fwrite(STDERR, "Usage: php api/purge_rgpd.php <tournoi_id> | --tous-termines-avant YYYY-MM-DD\n");
    exit(1);
}
$n = purger_tournoi($db, $tid);
echo "Tournoi #{$tid} : {$n} équipe(s) anonymisée(s).\n";
