-- Fiche 9 : prix et lignes à facturer

CREATE TABLE IF NOT EXISTS tva_codes (
  code VARCHAR(20) PRIMARY KEY,
  libelle VARCHAR(60) NOT NULL,
  taux DECIMAL(4,1) NOT NULL DEFAULT 0,
  mention_legale VARCHAR(255) NULL COMMENT 'texte à faire valider par le comptable (fiche 17)',
  ordre INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tva_codes (code, libelle, taux, ordre) VALUES
  ('0', '0 %', 0, 1), ('6', '6 %', 6, 2), ('12', '12 %', 12, 3), ('21', '21 %', 21, 4),
  ('cocontractant', 'Co-contractant', 0, 5), ('intracom', 'Intracom.', 0, 6), ('intracom_vente', 'Intracom. vente', 0, 7),
  ('intracom_service', 'Intracom. service', 0, 8), ('hors_ue', 'Hors UE', 0, 9), ('marge', 'Marge', 0, 10);

CREATE TABLE IF NOT EXISTS travaux_lignes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  travail_id INT NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  origine ENUM('quantite','produit','libre') NOT NULL,
  quantite_id INT NULL,
  produit_id INT NULL,
  description VARCHAR(255) NOT NULL,
  quantite DECIMAL(10,2) NOT NULL DEFAULT 0,
  unite VARCHAR(30) NOT NULL,
  prix_calcule DECIMAL(10,4) NULL,
  prix_unitaire DECIMAL(10,4) NOT NULL DEFAULT 0,
  prix_modifie TINYINT(1) NOT NULL DEFAULT 0,
  prix_manquant TINYINT(1) NOT NULL DEFAULT 0,
  remise DECIMAL(5,2) NOT NULL DEFAULT 0,
  total_calcule DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_ht DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_force TINYINT(1) NOT NULL DEFAULT 0,
  tva_code VARCHAR(20) NOT NULL,
  tva_modifiee TINYINT(1) NOT NULL DEFAULT 0,
  detail_calcul TEXT NULL,
  KEY idx_tl_travail (travail_id, ordre),
  CONSTRAINT fk_tl_travail FOREIGN KEY (travail_id) REFERENCES travaux(id),
  CONSTRAINT fk_tl_tva FOREIGN KEY (tva_code) REFERENCES tva_codes(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
