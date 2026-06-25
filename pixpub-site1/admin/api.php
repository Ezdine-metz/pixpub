<?php
/* api.php — points d'entrée de l'admin.
   Actions : me · login · logout · content · save · upload */
declare(strict_types=1);
require __DIR__ . '/auth.php';
boot_session();
$cfg    = require __DIR__ . '/config.php';
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

switch ($action) {

    case 'me':
        json_out(['authed' => is_authed(), 'csrf' => is_authed() ? csrf_token() : null]);

    case 'login':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'method'], 405);
        if (rate_blocked()) json_out(['error' => 'locked', 'msg' => "Trop d'essais. Réessaie dans 15 minutes."], 429);
        $in = json_input();
        $u  = (string)($in['user'] ?? '');
        $p  = (string)($in['pass'] ?? '');
        if (hash_equals($cfg['user'], $u) && password_verify($p, $cfg['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['auth'] = true;
            rate_reset();
            json_out(['ok' => true, 'csrf' => csrf_token()]);
        }
        rate_fail();
        json_out(['error' => 'bad', 'msg' => 'Identifiant ou mot de passe incorrect.'], 401);

    case 'logout':
        check_csrf();
        $_SESSION = [];
        session_destroy();
        json_out(['ok' => true]);

    case 'content': // lecture du contenu (public de toute façon)
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo is_file(CONTENT_FILE) ? (string)file_get_contents(CONTENT_FILE) : '{}';
        exit;

    case 'save':
        require_auth();
        check_csrf();
        $content = json_input()['content'] ?? null;
        if (!is_array($content)) json_out(['error' => 'invalid'], 400);
        $content = sanitize_deep($content);
        if (is_file(CONTENT_FILE)) {
            @mkdir(BACKUP_DIR, 0775, true);
            $bh = BACKUP_DIR . '/.htaccess'; if (!is_file($bh)) @file_put_contents($bh, "Require all denied\n");
            @copy(CONTENT_FILE, BACKUP_DIR . '/content-' . date('Ymd-His') . '.json');
            $b = glob(BACKUP_DIR . '/content-*.json');
            if ($b && count($b) > 30) { sort($b); foreach (array_slice($b, 0, count($b) - 30) as $old) @unlink($old); }
        }
        $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json === false) json_out(['error' => 'encode'], 400);
        if (strlen($json) > 2 * 1024 * 1024) json_out(['error' => 'too_big'], 413); // garde-fou : 2 Mo max
        $tmp = CONTENT_FILE . '.tmp';
        if (file_put_contents($tmp, $json, LOCK_EX) === false)
            json_out(['error' => 'write'], 500);
        if (!@rename($tmp, CONTENT_FILE)) { @unlink($tmp); json_out(['error' => 'rename'], 500); }
        json_out(['ok' => true]);

    case 'upload':
        require_auth();
        check_csrf();
        json_out(handle_upload());

    default:
        json_out(['error' => 'unknown_action'], 400);
}

/* ---- nettoyage récursif : aucune balise HTML stockée, longueurs bornées ---- */
function sanitize_deep($x) {
    if (is_array($x)) { $o = []; foreach ($x as $k => $v) $o[$k] = sanitize_deep($v); return $o; }
    if (is_string($x)) return mb_substr(strip_tags($x), 0, 2000);
    return $x;
}

/* ---- upload durci : vraie image, ré-encodée (purge tout payload), renommée ---- */
function handle_upload(): array {
    if (empty($_FILES['file']) || ($_FILES['file']['error'] ?? 1) !== UPLOAD_ERR_OK)
        return ['error' => 'upload', 'msg' => "Échec de l'envoi."];
    $f = $_FILES['file'];
    if (($f['size'] ?? 0) > 6 * 1024 * 1024)
        return ['error' => 'too_big', 'msg' => 'Image trop lourde (max 6 Mo).'];

    $info = @getimagesize($f['tmp_name']);
    if ($info === false) return ['error' => 'not_image', 'msg' => 'Fichier non reconnu comme image.'];
    [$w, $h] = $info; $type = $info[2];

    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'jpg'];
    if (!isset($map[$type])) return ['error' => 'unsupported', 'msg' => 'Format non supporté (JPG/PNG/WebP).'];
    if (!function_exists('imagecreatetruecolor')) return ['error' => 'gd', 'msg' => 'Module image (GD) indisponible sur le serveur.'];
    $out = $map[$type];

    switch ($type) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($f['tmp_name']); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($f['tmp_name']);  break;
        case IMAGETYPE_GIF:  $img = @imagecreatefromgif($f['tmp_name']);  break;
        case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($f['tmp_name']) : null; break;
        default: $img = null;
    }
    if (!$img) return ['error' => 'decode', 'msg' => "Impossible de lire l'image."];

    $max = 1600;
    if ($w > $max || $h > $max) {
        $r = min($max / $w, $max / $h);
        $nw = max(1, (int)($w * $r)); $nh = max(1, (int)($h * $r));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($out === 'png' || $out === 'webp') { imagealphablending($dst, false); imagesavealpha($dst, true); }
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img); $img = $dst;
    }

    @mkdir(UPLOAD_DIR, 0775, true);
    $name = bin2hex(random_bytes(8)) . '.' . $out;
    $path = UPLOAD_DIR . '/' . $name;
    $ok = false;
    if ($out === 'png')       $ok = imagepng($img, $path, 6);
    elseif ($out === 'webp' && function_exists('imagewebp')) $ok = imagewebp($img, $path, 82);
    else { $name = bin2hex(random_bytes(8)) . '.jpg'; $path = UPLOAD_DIR . '/' . $name; $ok = imagejpeg($img, $path, 82); }
    imagedestroy($img);

    if (!$ok) return ['error' => 'save', 'msg' => "Échec de l'enregistrement."];
    return ['ok' => true, 'url' => UPLOAD_URLBASE . '/' . $name];
}
