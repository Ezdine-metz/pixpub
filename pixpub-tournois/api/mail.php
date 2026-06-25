<?php
/**
 * mail.php — Envoi des mails transactionnels (inscription).
 *
 * Utilise mail() de PHP par défaut (suffisant sur Hostinger mutualisé). Si
 * MAIL_ENABLED=0 (dev), les mails sont seulement journalisés dans un fichier.
 * Aucune dépendance externe.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function envoyer_mail(string $to, string $sujet, string $corpsTexte): bool
{
    $actif = env('MAIL_ENABLED', '1') === '1';
    $from    = env('MAIL_FROM', 'tournois@pixpub.fr');
    $fromNom = env('MAIL_FROM_NOM', 'PIX Pub Tournois');

    if (!$actif) {
        // Dev : on log au lieu d'envoyer.
        $log = __DIR__ . '/../config/mail.log';
        @file_put_contents(
            $log,
            "---\nTO: {$to}\nSUBJECT: {$sujet}\n\n{$corpsTexte}\n",
            FILE_APPEND
        );
        return true;
    }

    $headers = [];
    $headers[] = 'From: ' . sprintf('=?UTF-8?B?%s?=', base64_encode($fromNom)) . " <{$from}>";
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'MIME-Version: 1.0';
    $sujetEnc = '=?UTF-8?B?' . base64_encode($sujet) . '?=';

    return @mail($to, $sujetEnc, $corpsTexte, implode("\r\n", $headers));
}

/** Mail de confirmation au joueur, avec lien d'annulation. */
function mail_confirmation_inscription(array $tournoi, array $equipe): void
{
    if (($equipe['contact_type'] ?? '') !== 'email') return;   // pas d'email => rien
    $to = $equipe['contact_value'];

    $urlPublic = rtrim(env('URL_PUBLIC', ''), '/');
    $urlApi    = rtrim(env('URL_API', $urlPublic . '/api'), '/');
    $lienAnnul = $urlApi . '/inscription/annuler/' . $equipe['annulation_token'];

    $corps =
        "Salut !\n\n" .
        "Ton inscription au tournoi \"{$tournoi['nom']}\" (le {$tournoi['date_event']}) est bien reçue.\n" .
        "Équipe : {$equipe['nom_equipe']}\n" .
        "Joueur 1 : {$equipe['joueur1_nom']}\n" .
        ($equipe['joueur2_nom'] ? "Joueur 2 : {$equipe['joueur2_nom']}\n" : "Binôme : recherché\n") .
        "\nElle sera validée par le staff avant le tournoi.\n\n" .
        "Besoin d'annuler ? Clique ici :\n{$lienAnnul}\n\n" .
        "À très vite au PIX Pub 🍻";

    envoyer_mail($to, "PIX Pub — Inscription reçue : {$tournoi['nom']}", $corps);
}

/** Notification au staff à chaque nouvelle inscription. */
function mail_notif_staff(array $tournoi, array $equipe): void
{
    $staff = env('MAIL_STAFF', '');
    if ($staff === '') return;

    $corps =
        "Nouvelle inscription à valider.\n\n" .
        "Tournoi : {$tournoi['nom']}\n" .
        "Équipe : {$equipe['nom_equipe']}\n" .
        "Joueur 1 : {$equipe['joueur1_nom']}\n" .
        ($equipe['joueur2_nom'] ? "Joueur 2 : {$equipe['joueur2_nom']}\n" : "Binôme : recherché\n") .
        "Contact : {$equipe['contact_type']} -> {$equipe['contact_value']}\n";

    envoyer_mail($staff, "PIX Pub — Inscription à valider ({$tournoi['nom']})", $corps);
}
