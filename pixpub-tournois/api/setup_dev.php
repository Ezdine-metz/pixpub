<?php
/**
 * setup_dev.php — Initialise la base de DÉV (SQLite) :
 *   - (re)crée le schéma
 *   - crée le compte staff  admin / admin123
 *   - crée un tournoi d'exemple (inscriptions ouvertes)
 *
 *   php api/setup_dev.php
 *
 * En prod MySQL, on charge plutôt api/schema.sql puis api/seed_admin.php.
 */

declare(strict_types=1);
require_once __DIR__ . '/db.php';

$driver = env('DB_DRIVER', 'mysql');
if ($driver !== 'sqlite') {
    fwrite(STDERR, "setup_dev.php est prévu pour SQLite (DB_DRIVER=sqlite). Abandon.\n");
    exit(1);
}

// Recrée le fichier SQLite à neuf.
$fichier = env('DB_SQLITE');
if ($fichier && $fichier !== ':memory:' && is_file($fichier)) @unlink($fichier);

$db = db();
$db->exec(file_get_contents(__DIR__ . '/schema.sqlite.sql'));

// Compte staff
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$db->prepare('INSERT INTO staff (login, password_hash) VALUES (?, ?)')
   ->execute(['admin', $hash]);

// Tournoi d'exemple
$db->prepare(
    "INSERT INTO tournois (nom, date_event, heure, max_equipes, date_limite_inscription,
        dotation, prix_entree, nb_qualifies_par_poule, etat)
     VALUES ('Beer Pong Cup #4', '2026-07-12', '20:00', 16, '2026-07-11 23:59:00',
        '100€ + 1 mois de bières offertes', 10.00, 2, 'inscriptions_ouvertes')"
)->execute();
$tid = (int) $db->lastInsertId();

// Quelques équipes validées
$noms = ['Les Tireurs Fous','Pong Masters','Beer Brothers','Cup Killers',
         'Red Solo','Les Aigles','Splash Team','Dunkers'];
$st = $db->prepare(
    "INSERT INTO equipes (tournoi_id, nom_equipe, joueur1_nom, joueur2_nom, contact_type,
        contact_value, consentement_rgpd, statut)
     VALUES (?,?,?,?, 'email', 'a@b.fr', 1, 'validee')"
);
foreach ($noms as $i => $n) {
    $st->execute([$tid, $n, 'Joueur ' . (2*$i+1), 'Joueur ' . (2*$i+2)]);
}

echo "OK — base de dev initialisée.\n";
echo "  Staff   : admin / admin123\n";
echo "  Tournoi : #{$tid} (" . count($noms) . " équipes validées, inscriptions ouvertes)\n";
