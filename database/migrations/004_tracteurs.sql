-- Fiche 3 : Tracteurs

CREATE TABLE IF NOT EXISTS marques (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_marques_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO marques (nom) VALUES ('Case IH'), ('Fendt'), ('John Deere'), ('New Holland'), ('Massey Ferguson'), ('Claas'), ('Deutz-Fahr'), ('Valtra'), ('Kubota'), ('Manitou'), ('JCB'), ('Holmer'), ('Ropa');

CREATE TABLE IF NOT EXISTS tracteurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  marque_id INT NULL,
  modele VARCHAR(60) NULL,
  annee SMALLINT NULL,
  genre ENUM('tracteur','automotrice','chargeur','camion','autre') NOT NULL DEFAULT 'tracteur',
  compteur_h DECIMAL(8,1) NULL,
  etat ENUM('service','atelier') NOT NULL DEFAULT 'service',
  heures_dispo_jour DECIMAL(4,1) NULL DEFAULT 10.0,
  outil_habituel_id INT NULL COMMENT 'vers outils.id (fiche 4)',
  surnoms TEXT NULL,
  boitier_id VARCHAR(60) NULL COMMENT 'Karnott (fiche 19)',
  commentaire TEXT NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  id_lea VARCHAR(30) NULL,
  KEY idx_tracteurs_nom (nom),
  CONSTRAINT fk_tracteurs_marque FOREIGN KEY (marque_id) REFERENCES marques(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
