<?php
/**
 * endpoints/public.php — API publique (inscription, sans compte).
 *
 * - GET  /api/tournois                  liste des tournois à venir
 * - GET  /api/tournoi/{id}              détail + places restantes
 * - POST /api/inscription               crée une équipe (en_attente) + mails
 * - GET  /api/inscription/annuler/{tok} annule via le token du mail
 *
 * Anti-spam (sans compte) : honeypot + délai mini de remplissage + rate-limit IP.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../mail.php';

/** Places restantes = max_equipes − équipes validées. */
function places_restantes(PDO $db, array $tournoi): int
{
    $st = $db->prepare("SELECT COUNT(*) FROM equipes WHERE tournoi_id = ? AND statut = 'validee'");
    $st->execute([$tournoi['id']]);
    return max(0, (int) $tournoi['max_equipes'] - (int) $st->fetchColumn());
}

/** Les inscriptions sont-elles réellement ouvertes ? */
function inscriptions_ouvertes(array $tournoi, int $places): bool
{
    if ($tournoi['etat'] !== 'inscriptions_ouvertes') return false;
    if ($places <= 0) return false;
    $limite = $tournoi['date_limite_inscription'] ?? null;
    if ($limite && strtotime($limite) < time()) return false;
    return true;
}

function public_liste_tournois(PDO $db): void
{
    $st = $db->query(
        "SELECT * FROM tournois
         WHERE etat NOT IN ('brouillon')
         ORDER BY date_event ASC, heure ASC"
    );
    $out = [];
    foreach ($st->fetchAll() as $t) {
        $places = places_restantes($db, $t);
        $out[] = [
            'id'                      => (int) $t['id'],
            'nom'                     => $t['nom'],
            'date_event'              => $t['date_event'],
            'heure'                   => $t['heure'],
            'max_equipes'             => (int) $t['max_equipes'],
            'places_restantes'        => $places,
            'date_limite_inscription' => $t['date_limite_inscription'],
            'dotation'                => $t['dotation'],
            'prix_entree'             => (float) $t['prix_entree'],
            'etat'                    => $t['etat'],
            'inscriptions_ouvertes'   => inscriptions_ouvertes($t, $places),
        ];
    }
    json_out($out);
}

function public_detail_tournoi(PDO $db, int $id): void
{
    $st = $db->prepare("SELECT * FROM tournois WHERE id = ? AND etat <> 'brouillon'");
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) json_error('Tournoi introuvable', 404);

    $places = places_restantes($db, $t);
    json_out([
        'id'                      => (int) $t['id'],
        'nom'                     => $t['nom'],
        'date_event'              => $t['date_event'],
        'heure'                   => $t['heure'],
        'max_equipes'             => (int) $t['max_equipes'],
        'places_restantes'        => $places,
        'date_limite_inscription' => $t['date_limite_inscription'],
        'dotation'                => $t['dotation'],
        'prix_entree'             => (float) $t['prix_entree'],
        'nb_qualifies_par_poule'  => (int) $t['nb_qualifies_par_poule'],
        'etat'                    => $t['etat'],
        'inscriptions_ouvertes'   => inscriptions_ouvertes($t, $places),
    ]);
}

/* ----------------------- Anti-spam ----------------------- */

/** Rate-limit par IP via fichiers dans le temp système (comme poker-proxy.php). */
function antispam_rate_limit(): void
{
    $cfg = config()['antispam'];
    $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $fic = sys_get_temp_dir() . '/pixpub_insc_' . md5($ip) . '.json';

    $now = time();
    $hist = [];
    if (is_file($fic)) {
        $hist = json_decode((string) file_get_contents($fic), true) ?: [];
    }
    // ne garde que la dernière minute
    $hist = array_values(array_filter($hist, fn($t) => $t > $now - 60));
    if (count($hist) >= $cfg['rate_limit_par_minute']) {
        json_error('Trop de tentatives. Réessaie dans une minute.', 429);
    }
    $hist[] = $now;
    @file_put_contents($fic, json_encode($hist));
}

function public_creer_inscription(PDO $db): void
{
    $b = json_body();
    if (!$b) $b = $_POST;   // tolère form-encoded

    // 1) Honeypot : champ caché 'website' rempli => bot => succès silencieux.
    if (!empty($b['website'])) {
        json_out(['ok' => true]);   // on ne révèle pas le rejet
    }

    // 2) Délai mini de remplissage.
    $cfg = config()['antispam'];
    $charge = isset($b['form_loaded_at']) ? (int) $b['form_loaded_at'] : 0;
    if ($charge > 0) {
        $ecoule = time() - intdiv($charge, 1000);   // form_loaded_at en ms côté JS
        if ($ecoule < $cfg['delai_min_secondes']) {
            json_out(['ok' => true]);   // trop rapide => bot => silencieux
        }
    }

    // 3) Rate-limit IP.
    antispam_rate_limit();

    // 4) Validation des champs.
    $tournoiId = (int) ($b['tournoi_id'] ?? 0);
    $st = $db->prepare('SELECT * FROM tournois WHERE id = ?');
    $st->execute([$tournoiId]);
    $tournoi = $st->fetch();
    if (!$tournoi) json_error('Tournoi introuvable', 404);

    $places = places_restantes($db, $tournoi);
    if (!inscriptions_ouvertes($tournoi, $places)) {
        json_error('Les inscriptions sont fermées pour ce tournoi.', 409);
    }

    $nomEquipe = trim((string) ($b['nom_equipe'] ?? ''));
    $joueur1   = trim((string) ($b['joueur1_nom'] ?? ''));
    $chercheBinome = !empty($b['cherche_binome']);
    $joueur2   = $chercheBinome ? null : trim((string) ($b['joueur2_nom'] ?? ''));
    $contactType  = ($b['contact_type'] ?? '') === 'tel' ? 'tel' : 'email';
    $contactValue = trim((string) ($b['contact_value'] ?? ''));
    $consent   = !empty($b['consentement_rgpd']);

    $erreurs = [];
    if ($nomEquipe === '')  $erreurs[] = "Le nom d'équipe est obligatoire.";
    if ($joueur1 === '')    $erreurs[] = 'Le joueur 1 est obligatoire.';
    if (!$chercheBinome && ($joueur2 === '' || $joueur2 === null)) {
        $erreurs[] = 'Indique le joueur 2 ou coche « je cherche un binôme ».';
    }
    if ($contactValue === '') $erreurs[] = 'Un contact est obligatoire.';
    if ($contactType === 'email' && !filter_var($contactValue, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'email n'est pas valide.";
    }
    if (!$consent) $erreurs[] = 'Le consentement RGPD est obligatoire.';
    if ($erreurs) json_error(implode(' ', $erreurs), 422, ['details' => $erreurs]);

    // 5) Création (statut en_attente) + token d'annulation.
    $token = bin2hex(random_bytes(16));   // 32 caractères hex
    $st = $db->prepare(
        "INSERT INTO equipes
            (tournoi_id, nom_equipe, joueur1_nom, joueur2_nom, cherche_binome,
             contact_type, contact_value, consentement_rgpd, statut, annulation_token)
         VALUES (?,?,?,?,?,?,?,1,'en_attente',?)"
    );
    $st->execute([
        $tournoiId, $nomEquipe, $joueur1, $joueur2, $chercheBinome ? 1 : 0,
        $contactType, $contactValue, $token,
    ]);
    $equipeId = (int) $db->lastInsertId();

    $equipe = [
        'id' => $equipeId, 'nom_equipe' => $nomEquipe, 'joueur1_nom' => $joueur1,
        'joueur2_nom' => $joueur2, 'contact_type' => $contactType,
        'contact_value' => $contactValue, 'annulation_token' => $token,
    ];

    // 6) Mails (confirmation joueur + notif staff).
    try {
        mail_confirmation_inscription($tournoi, $equipe);
        mail_notif_staff($tournoi, $equipe);
    } catch (Throwable $e) { /* l'échec mail ne bloque pas l'inscription */ }

    json_out(['ok' => true, 'equipe_id' => $equipeId, 'statut' => 'en_attente'], 201);
}

function public_annuler_inscription(PDO $db, string $token): void
{
    $token = preg_replace('/[^a-f0-9]/', '', $token);
    if (strlen($token) !== 32) json_error('Lien invalide', 400);

    $st = $db->prepare('SELECT id, statut FROM equipes WHERE annulation_token = ?');
    $st->execute([$token]);
    $eq = $st->fetch();
    if (!$eq) json_error('Inscription introuvable ou déjà annulée', 404);

    // Suppression définitive (libère la place + RGPD).
    $db->prepare('DELETE FROM equipes WHERE id = ?')->execute([(int) $eq['id']]);

    // Réponse HTML simple (le lien est cliqué depuis un mail, hors front JS).
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Inscription annulée</title>'
       . '<style>body{font-family:system-ui;background:#0B0B10;color:#F2EFE6;'
       . 'display:flex;min-height:100vh;align-items:center;justify-content:center;text-align:center;padding:2rem}'
       . 'h1{color:#FF2E4D}</style>'
       . '<div><h1>Inscription annulée</h1><p>Ta place a été libérée. À bientôt au PIX Pub 🍻</p></div>';
    exit;
}
