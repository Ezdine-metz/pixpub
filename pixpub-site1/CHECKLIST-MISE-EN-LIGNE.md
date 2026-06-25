# Checklist de mise en ligne — PIX Pub

## 🔴 À FAIRE absolument avant de livrer (actions manuelles)

- [ ] **Changer le mot de passe admin.** En local, ouvrir `admin/genhash.php`, générer le hash du nouveau mot de passe, le coller dans `admin/config.php` (champ `pass_hash`). Ne jamais garder `pixpub2026`.
- [ ] **Supprimer `admin/genhash.php` du serveur** après avoir défini le mot de passe (le `.htaccess` le bloque déjà en double sécurité, mais le supprimer reste le plus propre).
- [ ] **Définir un `RUN_TOKEN` secret** dans `fetch_classement.php` (ligne ~22) : remplacer `CHANGE-MOI-token-secret-cron` par une valeur aléatoire à toi.
- [ ] **Ne pas committer `admin/config.php`** avec de vrais identifiants. L'ajouter à un `.gitignore` ou le garder hors dépôt public.

## ⚙️ Configuration serveur

- [ ] **CRON du classement** : appeler le script en ligne de commande (pas via URL) :
      `*/5 * * * * php /chemin/vers/fetch_classement.php`
      (le chemin exact s'affiche en exécutant le script une fois en CLI).
- [ ] Si tu dois le déclencher depuis le navigateur, utiliser `…/fetch_classement.php?key=TON_RUN_TOKEN`.
- [ ] Vérifier que **GD est activé** sur le serveur PHP (nécessaire pour l'upload d'images).
- [ ] Vérifier que les dossiers `uploads/` et la racine sont **inscriptibles** par PHP (création de `content.json`, `scores.json`, `.backups/`).
- [ ] Confirmer que **HTTPS est actif** (le `.htaccess` force la redirection).

## ✅ Corrections déjà appliquées dans le code

- `fetch_classement.php` : accès web bloqué sauf token (`?key=`), exécution CRON en CLI OK, plus de fuite des chemins serveur en HTTP.
- `scores.php` : anti-spam par IP (20 soumissions / 10 min), vérification d'origine sur POST, écriture verrouillée (`flock`).
- `.htaccess` : `genhash.php` bloqué, fichier de rate-limit protégé, **Content-Security-Policy** ajoutée.
- `admin/api.php` : la sauvegarde renvoie une vraie erreur si l'écriture/renommage échoue + garde-fou de taille (2 Mo) + verrou d'écriture.
- `index.html` : les liens venant du contenu admin (Instagram, Facebook, billetterie) sont assainis — seuls `http(s)://` et `mailto:` sont acceptés (neutralise `javascript:`).

## 🔎 Tests rapides après déploiement

- [ ] Se connecter à `/admin/`, modifier un contenu, vérifier l'enregistrement (badge « Enregistré »).
- [ ] Uploader une image dans la galerie → vérifier qu'elle apparaît et qu'un fichier aléatoire est créé dans `uploads/`.
- [ ] Tester 6 connexions ratées → message « Trop d'essais » (anti-force-brute).
- [ ] Ouvrir `https://…/admin/config.php` et `…/admin/genhash.php` → doivent renvoyer **403/refusé**.
- [ ] Ouvrir `https://…/fetch_classement.php` sans token → doit renvoyer **403**.
- [ ] Vérifier que le site public charge le classement et le Top 5 du mini-jeu.

## 💡 Améliorations optionnelles (plus tard)

- Page mentions légales / RGPD (obligatoire en France pour un site pro).
- Déplacer la clé Firebase et la config hors du code si le projet grossit.
- Logs d'accès admin (connexions réussies/échouées) pour le suivi.
