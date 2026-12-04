-- Fiche 1 : Clients

CREATE TABLE IF NOT EXISTS types_tva (
  code VARCHAR(30) PRIMARY KEY,
  libelle VARCHAR(60) NOT NULL,
  numero_tva_obligatoire TINYINT(1) NOT NULL DEFAULT 0,
  ordre INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO types_tva (code, libelle, numero_tva_obligatoire, ordre) VALUES
  ('reelle', 'Réelle', 0, 1),
  ('forfait', 'Forfait', 0, 2),
  ('cocontractant', 'Co-contractant', 1, 3),
  ('intracom', 'Intracom.', 1, 4),
  ('intracom_vente', 'Intracom. vente', 1, 5),
  ('intracom_service', 'Intracom. service', 1, 6),
  ('hors_ue', 'Hors UE', 0, 7),
  ('marge', 'Marge', 0, 8);

CREATE TABLE IF NOT EXISTS pays (
  code CHAR(2) PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  ordre INT NOT NULL DEFAULT 99
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO pays (code, nom, ordre) VALUES
  ('BE', 'Belgique', 1), ('FR', 'France', 2), ('NL', 'Pays-Bas', 3), ('LU', 'Luxembourg', 4), ('DE', 'Allemagne', 5);

CREATE TABLE IF NOT EXISTS clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_client INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  nom_normalise VARCHAR(100) NOT NULL DEFAULT '' COMMENT 'sans accents ni majuscules, pour les doublons',
  nom_facturation VARCHAR(150) NOT NULL,
  rue VARCHAR(150) NULL,
  code_postal VARCHAR(10) NULL,
  localite VARCHAR(100) NULL,
  pays CHAR(2) NOT NULL DEFAULT 'BE',
  telephone VARCHAR(30) NULL,
  gsm VARCHAR(30) NULL,
  contact VARCHAR(100) NULL,
  email VARCHAR(150) NULL,
  type_tva VARCHAR(30) NOT NULL DEFAULT 'reelle',
  numero_tva VARCHAR(20) NULL,
  numero_entreprise VARCHAR(20) NULL,
  client_facture_id INT NULL,
  compte_compta VARCHAR(20) NULL,
  phytolicence VARCHAR(30) NULL,
  remise_defaut DECIMAL(5,2) NOT NULL DEFAULT 0,
  surnoms TEXT NULL,
  commentaire TEXT NULL,
  nouveau TINYINT(1) NOT NULL DEFAULT 0,
  verifie_par INT NULL,
  verifie_le DATETIME NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  fusionne_dans_id INT NULL,
  id_lea VARCHAR(30) NULL,
  UNIQUE KEY uq_numero_client (numero_client),
  KEY idx_clients_nom (nom),
  KEY idx_clients_nom_normalise (nom_normalise),
  KEY idx_clients_localite (localite),
  KEY idx_clients_tva (numero_tva),
  CONSTRAINT fk_clients_facture FOREIGN KEY (client_facture_id) REFERENCES clients(id),
  CONSTRAINT fk_clients_type_tva FOREIGN KEY (type_tva) REFERENCES types_tva(code),
  CONSTRAINT fk_clients_pays FOREIGN KEY (pays) REFERENCES pays(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
