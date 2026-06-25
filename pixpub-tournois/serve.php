<?php
/**
 * serve.php — Routeur de DÉVELOPPEMENT pour le serveur intégré PHP.
 *
 * Lancement :
 *   php -S localhost:8000 serve.php
 *
 * - /api/...        -> délégué à api/router.php
 * - fichier existant (fronts, assets) -> servi tel quel par PHP
 * - /              -> page d'accueil dev listant les 3 interfaces
 *
 * NE PAS utiliser en production (Apache + .htaccess s'en chargent).
 */

$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = __DIR__;

// API
if (strpos($uri, '/api') === 0) {
    require __DIR__ . '/api/router.php';
    return true;
}

// Fichier statique réel (html/css/js/images des fronts)
$file = $root . $uri;
if ($uri !== '/' && is_file($file)) {
    return false; // laisse le serveur intégré servir le fichier
}

// Index de répertoire (ex. /manager/ -> /manager/index.html) : le serveur
// intégré ne le fait pas quand un script de routage est utilisé.
if (is_dir($file)) {
    $index = rtrim($file, '/') . '/index.html';
    if (is_file($index)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($index);
        return true;
    }
}

// Index pratique en dev
if ($uri === '/' || $uri === '/index.php') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>PIX Pub Tournois — DEV</title>'
       . '<style>body{font-family:system-ui;background:#0B0B10;color:#F2EFE6;padding:3rem;line-height:1.8}'
       . 'a{color:#27E6FF}h1{color:#FF2E4D}</style>'
       . '<h1>PIX Pub Tournois — serveur de dev</h1><ul>'
       . '<li><a href="/public-tournoi/">Inscription publique</a></li>'
       . '<li><a href="/manager/">Manager (staff)</a></li>'
       . '<li><a href="/live/?id=1">Écran live</a></li>'
       . '<li><a href="/api/tournois">API /api/tournois</a></li>'
       . '<li><a href="/api/live/1">API /api/live/1</a></li>'
       . '</ul>';
    return true;
}

http_response_code(404);
echo 'Not found';
return true;
