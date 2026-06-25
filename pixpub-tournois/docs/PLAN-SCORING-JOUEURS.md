# Plan — Couche « Scoring Joueurs » (Points + Niveau)

> Spec source : `Systeme-Scoring-BeerPong.pdf` (Obynox, v1.0).
> Statut : **planification — à valider avant de coder.**
> Ce document décrit comment ajouter le système de classement **individuel de
> joueurs** par-dessus la plateforme de tournoi existante, sans la casser.

---

## 1. Contexte & objectif

La plateforme actuelle gère **un tournoi** (poules → bracket) et classe des
**équipes** par tournoi (modèle Tournify). Le PDF demande autre chose :
transformer les résultats de duos en **classement individuel de joueurs, cumulé
soirée après soirée**, avec **deux classements complémentaires** :

- **Points** (visible) — addition simple, fidélisante : `+3` victoire, `+1`
  défaite, `+1` bonus large victoire (mode précis).
- **Niveau** (en coulisses) — note type **Elo adaptée au 2v2** : mesure le vrai
  talent en tenant compte de la force des adversaires ET du partenaire. Désigne
  le **MVP**. Départage les égalités de Points.

C'est une **brique additive** : le PDF ne parle ni de poules ni de bracket. Notre
tournoi produit la matière première (matchs de duo + gobelets) ; cette couche la
consomme.

---

## 2. Principe d'intégration (clé de voûte)

```
  Tournoi (existant)                     Scoring Joueurs (nouveau)
  ──────────────────                     ─────────────────────────
  saisirScore() marque un                 appliquerScoringJoueurs($matchId)
  match 'termine' ──────────hook────────►  - +Points aux 4 joueurs
  (poule OU bracket)                       - recalcul Niveau (Elo 2v2)
                                           - écrit rating_history
  annulerScore() ───────────hook────────►  recompute par REJEU de l'historique
```

- **Réutilise tel quel** : `matchs.score_a/score_b` (déjà des gobelets),
  `audit_scores`, le scoring d'équipe Tournify (inchangé), `config.php`.
- **Ne touche pas** au moteur poules/bracket : on branche un *hook* en fin de
  `saisirScore()` / `annulerScore()` (un seul point d'ancrage chacun).
- Le scoring joueurs est **transversal aux tournois** (données de saison), alors
  que le classement de poule reste **propre à un tournoi**.

---

## 3. Modèle de données (nouvelles tables)

```sql
-- Identité joueur stable (cross-tournois)
CREATE TABLE joueurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom_affiche VARCHAR(120) NOT NULL,
  nom_normalise VARCHAR(120) NOT NULL,     -- lower+sans accents, pour dédup/autocomplete
  compte_email VARCHAR(190),               -- NULL = profil fantôme (réclamable + tard)
  est_fantome BOOLEAN DEFAULT TRUE,
  fusionne_vers INT NULL,                   -- si doublon fusionné, pointe vers le gagnant
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (nom_normalise)
);

-- Statistiques cumulées (le double classement)
CREATE TABLE joueur_stats (
  joueur_id INT PRIMARY KEY,
  points_total INT DEFAULT 0,               -- classement VISIBLE
  niveau DECIMAL(8,2) DEFAULT 1000.00,      -- classement EN COULISSES (Elo)
  matchs INT DEFAULT 0,
  victoires INT DEFAULT 0,
  defaites INT DEFAULT 0,
  matchs_classes INT DEFAULT 0,             -- pour le K dégressif
  FOREIGN KEY (joueur_id) REFERENCES joueurs(id) ON DELETE CASCADE
);

-- Journal Elo : rejouable, sert au rollback et aux courbes de progression
CREATE TABLE rating_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  joueur_id INT NOT NULL,
  match_id INT NOT NULL,
  ancien_niveau DECIMAL(8,2), nouveau_niveau DECIMAL(8,2), delta DECIMAL(8,2),
  points_gagnes INT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (joueur_id), INDEX (match_id)
);
```

**Lien équipe → joueurs** (sur la table `equipes` existante) :
```sql
ALTER TABLE equipes ADD COLUMN joueur1_id INT NULL;
ALTER TABLE equipes ADD COLUMN joueur2_id INT NULL;
ALTER TABLE tournois ADD COLUMN mode_scoring ENUM('rapide','precis') DEFAULT 'precis';
ALTER TABLE tournois ADD COLUMN scoring_joueurs BOOLEAN DEFAULT FALSE; -- active la couche
```

> Le scoring joueurs ne s'applique que si `tournois.scoring_joueurs = TRUE` ET que
> les `equipes` du match ont leurs 2 `joueurX_id` renseignés. Sinon le hook
> no-op : un tournoi peut rester « équipes seulement » comme aujourd'hui.

---

## 4. Identité joueurs

- **Saisie** : au moment de **valider une inscription** (manager), le staff
  identifie les 2 joueurs via **autocomplete** sur `joueurs.nom_normalise`.
  - existant → on relie `joueurX_id`.
  - inconnu → création d'un **profil fantôme** (`est_fantome=1`).
- **Réclamation** : un joueur qui crée un compte peut réclamer son profil fantôme
  (match par nom/email) → `est_fantome=0`, `compte_email` rempli.
- **Fusion des doublons** (action admin) : « Léa » vs « lea » → fusionne B dans A :
  réassigne `equipes.joueurX_id`, marque `joueurs.fusionne_vers`, puis **recalcule**
  (cf. §6 rollback) pour fusionner proprement Points + Niveau.

---

## 5. Modes de saisie

`tournois.mode_scoring` choisi à la création :

- **rapide** : on note seulement le vainqueur. En interne `score 1–0`, marge `m=1`,
  pas de bonus. Le pavé gobelets est masqué côté manager.
- **précis** : on note les **gobelets restants du vainqueur** (déjà supporté par
  notre saisie). Marge = écart de gobelets ; **large victoire = ≥ 5 d'écart** →
  `+1` Point bonus au duo gagnant + multiplicateur de marge Elo.

> Aucun reparamétrage : les deux modes alimentent les mêmes tables. Valeurs
> (3/1/+1, seuil 5, K, m) centralisées dans `config.php` → `scoring_joueurs`.

---

## 6. Moteurs de calcul

### 6.1 Points (cumul simple, par joueur)
Pour chaque match terminé, pour chacun des 4 joueurs :
```
joueur du duo gagnant : +3   (+1 bonus si large victoire en mode précis)
joueur du duo perdant : +1
```
→ `joueur_stats.points_total` incrémenté.

### 6.2 Niveau (Elo adapté 2v2)
```
R_duoA = (niveau J1A + niveau J2A) / 2          (idem duo B)
E_duoA = 1 / (1 + 10^((R_duoB − R_duoA) / 400)) (probabilité de victoire de A)
S      = 1 si A gagne, 0 sinon
m      = marge : rapide → 1 ; précis → 1 + (écart_gobelets / seuil)·0,5  (borné 1…1,5)
Pour chaque joueur i :
  K_i   = 40 si matchs_classes_i < 10 ; 20 si < 30 ; sinon 10  (dégressif, réglable)
  delta_i = K_i · m · (S_duo_du_joueur − E_duo_du_joueur)
  niveau_i += delta_i ; matchs_classes_i++ ; écrire rating_history
```
- Niveau initial : `1000`.
- **MVP** = meilleur `niveau` (avec un minimum de matchs classés, ex. ≥ 5).

### 6.3 Rollback / correction (le point délicat)
L'Elo est **ordre-dépendant** : annuler un match au milieu fausse les suivants.
**Approche retenue (sûre, suffisante pour un bar)** : on **rejoue** depuis
`rating_history`.
- `annulerScore()` ou `saisirScore()` (correction) déclenche un **recompute** :
  remettre `joueur_stats` à zéro pour les joueurs impactés et **rejouer dans
  l'ordre** tous leurs matchs terminés (l'historique est journalisé).
- Volume bar (quelques centaines de matchs/saison) → recalcul instantané.
- Alternative plus simple mais approximative : soustraire le `delta` stocké
  (acceptable si on annule surtout le **dernier** match). À trancher avec le dev.

---

## 7. Interfaces

- **Manager**
  - Création tournoi : sélecteur `mode_scoring` + case « activer le scoring joueurs ».
  - Validation inscription : **autocomplete des 2 joueurs** (+ création fantôme).
  - Saisie score : inchangée en précis ; en rapide, juste « vainqueur ».
  - Admin : **fusion des doublons** de joueurs.
- **Classement joueurs** (nouvelle page, publique) : tableau trié par **Points**,
  colonne **Niveau**, **badge MVP**. Égalité de Points → tri par Niveau.
- **Fiche joueur** (comptes) : historique des matchs, **courbe de progression**
  du Niveau (depuis `rating_history`), stats perso.
- **Écran live** : option d'afficher le Top joueurs de la soirée (réutilise le
  polling existant).

---

## 8. Découpage & effort (relatif)

| Lot | Contenu | Effort | Dépend de |
|-----|---------|:------:|-----------|
| **J1 — Données** | tables `joueurs`/`joueur_stats`/`rating_history`, ALTER equipes/tournois, `config.scoring_joueurs` | **S** | — |
| **J2 — Identité** | autocomplete + création fantôme à la validation, endpoints joueurs | **M** | J1 |
| **J3 — Moteur Points** | hook + cumul +3/+1/+1, tests CLI | **S** | J1 |
| **J4 — Moteur Niveau** | Elo 2v2 (E, m, K), rating_history, tests CLI (scénarios de référence) | **L** | J1 |
| **J5 — Rollback/recompute** | rejeu de l'historique sur correction/annulation/fusion | **M** | J3, J4 |
| **J6 — Fronts** | page classement joueurs + MVP, fiche joueur + courbe, fusion admin | **M/L** | J2–J5 |

> Risque principal : **J4 + J5** (justesse Elo et cohérence du rollback). À
> sécuriser par un `test.php` dédié (rejouer une séquence connue, vérifier
> idempotence du recompute) sur le modèle des 5 scénarios du moteur tournoi.

---

## 9. Décisions (verrouillées) & questions restantes

**Verrouillé :**
1. ✅ **Algorithme Niveau = Elo 2v2** (pas TrueSkill). Plus simple à coder/expliquer ;
   suffisant pour le volume d'un bar.
2. ✅ **Rollback = rejeu de l'historique** (`rating_history` rejoué dans l'ordre).
   Exact, gère les corrections au milieu et les fusions de doublons.
3. ✅ **Classement joueurs PUBLIC dès la v1** : page dédiée (Points + Niveau + MVP)
   + option d'affichage sur l'écran live.

**Encore en recherche :**
4. 🔎 **Comptes / identité joueurs** : table interne MySQL vs Supabase vs autre.
   Le client investigue séparément (prompt de recherche fourni). Tant que non
   tranché, J2 (identité) est planifié mais **non démarré** ; J1/J3/J4/J5 (données +
   moteurs) ne dépendent que d'une table `joueurs` minimale et peuvent avancer.

**À régler ensemble (constantes, non bloquant) :**
5. K (40/20/10), seuil large victoire (5 gobelets), bornes de marge (1–1,5),
   niveau initial (1000), minimum de matchs pour le MVP (5). Valeurs proposées,
   centralisées dans `config.php`.

---

## 10. Ce qui NE change pas

Le tournoi (poules/bracket), le classement d'équipe Tournify, l'écran live, les
inscriptions et la machine à états restent **identiques**. Cette couche est
optionnelle par tournoi (`scoring_joueurs`), donc déployable sans risque sur
l'existant déjà livré et vérifié.
