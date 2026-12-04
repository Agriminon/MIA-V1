-- Fiche 10 : relevés d'heures (prestations)

CREATE TABLE IF NOT EXISTS releves_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_releves_types_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO releves_types (nom, ordre) VALUES
  ('Travail', 1), ('Congés', 2), ('Maladie', 3), ('Repos', 4), ('Formation', 5), ('Réunion', 6),
  ('Chômage temporaire', 7), ('Chômage intempéries', 8), ('Jours fériés légaux', 9), ('RTT', 10), ('Congés divers', 11), ('Récup', 12);

CREATE TABLE IF NOT EXISTS releves (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NULL,
  ouvrier_id INT NOT NULL,
  type_id INT NOT NULL,
  date DATE NOT NULL,
  debut DATETIME NULL,
  fin DATETIME NULL,
  duree_min INT NULL,
  pause_min INT NOT NULL DEFAULT 0,
  panne_min INT NOT NULL DEFAULT 0,
  entretien_min INT NOT NULL DEFAULT 0,
  attente_min INT NOT NULL DEFAULT 0,
  deplacement_min INT NOT NULL DEFAULT 0,
  km DECIMAL(8,1) NULL,
  commentaire TEXT NULL,
  statut ENUM('a_valider','valide') NOT NULL DEFAULT 'a_valider',
  source ENUM('mobile','bureau') NOT NULL DEFAULT 'mobile',
  envoye_le DATETIME NULL,
  valide_par INT NULL,
  valide_le DATETIME NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  motif_archive VARCHAR(200) NULL,
  version INT NOT NULL DEFAULT 1,
  id_lea VARCHAR(30) NULL,
  UNIQUE KEY uq_releves_uuid (uuid),
  KEY idx_releves_statut (statut, date),
  KEY idx_releves_ouvrier (ouvrier_id, date),
  CONSTRAINT fk_releves_ouvrier FOREIGN KEY (ouvrier_id) REFERENCES personnel(id),
  CONSTRAINT fk_releves_type FOREIGN KEY (type_id) REFERENCES releves_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
