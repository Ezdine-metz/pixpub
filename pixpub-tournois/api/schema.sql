-- ============================================================
-- PIX Pub — Plateforme Tournois Beer Pong
-- Schéma MySQL canonique (production Hostinger)
-- Base unique partagée par les 3 interfaces (public / manager / live)
-- ============================================================
-- Pour réinitialiser : SOURCE schema.sql ; (ATTENTION : DROP des tables)
-- Encodage utf8mb4 pour gérer emojis/accents dans les noms d'équipe.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_scores;
DROP TABLE IF EXISTS matchs;
DROP TABLE IF EXISTS poule_equipes;
DROP TABLE IF EXISTS poules;
DROP TABLE IF EXISTS equipes;
DROP TABLE IF EXISTS staff;
DROP TABLE IF EXISTS tournois;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Tournois — un enregistrement par tournoi, porte la machine à états
-- ------------------------------------------------------------
CREATE TABLE tournois (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL,
  date_event DATE NOT NULL,
  heure TIME,
  max_equipes INT NOT NULL DEFAULT 16,
  date_limite_inscription DATETIME,
  dotation VARCHAR(255),
  prix_entree DECIMAL(6,2) DEFAULT 0,
  nb_qualifies_par_poule INT DEFAULT 2,
  multi_tables BOOLEAN DEFAULT FALSE,            -- réservé v2 (hors périmètre v1)
  nb_tables INT DEFAULT 1,                        -- réservé v2
  etat ENUM('brouillon','inscriptions_ouvertes','inscriptions_fermees',
            'poules','bracket','termine') DEFAULT 'brouillon',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Equipes — une inscription = une équipe (duo)
-- ------------------------------------------------------------
CREATE TABLE equipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournoi_id INT NOT NULL,
  nom_equipe VARCHAR(120) NOT NULL,
  joueur1_nom VARCHAR(120) NOT NULL,
  joueur2_nom VARCHAR(120),                       -- NULL si "cherche binôme"
  cherche_binome BOOLEAN DEFAULT FALSE,
  contact_type ENUM('email','tel') NOT NULL,
  contact_value VARCHAR(190) NOT NULL,
  consentement_rgpd BOOLEAN NOT NULL DEFAULT FALSE,
  statut ENUM('en_attente','validee','refusee') DEFAULT 'en_attente',
  annulation_token CHAR(32),                      -- lien d'annulation envoyé par mail
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE,
  INDEX idx_equipes_tournoi (tournoi_id),
  INDEX idx_equipes_token (annulation_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Poules
-- ------------------------------------------------------------
CREATE TABLE poules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournoi_id INT NOT NULL,
  nom VARCHAR(20) NOT NULL,                       -- "Poule A"
  FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE,
  INDEX idx_poules_tournoi (tournoi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Poule_equipes — classement vivant, dénormalisé pour lecture rapide
-- rang_force : si non NULL, prime sur le rang calculé (forçage staff ex æquo)
-- ------------------------------------------------------------
CREATE TABLE poule_equipes (
  poule_id INT NOT NULL,
  equipe_id INT NOT NULL,
  victoires INT DEFAULT 0,
  defaites INT DEFAULT 0,
  nuls INT DEFAULT 0,
  points INT DEFAULT 0,                           -- recalculé via config SCORING
  gobelets_pour INT DEFAULT 0,
  gobelets_contre INT DEFAULT 0,
  rang INT,                                       -- recalculé après chaque score
  rang_force INT,                                 -- forçage manuel staff (ex æquo)
  ex_aequo BOOLEAN DEFAULT FALSE,                 -- flag : départage manuel requis
  PRIMARY KEY (poule_id, equipe_id),
  FOREIGN KEY (poule_id) REFERENCES poules(id) ON DELETE CASCADE,
  FOREIGN KEY (equipe_id) REFERENCES equipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Matchs — poule (round-robin) ET bracket (élimination directe)
-- match_suivant_id + slot_suivant : coeur du bracket (propagation/rollback)
-- ------------------------------------------------------------
CREATE TABLE matchs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournoi_id INT NOT NULL,
  phase ENUM('poule','bracket') NOT NULL,
  poule_id INT,                                   -- si phase=poule
  round INT,                                      -- si phase=bracket (1 = premier tour)
  position_bracket INT,                           -- ordre dans le round (dessin de l'arbre)
  equipe_a_id INT,                                -- NULL = slot indéterminé / bye
  equipe_b_id INT,
  table_num INT,                                  -- réservé v2 (multi-tables)
  score_a INT,
  score_b INT,
  vainqueur_id INT,
  statut ENUM('a_jouer','en_cours','termine') DEFAULT 'a_jouer',
  match_suivant_id INT,                           -- bracket : où va le vainqueur
  slot_suivant ENUM('a','b'),                     -- bracket : dans quel slot
  FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE,
  INDEX idx_matchs_tournoi (tournoi_id),
  INDEX idx_matchs_poule (poule_id),
  INDEX idx_matchs_phase (tournoi_id, phase)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Staff — comptes manager (login)
-- ------------------------------------------------------------
CREATE TABLE staff (
  id INT AUTO_INCREMENT PRIMARY KEY,
  login VARCHAR(60) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Audit_scores — historique des saisies, indispensable au rollback propre
-- ------------------------------------------------------------
CREATE TABLE audit_scores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  match_id INT NOT NULL,
  ancien_score_a INT, ancien_score_b INT, ancien_vainqueur_id INT,
  nouveau_score_a INT, nouveau_score_b INT, nouveau_vainqueur_id INT,
  action ENUM('saisie','correction','annulation') NOT NULL,
  staff_id INT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_match (match_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Compte staff par défaut : login=admin / mot de passe=pixpub2026
-- (à changer en prod via le manager ou un UPDATE manuel)
-- hash généré avec password_hash('pixpub2026', PASSWORD_DEFAULT)
-- ------------------------------------------------------------
INSERT INTO staff (login, password_hash) VALUES
  ('admin', '$2y$10$wH8Qf3qVf3qVf3qVf3qVfu0000000000000000000000000000000');
-- NB : le hash ci-dessus est un placeholder. Exécuter api/seed_admin.php
--      (ou le manager) pour écrire un hash valide après installation.
