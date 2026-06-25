<?php
/**
 * db.php — Connexion PDO + helpers partagés par toutes les interfaces.
 *
 * - Lit la configuration de connexion depuis /config/.env (clé=valeur).
 * - Supporte MySQL (production) ET SQLite (tests CLI du moteur) via DB_DRIVER.
 * - Fournit des helpers JSON (json_out / json_error) et la machine à états.
 *
 * Les fonctions du moteur reçoivent toujours une instance PDO en 1er argument :
 * elles restent ainsi agnostiques du SGBD et testables sans serveur MySQL.
 */

declare(strict_types=1);

/* ------------------------------------------------------------------
 * Chargement du .env (simple parseur clé=valeur, sans dépendance)
 * ------------------------------------------------------------------ */
function charger_env(?string $chemin = null): array
{
    static $cache = null;
    if ($cache !== null) return $cache;

    $chemin = $chemin ?? __DIR__ . '/../config/.env';
    $env = [];
    if (is_file($chemin)) {
        foreach (file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || $ligne[0] === '#') continue;
            $pos = strpos($ligne, '=');
            if ($pos === false) continue;
            $cle = trim(substr($ligne, 0, $pos));
            $val = trim(substr($ligne, $pos + 1));
            // retire d'éventuels guillemets entourants
            $val = preg_replace('/^["\']|["\']$/', '', $val);
            $env[$cle] = $val;
        }
    }
    return $cache = $env;
}

function env(string $cle, $defaut = null)
{
    $env = charger_env();
    if (array_key_exists($cle, $env))        return $env[$cle];
    $sys = getenv($cle);
    return $sys !== false ? $sys : $defaut;
}

/* ------------------------------------------------------------------
 * Connexion PDO (MySQL prod / SQLite tests)
 * ------------------------------------------------------------------ */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $driver = env('DB_DRIVER', 'mysql');

    if ($driver === 'sqlite') {
        $fichier = env('DB_SQLITE', ':memory:');
        $pdo = new PDO('sqlite:' . $fichier);
    } else {
        $hote = env('DB_HOST', 'localhost');
        $base = env('DB_NAME', 'pixpub_tournois');
        $port = env('DB_PORT', '3306');
        $dsn  = "mysql:host={$hote};port={$port};dbname={$base};charset=utf8mb4";
        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''));
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    if ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

/* ------------------------------------------------------------------
 * Helpers JSON (réponses API uniformes)
 * ------------------------------------------------------------------ */
function json_out($data, int $code = 200): void
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $code = 400, array $extra = []): void
{
    json_out(array_merge(['error' => $message], $extra), $code);
}

/** Lit et décode le corps JSON d'une requête POST. */
function json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/* ------------------------------------------------------------------
 * Machine à états du tournoi (cf. spec §2.2)
 * Ordre strict : transitions hors séquence rejetées.
 * ------------------------------------------------------------------ */
const ETATS_ORDRE = [
    'brouillon',
    'inscriptions_ouvertes',
    'inscriptions_fermees',
    'poules',
    'bracket',
    'termine',
];

/** Transitions autorisées : état courant => [états cibles permis]. */
const ETATS_TRANSITIONS = [
    'brouillon'             => ['inscriptions_ouvertes'],
    'inscriptions_ouvertes' => ['inscriptions_fermees'],
    'inscriptions_fermees'  => ['poules'],
    'poules'                => ['bracket'],
    'bracket'               => ['termine'],
    'termine'               => [],
];

function transition_autorisee(string $courant, string $cible): bool
{
    return in_array($cible, ETATS_TRANSITIONS[$courant] ?? [], true);
}

/** Renvoie l'état d'un tournoi ou null si introuvable. */
function etat_tournoi(PDO $db, int $tournoiId): ?string
{
    $st = $db->prepare('SELECT etat FROM tournois WHERE id = ?');
    $st->execute([$tournoiId]);
    $etat = $st->fetchColumn();
    return $etat === false ? null : (string) $etat;
}

/**
 * Vérifie que le tournoi est dans l'un des états attendus, sinon coupe en 409.
 * Usage dans les endpoints : exiger_etat($db, $id, ['poules']).
 */
function exiger_etat(PDO $db, int $tournoiId, array $etatsAttendus): string
{
    $etat = etat_tournoi($db, $tournoiId);
    if ($etat === null) {
        json_error('Tournoi introuvable', 404);
    }
    if (!in_array($etat, $etatsAttendus, true)) {
        json_error(
            "Action impossible dans l'état '{$etat}'",
            409,
            ['etat_courant' => $etat, 'etats_attendus' => $etatsAttendus]
        );
    }
    return $etat;
}

/**
 * Applique les en-têtes CORS si l'Origin de la requête est autorisée.
 * Les 3 fronts (public/manager/live) sont sur des sous-domaines distincts de
 * l'API : on autorise précisément ces origines (env CORS_ORIGINS, séparées par
 * des virgules) et on accepte les cookies (session manager).
 */
function appliquer_cors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') return;
    $autorisees = array_filter(array_map('trim', explode(',', (string) env('CORS_ORIGINS', ''))));
    if (in_array($origin, $autorisees, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
}

/** Charge la configuration (config.php) une seule fois. */
function config(): array
{
    static $cfg = null;
    if ($cfg === null) $cfg = require __DIR__ . '/config.php';
    return $cfg;
}
