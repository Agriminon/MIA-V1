-- Fiche 11 : entretiens, plans d'entretien, citernes et pleins de carburant

CREATE TABLE IF NOT EXISTS entretiens_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_entretiens_types_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO entretiens_types (nom) VALUES
  ('Vidange moteur'), ('Graissage'), ('Filtres'), ('Vidange boîte et pont'), ('Pneus'), ('Contrôle général'), ('Réparation'), ('Autre');

-- Une ligne = « faire ce type d'entretien tous les X heures et/ou Y jours » sur un tracteur ou un outil.
CREATE TABLE IF NOT EXISTS plans_entretien (
  id INT AUTO_INCREMENT PRIMARY KEY,
  materiel_type ENUM('tracteur','outil') NOT NULL,
  materiel_id INT NOT NULL,
  type_id INT NOT NULL,
  tous_les_h INT NULL,
  tous_les_jours INT NULL,
  prevenir_h INT NOT NULL DEFAULT 50,
  prevenir_jours INT NOT NULL DEFAULT 7,
  depart_compteur DECIMAL(10,1) NULL COMMENT 'compteur du dernier entretien fait avant MIA',
  depart_date DATE NOT NULL COMMENT 'date du dernier entretien fait avant MIA',
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  KEY idx_plans_materiel (materiel_type, materiel_id),
  CONSTRAINT fk_plans_type FOREIGN KEY (type_id) REFERENCES entretiens_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans_entretien_produits (
  plan_id INT NOT NULL,
  produit_id INT NOT NULL,
  PRIMARY KEY (plan_id, produit_id),
  CONSTRAINT fk_pep_plan FOREIGN KEY (plan_id) REFERENCES plans_entretien(id) ON DELETE CASCADE,
  CONSTRAINT fk_pep_produit FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS entretiens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NULL,
  materiel_type ENUM('tracteur','outil') NOT NULL,
  materiel_id INT NOT NULL,
  type_id INT NOT NULL,
  plan_id INT NULL,
  ouvrier_id INT NULL,
  date DATE NOT NULL,
  debut DATETIME NULL,
  fin DATETIME NULL,
  duree_min INT NULL,
  compteur DECIMAL(10,1) NULL,
  remarque TEXT NULL,
  pieces TEXT NULL,
  cout DECIMAL(10,2) NULL,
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
  UNIQUE KEY uq_entretiens_uuid (uuid),
  KEY idx_entretiens_materiel (materiel_type, materiel_id, date),
  KEY idx_entretiens_statut (statut, date),
  CONSTRAINT fk_entretiens_type FOREIGN KEY (type_id) REFERENCES entretiens_types(id),
  CONSTRAINT fk_entretiens_ouvrier FOREIGN KEY (ouvrier_id) REFERENCES personnel(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS entretiens_produits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entretien_id INT NOT NULL,
  produit_id INT NOT NULL,
  quantite DECIMAL(10,2) NULL,
  CONSTRAINT fk_ep_entretien FOREIGN KEY (entretien_id) REFERENCES entretiens(id) ON DELETE CASCADE,
  CONSTRAINT fk_ep_produit FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS citernes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  capacite_l INT NULL,
  carburant VARCHAR(40) NOT NULL DEFAULT 'Gasoil',
  archive_le DATETIME NULL,
  UNIQUE KEY uq_citernes_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pleins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NULL,
  tracteur_id INT NOT NULL,
  citerne_id INT NULL,
  ouvrier_id INT NULL,
  date DATE NOT NULL,
  litres DECIMAL(8,1) NOT NULL,
  compteur DECIMAL(10,1) NULL,
  conso_l_h DECIMAL(6,2) NULL COMMENT 'calculée : litres ÷ heures depuis le plein précédent',
  remarque TEXT NULL,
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
  UNIQUE KEY uq_pleins_uuid (uuid),
  KEY idx_pleins_tracteur (tracteur_id, date),
  KEY idx_pleins_statut (statut, date),
  CONSTRAINT fk_pleins_tracteur FOREIGN KEY (tracteur_id) REFERENCES tracteurs(id),
  CONSTRAINT fk_pleins_citerne FOREIGN KEY (citerne_id) REFERENCES citernes(id),
  CONSTRAINT fk_pleins_ouvrier FOREIGN KEY (ouvrier_id) REFERENCES personnel(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
