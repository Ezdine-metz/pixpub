<?php
/* genhash.php — génère le hash d'un mot de passe à coller dans config.php.
   ⚠️ SUPPRIME ce fichier du serveur une fois le mot de passe défini. */
header('Content-Type: text/html; charset=utf-8');
$hash = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $hash = password_hash((string)($_POST['p'] ?? ''), PASSWORD_DEFAULT);
}
?>
<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1">
<body style="font-family:system-ui;max-width:560px;margin:3rem auto;padding:0 1rem;background:#0b0b10;color:#eee">
<h2>Générer le mot de passe admin</h2>
<form method="post">
  <input name="p" placeholder="nouveau mot de passe" style="padding:.6rem;width:70%;font-size:1rem">
  <button style="padding:.6rem 1rem;font-size:1rem">Générer</button>
</form>
<?php if ($hash !== null): ?>
  <p>Colle ceci dans <code>admin/config.php</code> (champ <code>pass_hash</code>) :</p>
  <textarea style="width:100%;height:90px;font-family:monospace"><?= htmlspecialchars($hash) ?></textarea>
  <p style="color:#ff6b6b"><b>Puis supprime genhash.php du serveur.</b></p>
<?php endif; ?>
</body>
