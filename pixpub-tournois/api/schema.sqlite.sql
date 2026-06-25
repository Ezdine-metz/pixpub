-- ============================================================
-- PIX Pub — Schéma SQLite (UNIQUEMENT pour les tests CLI du moteur)
-- Miroir de schema.sql adapté à SQLite (pas de ENUM → TEXT + CHECK,
-- INTEGER PRIMARY KEY = auto-increment, pas de ON UPDATE).
-- La production utilise schema.sql (MySQL). Garder les deux en phase.
-- ============================================================

CREATE TABLE tournois (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL,
  date_event TEXT NOT NULL,
  heure TEXT,
  max_equipes INTEGER NOT NULL DEFAULT 16,
  date_limite_inscription TEXT,
  dotation TEXT,
  prix_entree REAL DEFAULT 0,
  nb_qualifies_par_poule INTEGER DEFAULT 2,
  multi_tables INTEGER DEFAULT 0,
  nb_tables INTEGER DEFAULT 1,
  etat TEXT DEFAULT 'brouillon'
    CHECK (etat IN ('brouillon','inscriptions_ouvertes','inscriptions_fermees',
                    'poules','bracket','termine')),
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE equipes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tournoi_id INTEGER NOT NULL,
  nom_equipe TEXT NOT NULL,
  joueur1_nom TEXT NOT NULL,
  joueur2_nom TEXT,
  cherche_binome INTEGER DEFAULT 0,
  contact_type TEXT NOT NULL CHECK (contact_type IN ('email','tel')),
  contact_value TEXT NOT NULL,
  consentement_rgpd INTEGER NOT NULL DEFAULT 0,
  statut TEXT DEFAULT 'en_attente'
    CHECK (statut IN ('en_attente','validee','refusee')),
  annulation_token TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE
);

CREATE TABLE poules (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tournoi_id INTEGER NOT NULL,
  nom TEXT NOT NULL,
  FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE
);

CREATE TABLE poule_equipes (
  poule_id INTEGER NOT NULL,
  equipe_id INTEGER NOT NULL,
  victoires INTEGER DEFAULT 0,
  defaites INTEGER DEFAULT 0,
  nuls INTEGER DEFAULT 0,
  points INTEGER DEFAULT 0,
  gobelets_pour INTEGER DEFAULT 0,
  gobelets_contre INTEGER DEFAULT 0,
  rang INTEGER,
  rang_force INTEGER,
  ex_aequo INTEGER DEFAULT 0,
  PRIMARY KEY (poule_id, equipe_id),
  FOREIGN KEY (poule_id) REFERENCES poules(id) ON DELETE CASCADE,
  FOREIGN KEY (equipe_id) REFERENCES equipes(id) ON DELETE CASCADE
);

CREATE TABLE matchs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tournoi_id INTEGER NOT NULL,
  phase TEXT NOT NULL CHECK (phase IN ('poule','bracket')),
  poule_id INTEGER,
  round INTEGER,
  position_bracket INTEGER,
  equipe_a_id INTEGER,
  equipe_b_id INTEGER,
  table_num INTEGER,
  score_a INTEGER,
  score_b INTEGER,
  vainqueur_id INTEGER,
  statut TEXT DEFAULT 'a_jouer' CHECK (statut IN ('a_jouer','en_cours','termine')),
  match_suivant_id INTEGER,
  slot_suivant TEXT CHECK (slot_suivant IN ('a','b')),
  FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE
);

CREATE TABLE staff (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  login TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE audit_scores (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  match_id INTEGER NOT NULL,
  ancien_score_a INTEGER, ancien_score_b INTEGER, ancien_vainqueur_id INTEGER,
  nouveau_score_a INTEGER, nouveau_score_b INTEGER, nouveau_vainqueur_id INTEGER,
  action TEXT NOT NULL CHECK (action IN ('saisie','correction','annulation')),
  staff_id INTEGER,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
