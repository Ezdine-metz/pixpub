<?php
/**
 * router.php — Front-controller de l'API.
 *
 * Mappe /api/<...> vers les endpoints (public / live / manager).
 * Fonctionne :
 *   - en prod Apache via .htaccess (rewrite /api/(.*) -> api/router.php)
 *   - en dev via le routeur racine serve.php (php -S)
 *
 * Mode STUB : si l'env STUB_MODE=1, les GET de lecture (tournois / tournoi /
 * live) renvoient les JSON figés de /api/stubs — permet de développer les
 * fronts sans base de données.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/* --- CORS (fronts sur sous-domaines distincts) + préflight --- */
appliquer_cors();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/* --- Extraction du chemin après /api --- */
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$pos  = strpos($uri, '/api');
$path = $pos !== false ? substr($uri, $pos + 4) : $uri;
$path = trim($path, '/');
$seg  = $path === '' ? [] : array_map('rawurldecode', explode('/', $path));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* --- Helpers de routage --- */
$stub = env('STUB_MODE', '0') === '1';
function servir_stub(string $fichier): void
{
    $chemin = __DIR__ . '/stubs/' . $fichier;
    if (!is_file($chemin)) json_error('Stub introuvable: ' . $fichier, 404);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Stub: 1');
    readfile($chemin);
    exit;
}

try {
    $r0 = $seg[0] ?? '';

    /* ========================== PUBLIC ========================== */
    if ($r0 === 'tournois' && $method === 'GET') {
        if ($stub) servir_stub('tournois.json');
        require __DIR__ . '/endpoints/public.php';
        public_liste_tournois(db());
    }
    elseif ($r0 === 'tournoi' && isset($seg[1]) && $method === 'GET') {
        if ($stub) servir_stub('tournoi.json');
        require __DIR__ . '/endpoints/public.php';
        public_detail_tournoi(db(), (int) $seg[1]);
    }
    elseif ($r0 === 'inscription' && ($seg[1] ?? '') === 'annuler' && isset($seg[2])) {
        require __DIR__ . '/endpoints/public.php';
        public_annuler_inscription(db(), (string) $seg[2]);
    }
    elseif ($r0 === 'inscription' && $method === 'POST') {
        require __DIR__ . '/endpoints/public.php';
        public_creer_inscription(db());
    }

    /* =========================== LIVE =========================== */
    elseif ($r0 === 'live' && isset($seg[1]) && $method === 'GET') {
        if ($stub) servir_stub('live.json');
        require __DIR__ . '/endpoints/live.php';
        live_payload(db(), (int) $seg[1]);
    }

    /* ========================== MANAGER ========================= */
    elseif ($r0 === 'manager') {
        require __DIR__ . '/endpoints/manager.php';
        manager_router(db(), array_slice($seg, 1), $method);
    }

    else {
        json_error('Route inconnue: /' . $path, 404);
    }
} catch (Throwable $e) {
    // Erreur serveur : message générique, détail seulement si APP_DEBUG=1
    $debug = env('APP_DEBUG', '0') === '1';
    json_error(
        $debug ? $e->getMessage() : 'Erreur serveur',
        500,
        $debug ? ['trace' => $e->getTraceAsString()] : []
    );
}
