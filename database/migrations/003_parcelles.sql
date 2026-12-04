-- Fiche 2 : Parcelles et assolements

CREATE TABLE IF NOT EXISTS types_cultures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL,
  couleur CHAR(7) NOT NULL DEFAULT '#6FCF73',
  surnoms TEXT NULL,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_types_cultures_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO types_cultures (nom, couleur, surnoms) VALUES
  ('Froment d''hiver', '#E8C547', 'froment\nblé\nblé d''hiver'),
  ('Escourgeon', '#D9A441', 'orge d''hiver\norge'),
  ('Maïs ensilage', '#6FCF73', 'maïs\nensilage'),
  ('Maïs grain', '#3FA34D', 'maïs grain'),
  ('Betteraves', '#B5476B', 'betterave\nbetteraves sucrières'),
  ('Pommes de terre', '#8C6D46', 'patates\npdt'),
  ('Colza', '#F2E03C', ''),
  ('Prairie', '#2E7D32', 'pâture\nprairie temporaire'),
  ('Interculture', '#9E9E9E', 'CIPAN\nengrais vert\nmoutarde');

CREATE TABLE IF NOT EXISTS parcelles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  surface_ha DECIMAL(9,4) NOT NULL,
  numero VARCHAR(30) NULL,
  commentaire TEXT NULL,
  contour MEDIUMTEXT NULL COMMENT 'GeoJSON',
  nouveau TINYINT(1) NOT NULL DEFAULT 0,
  verifie_par INT NULL,
  verifie_le DATETIME NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  fusionne_dans_id INT NULL,
  id_lea VARCHAR(30) NULL,
  KEY idx_parcelles_client (client_id, archive_le),
  KEY idx_parcelles_nom (nom),
  CONSTRAINT fk_parcelles_client FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assolements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  type_culture_id INT NOT NULL,
  debut DATE NOT NULL,
  fin DATE NOT NULL,
  commentaire TEXT NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  id_lea VARCHAR(30) NULL,
  KEY idx_assolements_client (client_id),
  KEY idx_assolements_periode (debut, fin),
  CONSTRAINT fk_assolements_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_assolements_culture FOREIGN KEY (type_culture_id) REFERENCES types_cultures(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assolements_parcelles (
  assolement_id INT NOT NULL,
  parcelle_id INT NOT NULL,
  PRIMARY KEY (assolement_id, parcelle_id),
  KEY idx_ap_parcelle (parcelle_id),
  CONSTRAINT fk_ap_assolement FOREIGN KEY (assolement_id) REFERENCES assolements(id),
  CONSTRAINT fk_ap_parcelle FOREIGN KEY (parcelle_id) REFERENCES parcelles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
