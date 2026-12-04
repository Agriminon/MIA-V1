-- Fiche 7 : travaux encodés par les chauffeurs (communs avec la fiche 8)

CREATE TABLE IF NOT EXISTS travaux (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NULL,
  statut ENUM('planifie','a_valider','valide') NOT NULL DEFAULT 'a_valider',
  ouvrier_id INT NULL,
  client_id INT NULL,
  client_facture_id INT NULL,
  tracteur_id INT NULL,
  outil_id INT NULL,
  date_debut DATETIME NULL,
  date_fin DATETIME NULL,
  pause_min INT NOT NULL DEFAULT 0,
  panne_min INT NOT NULL DEFAULT 0,
  attente_min INT NOT NULL DEFAULT 0,
  deplacement_min INT NOT NULL DEFAULT 0,
  entretien_min INT NOT NULL DEFAULT 0,
  duree_min INT NULL,
  compteur_debut DECIMAL(10,1) NULL,
  compteur_fin DECIMAL(10,1) NULL,
  remarque TEXT NULL,
  source ENUM('mobile','bureau') NOT NULL DEFAULT 'mobile',
  planning_id INT NULL,
  envoye_le DATETIME NULL,
  valide_par INT NULL,
  valide_le DATETIME NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  id_lea VARCHAR(30) NULL,
  UNIQUE KEY uq_travaux_uuid (uuid),
  KEY idx_travaux_statut (statut, date_debut),
  KEY idx_travaux_client (client_id, date_debut),
  KEY idx_travaux_ouvrier (ouvrier_id, date_debut),
  KEY idx_travaux_tracteur (tracteur_id, date_debut),
  CONSTRAINT fk_travaux_ouvrier FOREIGN KEY (ouvrier_id) REFERENCES personnel(id),
  CONSTRAINT fk_travaux_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_travaux_client_facture FOREIGN KEY (client_facture_id) REFERENCES clients(id),
  CONSTRAINT fk_travaux_tracteur FOREIGN KEY (tracteur_id) REFERENCES tracteurs(id),
  CONSTRAINT fk_travaux_outil FOREIGN KEY (outil_id) REFERENCES outils(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS travaux_quantites (
  travail_id INT NOT NULL,
  quantite_id INT NULL,
  position TINYINT NOT NULL,
  unite VARCHAR(30) NOT NULL,
  type VARCHAR(10) NOT NULL DEFAULT 'autre',
  valeur DECIMAL(10,2) NULL,
  PRIMARY KEY (travail_id, position),
  KEY idx_tq_quantite (quantite_id),
  CONSTRAINT fk_tq_travail FOREIGN KEY (travail_id) REFERENCES travaux(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS travaux_options (
  travail_id INT NOT NULL,
  liste_id INT NOT NULL,
  valeur_id INT NULL,
  libelle VARCHAR(60) NOT NULL,
  liste_libelle VARCHAR(60) NULL,
  PRIMARY KEY (travail_id, liste_id),
  CONSTRAINT fk_to_travail FOREIGN KEY (travail_id) REFERENCES travaux(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS travaux_parcelles (
  travail_id INT NOT NULL,
  parcelle_id INT NOT NULL,
  surface_ha DECIMAL(9,4) NOT NULL,
  culture VARCHAR(80) NULL,
  PRIMARY KEY (travail_id, parcelle_id),
  KEY idx_tp_parcelle (parcelle_id),
  CONSTRAINT fk_tp_travail FOREIGN KEY (travail_id) REFERENCES travaux(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS travaux_produits (
  travail_id INT NOT NULL,
  produit_id INT NOT NULL,
  dose DECIMAL(10,4) NULL,
  unite_dosage VARCHAR(20) NULL,
  total DECIMAL(10,2) NULL,
  PRIMARY KEY (travail_id, produit_id),
  KEY idx_tpr_produit (produit_id),
  CONSTRAINT fk_tpr_travail FOREIGN KEY (travail_id) REFERENCES travaux(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS travaux_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  travail_id INT NOT NULL,
  uuid CHAR(36) NULL,
  chemin VARCHAR(255) NOT NULL,
  prise_le DATETIME NULL,
  UNIQUE KEY uq_photos_uuid (uuid),
  KEY idx_photos_travail (travail_id),
  CONSTRAINT fk_photos_travail FOREIGN KEY (travail_id) REFERENCES travaux(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE clients ADD COLUMN uuid CHAR(36) NULL, ADD UNIQUE KEY uq_clients_uuid (uuid);
ALTER TABLE parcelles ADD COLUMN uuid CHAR(36) NULL, ADD UNIQUE KEY uq_parcelles_uuid (uuid);
