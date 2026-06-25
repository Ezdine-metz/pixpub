<?php
/**
 * seed_admin.php — Crée/réinitialise un compte staff (production).
 *
 *   php api/seed_admin.php <login> <mot_de_passe>
 *
 * Génère un hash sûr via password_hash() et l'insère (ou le met à jour).
 */

declare(strict_types=1);
require_once __DIR__ . '/db.php';

$login = $argv[1] ?? null;
$pass  = $argv[2] ?? null;
if (!$login || !$pass) {
    fwrite(STDERR, "Usage: php api/seed_admin.php <login> <mot_de_passe>\n");
    exit(1);
}

$db = db();
$hash = password_hash($pass, PASSWORD_DEFAULT);

$st = $db->prepare('SELECT id FROM staff WHERE login = ?');
$st->execute([$login]);
if ($st->fetchColumn()) {
    $db->prepare('UPDATE staff SET password_hash = ? WHERE login = ?')->execute([$hash, $login]);
    echo "Mot de passe mis à jour pour '{$login}'.\n";
} else {
    $db->prepare('INSERT INTO staff (login, password_hash) VALUES (?, ?)')->execute([$login, $hash]);
    echo "Compte staff '{$login}' créé.\n";
}
