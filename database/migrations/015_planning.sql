-- Fiche 15 : planning manuel (le bureau planifie, le chauffeur voit son planning et appuie sur Commencer).

CREATE TABLE IF NOT EXISTS planning (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  outil_id INT NOT NULL,
  ouvrier_id INT NOT NULL,
  tracteur_id INT NULL,
  date DATE NOT NULL,
  debut_prevu TIME NOT NULL,
  fin_prevue TIME NOT NULL,
  duree_prevue_min INT NOT NULL DEFAULT 0,
  consignes TEXT NULL,
  statut ENUM('prevu','fait','annule') NOT NULL DEFAULT 'prevu',
  devis_id INT NULL,
  version INT NOT NULL DEFAULT 1,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  motif_archive VARCHAR(200) NULL,
  KEY idx_planning_date (date, ouvrier_id),
  KEY idx_planning_tracteur (tracteur_id, date),
  CONSTRAINT fk_pl_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_pl_outil FOREIGN KEY (outil_id) REFERENCES outils(id),
  CONSTRAINT fk_pl_ouvrier FOREIGN KEY (ouvrier_id) REFERENCES personnel(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planning_parcelles (
  planning_id INT NOT NULL,
  parcelle_id INT NOT NULL,
  PRIMARY KEY (planning_id, parcelle_id),
  CONSTRAINT fk_pp_planning FOREIGN KEY (planning_id) REFERENCES planning(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planning_options (
  planning_id INT NOT NULL,
  liste_id INT NOT NULL,
  valeur_id INT NOT NULL,
  PRIMARY KEY (planning_id, liste_id),
  CONSTRAINT fk_po_planning FOREIGN KEY (planning_id) REFERENCES planning(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE travaux ADD KEY idx_travaux_planning (planning_id);

INSERT IGNORE INTO parametres (cle, valeur) VALUES ('planning_debut', '08:00'), ('planning_fin', '18:00');
