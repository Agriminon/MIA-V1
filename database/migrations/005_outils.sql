-- Fiche 4 : Outils (quantités, options, prix spéciaux)

CREATE TABLE IF NOT EXISTS unites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(30) NOT NULL,
  surnoms TEXT NULL,
  UNIQUE KEY uq_unites_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO unites (nom, surnoms) VALUES
  ('ha', 'hectare\nhectares'), ('heures', 'h\nheure'), ('tonnes', 't\ntonne'), ('ballots', 'ballot\nbottes\nbotte'),
  ('pièces', 'pièce'), ('unités', 'unité'), ('m³', 'mètres cubes\nm3'), ('litres', 'l\nlitre'), ('km', 'kilomètres'), ('bennes', 'benne');

CREATE TABLE IF NOT EXISTS outils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  type_travail VARCHAR(100) NOT NULL,
  marque_id INT NULL,
  tva_reelle DECIMAL(4,1) NOT NULL DEFAULT 6,
  tva_forfait DECIMAL(4,1) NOT NULL DEFAULT 6,
  compte_compta VARCHAR(20) NULL,
  stats_seulement TINYINT(1) NOT NULL DEFAULT 0,
  surnoms TEXT NULL,
  commentaire TEXT NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  id_lea VARCHAR(30) NULL,
  KEY idx_outils_nom (nom),
  CONSTRAINT fk_outils_marque FOREIGN KEY (marque_id) REFERENCES marques(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outils_quantites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  outil_id INT NOT NULL,
  position TINYINT NOT NULL,
  unite_id INT NOT NULL,
  type ENUM('surface','duree','autre') NOT NULL DEFAULT 'autre',
  obligatoire TINYINT(1) NOT NULL DEFAULT 0,
  pas DECIMAL(4,2) NOT NULL DEFAULT 0.1,
  prix_base DECIMAL(10,4) NULL,
  a_facturer TINYINT(1) NOT NULL DEFAULT 1,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_oq_position (outil_id, position),
  CONSTRAINT fk_oq_outil FOREIGN KEY (outil_id) REFERENCES outils(id),
  CONSTRAINT fk_oq_unite FOREIGN KEY (unite_id) REFERENCES unites(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outils_listes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  outil_id INT NOT NULL,
  position TINYINT NOT NULL,
  libelle VARCHAR(60) NOT NULL,
  obligatoire TINYINT(1) NOT NULL DEFAULT 0,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_ol_position (outil_id, position),
  CONSTRAINT fk_ol_outil FOREIGN KEY (outil_id) REFERENCES outils(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outils_valeurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  liste_id INT NOT NULL,
  libelle VARCHAR(60) NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  surnoms TEXT NULL,
  archive_le DATETIME NULL,
  KEY idx_ov_liste (liste_id, ordre),
  CONSTRAINT fk_ov_liste FOREIGN KEY (liste_id) REFERENCES outils_listes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outils_valeurs_prix (
  valeur_id INT NOT NULL,
  quantite_id INT NOT NULL,
  supplement DECIMAL(10,4) NOT NULL,
  PRIMARY KEY (valeur_id, quantite_id),
  CONSTRAINT fk_ovp_valeur FOREIGN KEY (valeur_id) REFERENCES outils_valeurs(id),
  CONSTRAINT fk_ovp_quantite FOREIGN KEY (quantite_id) REFERENCES outils_quantites(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outils_prix_clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  outil_id INT NOT NULL,
  client_id INT NOT NULL,
  quantite_id INT NOT NULL,
  supplement DECIMAL(10,4) NOT NULL,
  UNIQUE KEY uq_opc (outil_id, client_id, quantite_id),
  CONSTRAINT fk_opc_outil FOREIGN KEY (outil_id) REFERENCES outils(id),
  CONSTRAINT fk_opc_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_opc_quantite FOREIGN KEY (quantite_id) REFERENCES outils_quantites(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outils_prix_tracteurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  outil_id INT NOT NULL,
  tracteur_id INT NOT NULL,
  quantite_id INT NOT NULL,
  supplement DECIMAL(10,4) NOT NULL,
  UNIQUE KEY uq_opt (outil_id, tracteur_id, quantite_id),
  CONSTRAINT fk_opt_outil FOREIGN KEY (outil_id) REFERENCES outils(id),
  CONSTRAINT fk_opt_tracteur FOREIGN KEY (tracteur_id) REFERENCES tracteurs(id),
  CONSTRAINT fk_opt_quantite FOREIGN KEY (quantite_id) REFERENCES outils_quantites(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE tracteurs ADD CONSTRAINT fk_tracteurs_outil_habituel FOREIGN KEY (outil_habituel_id) REFERENCES outils(id);

INSERT IGNORE INTO parametres (cle, valeur) VALUES ('tva_reelle_defaut', '6'), ('tva_forfait_defaut', '6');
