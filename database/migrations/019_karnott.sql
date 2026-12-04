-- Fiche 19 (A) : boîtiers Karnott et leurs activités. En attendant l'accès automatique de Karnott, on importe un fichier.
CREATE TABLE IF NOT EXISTS boitiers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  identifiant VARCHAR(60) NOT NULL,
  materiel_type ENUM('tracteur','outil') NULL,
  materiel_id INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_boitiers_identifiant (identifiant),
  KEY idx_boitiers_materiel (materiel_type, materiel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boitiers_activites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  boitier_id INT NOT NULL,
  debut DATETIME NOT NULL,
  fin DATETIME NOT NULL,
  distance_km DECIMAL(9,2) NULL,
  surface_ha DECIMAL(9,2) NULL,
  position_lat DECIMAL(10,7) NULL,
  position_lng DECIMAL(10,7) NULL,
  recu_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ba (boitier_id, debut),
  KEY idx_ba_periode (boitier_id, debut, fin),
  CONSTRAINT fk_ba_boitier FOREIGN KEY (boitier_id) REFERENCES boitiers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les boîtiers déjà notés sur les tracteurs (fiche 3).
INSERT IGNORE INTO boitiers (identifiant, materiel_type, materiel_id)
  SELECT TRIM(boitier_id), 'tracteur', id FROM tracteurs WHERE boitier_id IS NOT NULL AND TRIM(boitier_id) <> '';
