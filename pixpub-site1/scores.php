<?php
/* ============================================================
   scores.php  —  classement mondial du mini-jeu PIX (Top 5)
   À placer DANS LE MÊME DOSSIER que index.html (racine de
   pixpub.obynox.fr). Stocke les scores dans scores.json (créé
   automatiquement). Aucune base de données nécessaire.

   GET  /scores.php           -> { "top": [ {name,score}, ... 5 ] }
   POST /scores.php  (JSON)    body: {"name":"...","score":1234}
                               -> { "ok":true, "top":[...] }
   ============================================================ */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const FILE_PATH = __DIR__ . '/scores.json';
const RATE_PATH = __DIR__ . '/.scores_rate.json';
const MAX_KEEP  = 50;        // on garde 50 scores (on n'affiche que le top 5)
const MAX_SCORE = 9999999;   // garde-fou anti-valeur absurde
const NAME_MAX  = 14;
const RATE_MAX  = 20;        // soumissions max par IP
const RATE_WIN  = 600;       // ...sur cette fenêtre (secondes)

function load_scores() {
    if (!is_file(FILE_PATH)) return [];
    $d = json_decode(@file_get_contents(FILE_PATH), true);
    return is_array($d) ? $d : [];
}

/* Anti-spam : limite le nombre de POST par IP sur une fenêtre glissante.
   Écriture verrouillée (flock) pour éviter les pertes en accès concurrent. */
function rate_ok(): bool {
    $ip  = (string)($_SERVER['REMOTE_ADDR'] ?? 'x');
    $now = time();
    $fh  = @fopen(RATE_PATH, 'c+');
    if (!$fh) return true; // si on ne peut pas écrire, on ne bloque pas le jeu
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $s   = json_decode($raw ?: '[]', true);
    if (!is_array($s)) $s = [];
    // purge des entrées hors fenêtre + comptage pour cette IP
    $hits = [];
    foreach (($s[$ip] ?? []) as $t) if (($now - (int)$t) < RATE_WIN) $hits[] = (int)$t;
    $ok = count($hits) < RATE_MAX;
    if ($ok) $hits[] = $now;
    $s[$ip] = $hits;
    // ménage global léger
    foreach ($s as $k => $list) {
        $keep = array_filter((array)$list, fn($t) => ($now - (int)$t) < RATE_WIN);
        if ($keep) $s[$k] = array_values($keep); else unset($s[$k]);
    }
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($s));
    flock($fh, LOCK_UN); fclose($fh);
    return $ok;
}

/* Refuse les POST venant d'un autre site (anti-CSRF basique pour une API publique). */
function origin_ok(): bool {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
        if (!empty($_SERVER[$h])) {
            $oh = parse_url($_SERVER[$h], PHP_URL_HOST);
            return $oh !== null && strcasecmp($oh, $host) === 0;
        }
    }
    return true; // pas d'en-tête fourni : on laisse passer (certains navigateurs/jeux)
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    if (!origin_ok()) { http_response_code(403); echo json_encode(['error' => 'origin']); exit; }
    if (!rate_ok())   { http_response_code(429); echo json_encode(['error' => 'trop de soumissions']); exit; }

    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) { parse_str($raw, $in); }   // repli formulaire

    $name  = isset($in['name'])  ? (string)$in['name'] : '';
    $score = isset($in['score']) ? (int)$in['score']   : 0;

    // nettoyage du pseudo : pas de HTML, espaces compactés, longueur limitée
    $name = preg_replace('/\s+/u', ' ', trim(strip_tags($name)));
    if (function_exists('mb_substr')) $name = mb_substr($name, 0, NAME_MAX);
    else                              $name = substr($name, 0, NAME_MAX);
    if ($name === '') $name = 'ANON';

    if ($score <= 0 || $score > MAX_SCORE) {
        http_response_code(400);
        echo json_encode(['error' => 'score invalide']);
        exit;
    }

    $list   = load_scores();
    $list[] = ['name' => $name, 'score' => $score, 'ts' => time()];
    usort($list, function ($a, $b) { return $b['score'] - $a['score']; });
    $list = array_slice($list, 0, MAX_KEEP);

    // écriture atomique + verrouillée
    $tmp = FILE_PATH . '.tmp';
    if (file_put_contents($tmp, json_encode($list, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false) {
        @rename($tmp, FILE_PATH);
    }

    echo json_encode(['ok' => true, 'top' => array_slice($list, 0, 5)]);
    exit;
}

// GET -> Top 5
$list = load_scores();
echo json_encode(['top' => array_slice($list, 0, 5)]);
