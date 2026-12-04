-- MIA : base commune (personnel, comptes, droits, historique, notes, fichiers)
-- Toutes les tables en utf8mb4. On archive au lieu de supprimer (archive_le vide = actif).

CREATE TABLE IF NOT EXISTS personnel (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prenom VARCHAR(60) NOT NULL,
  nom VARCHAR(60) NOT NULL,
  initiales VARCHAR(4) NULL,
  couleur CHAR(7) NULL COMMENT '#RRGGBB pour le planning',
  telephone VARCHAR(30) NULL,
  fonction VARCHAR(60) NULL,
  commentaire TEXT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  KEY idx_personnel_nom (nom, prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  personne_id INT NOT NULL,
  identifiant VARCHAR(100) NOT NULL,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  doit_changer_mdp TINYINT(1) NOT NULL DEFAULT 1,
  role ENUM('chauffeur','bureau','gerant','client') NOT NULL DEFAULT 'chauffeur',
  peut_devis TINYINT(1) NOT NULL DEFAULT 0,
  planning_visible ENUM('siens','tous') NOT NULL DEFAULT 'siens',
  actif TINYINT(1) NOT NULL DEFAULT 1,
  essais_rates INT NOT NULL DEFAULT 0,
  bloque_jusqua DATETIME NULL,
  derniere_connexion DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_identifiant (identifiant),
  UNIQUE KEY uq_personne (personne_id),
  CONSTRAINT fk_utilisateur_personne FOREIGN KEY (personne_id) REFERENCES personnel(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS droits (
  utilisateur_id INT NOT NULL,
  module VARCHAR(40) NOT NULL,
  ajouter TINYINT(1) NOT NULL DEFAULT 0,
  consulter TINYINT(1) NOT NULL DEFAULT 1,
  modifier TINYINT(1) NOT NULL DEFAULT 0,
  supprimer TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (utilisateur_id, module),
  CONSTRAINT fk_droits_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS droits_mia (
  info VARCHAR(40) PRIMARY KEY,
  autorise TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO droits_mia (info, autorise) VALUES
  ('entretiens', 1), ('planning', 1), ('parcelles', 1), ('notes_outils', 1),
  ('stocks', 0), ('prix', 0), ('factures', 0);

CREATE TABLE IF NOT EXISTS appareils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  nom VARCHAR(150) NULL,
  jeton_hash CHAR(64) NOT NULL,
  cree_le DATETIME NOT NULL,
  dernier_acces DATETIME NOT NULL,
  revoque_le DATETIME NULL,
  KEY idx_appareils_utilisateur (utilisateur_id),
  CONSTRAINT fk_appareils_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historique (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NULL,
  fiche VARCHAR(40) NOT NULL,
  fiche_id INT NOT NULL,
  action VARCHAR(30) NOT NULL COMMENT 'creation, modification, archivage, desarchivage, fusion, validation…',
  champ VARCHAR(60) NULL,
  ancienne_valeur TEXT NULL,
  nouvelle_valeur TEXT NULL,
  le DATETIME NOT NULL,
  KEY idx_historique_fiche (fiche, fiche_id, le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fiche VARCHAR(40) NOT NULL,
  fiche_id INT NOT NULL,
  texte TEXT NOT NULL,
  auteur_id INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  KEY idx_notes_fiche (fiche, fiche_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fichiers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fiche VARCHAR(40) NOT NULL,
  fiche_id INT NOT NULL,
  nom_origine VARCHAR(255) NOT NULL,
  chemin VARCHAR(255) NOT NULL COMMENT 'relatif au dossier fichiers/',
  type_mime VARCHAR(100) NULL,
  taille INT NULL,
  auteur_id INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  KEY idx_fichiers_fiche (fiche, fiche_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parametres (
  cle VARCHAR(60) PRIMARY KEY,
  valeur TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
