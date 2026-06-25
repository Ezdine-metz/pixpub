# PIX Pub — Plateforme Tournois Beer Pong

Gestion de tournois de beer pong en duo (poules → élimination directe), avec
**3 interfaces sur une base unique** :

| Interface            | Dossier            | Sous-domaine prod        | Rôle                              |
|----------------------|--------------------|--------------------------|-----------------------------------|
| Inscription publique | `public-tournoi/`  | `pixpub.fr/tournoi`      | Inscription duo, sans compte      |
| Manager (staff)      | `manager/`         | `manager.pixpub.fr`      | Pilotage complet (login)          |
| Écran live (TV)      | `live/`            | `live.pixpub.fr/{id}`    | Affichage temps réel (lecture)    |
| API                  | `api/`             | `pixpub.fr/tournoi/api`  | Backend JSON partagé              |

Stack : **PHP 8 + MySQL**, front **HTML/CSS/JS vanilla**, temps réel par **polling
4 s** (pas de websocket). Pensé pour l'hébergement mutualisé Hostinger.

---

## Architecture

```
api/
  schema.sql          # schéma MySQL (production)
  schema.sqlite.sql   # miroir SQLite (tests CLI uniquement)
  db.php              # PDO multi-driver + helpers JSON + machine à états + CORS
  config.php          # SCORING (points + tie-breakers) — source unique
  router.php          # front-controller /api/...
  engine/             # logique pure (testable sans HTTP) :
    poules.php  classement.php  bracket.php  scores.php
    test.php          # 5 scénarios DoD (PASS/FAIL)
  endpoints/          # public.php  manager.php  live.php
  mail.php            # mails inscription (mail() ou log en dev)
  stubs/              # réponses JSON figées (dev front sans BDD : STUB_MODE=1)
  setup_dev.php       # init base SQLite de dev + données d'exemple
  seed_admin.php      # crée/réinitialise un compte staff (prod)
  purge_rgpd.php      # anonymisation RGPD post-tournoi
assets/               # theme.css (design PIX Pub) + api.js (helpers front)
config/.env.example   # variables d'environnement
serve.php             # routeur du serveur de dev (php -S)
```

Le **classement de poule** est entièrement piloté par `config.php` (modèle Tournify :
points victoire/nul/défaite + ordre des départages `points → confrontation directe →
diff gobelets → gobelets pour`). Changer de barème = éditer ce seul fichier.

Le **bracket** repose sur `match_suivant_id` + `slot_suivant` : chaque match sait où
envoyer son vainqueur, ce qui rend propagation et rollback triviaux.

---

## Développement local (Windows)

PHP/MySQL non requis sur la machine : un **PHP portable** suffit (SQLite intégré).

```sh
# 1. Config dev (SQLite) — déjà fournie dans config/.env
# 2. Initialiser la base + données d'exemple
php api/setup_dev.php           # crée admin/admin123 + un tournoi de 8 équipes

# 3. Lancer le serveur de dev
php -S localhost:8000 serve.php

#   http://localhost:8000/public-tournoi/   inscription
#   http://localhost:8000/manager/          staff (admin / admin123)
#   http://localhost:8000/live/?id=1        écran TV
```

### Tester le moteur (5 scénarios DoD)

```sh
php api/engine/test.php          # doit afficher : TOUS LES TESTS PASSENT (31/31)
```

Scénarios couverts : 16 équipes pleines · 11 équipes (poules inégales + byes) ·
égalité parfaite à 3 · forfait en bracket · rollback d'une demi-finale.

---

## Déploiement Hostinger (production)

1. **Base** : créer une base MySQL, importer `api/schema.sql`.
2. **Compte staff** : `php api/seed_admin.php admin "MotDePasseFort"`.
3. **Config** : copier `config/.env.example` → `config/.env`, renseigner `DB_*`,
   `MAIL_*`, `SESSION_SECRET`, `CORS_ORIGINS`, les `URL_*`. Laisser `DB_DRIVER=mysql`.
4. **Sous-domaines** → dossiers :
   - `pixpub.fr/tournoi`   → `public-tournoi/` (+ `api/` accessible en `/tournoi/api`)
   - `manager.pixpub.fr`   → `manager/`
   - `live.pixpub.fr`      → `live/`
   Adapter le `RewriteBase` de `api/.htaccess` au chemin réel de l'API.
5. **API distante** : comme les fronts sont sur des sous-domaines distincts, définir
   dans chaque front l'URL de l'API avant le chargement de `api.js` :
   ```html
   <script>window.API_BASE='https://pixpub.fr/tournoi/api'</script>
   ```
   et lister les 3 origines dans `CORS_ORIGINS`.
6. **RGPD** : après chaque événement, anonymiser les données personnelles :
   ```sh
   php api/purge_rgpd.php <tournoi_id>
   # ou en masse : php api/purge_rgpd.php --tous-termines-avant 2026-01-01
   ```
   (planifiable via cron Hostinger).
7. **Répétition** : tester l'écran live sur la vraie TV du bar avant la 1ʳᵉ soirée.

---

## Cycle d'un tournoi (manager)

`brouillon → inscriptions_ouvertes → inscriptions_fermees → poules → bracket → termine`

1. Créer le tournoi → **Ouvrir les inscriptions**.
2. Les duos s'inscrivent (public) ; le staff **valide / refuse / apparie** les binômes.
3. **Fermer les inscriptions** → **Générer les poules**.
4. Saisir les scores (pavé gobelets) ; classement live recalculé ; **forcer un rang**
   en cas d'ex æquo irréductible.
5. Tous les matchs de poule joués → **Générer le bracket**.
6. Saisir les scores du bracket → **Terminer** une fois la finale jouée.

L'écran live suit chaque étape automatiquement (≤ 4 s).

---

## Hors périmètre v1
Comptes joueurs, classement de saison, paiement en ligne, appariement automatique,
SMS, **multi-tables** (le schéma conserve `table_num` pour une v2).
