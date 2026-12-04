-- Fiche 20 : import de l'historique LÉA (relançable sans doublon grâce à id_lea).
CREATE TABLE IF NOT EXISTS imports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lance_par INT NULL,
  debut DATETIME NOT NULL,
  fin DATETIME NULL,
  statut ENUM('en_cours','termine','erreur') NOT NULL DEFAULT 'en_cours',
  resume TEXT NULL COMMENT 'JSON : par type, nombre dans les fichiers, ajoutés, mis à jour, refusés'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS imports_rejets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  import_id INT NOT NULL,
  table_nom VARCHAR(40) NOT NULL,
  id_lea VARCHAR(30) NULL,
  raison VARCHAR(300) NOT NULL,
  KEY idx_ir_import (import_id),
  CONSTRAINT fk_ir_import FOREIGN KEY (import_id) REFERENCES imports(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS imports_correspondances (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(20) NOT NULL COMMENT 'unite, client, outil…',
  valeur_lea VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'écrit exactement comme dans LÉA',
  valeur_mia VARCHAR(150) NULL,
  fiche_lea_id INT NOT NULL DEFAULT 0 COMMENT 'fiche importée qui ressemble (rapprochement de noms), 0 pour une unité',
  fiche_mia_id INT NULL COMMENT 'fiche Mia dans laquelle on propose de la fusionner',
  statut ENUM('propose','accepte','refuse') NOT NULL DEFAULT 'propose',
  accepte_par INT NULL,
  accepte_le DATETIME NULL,
  UNIQUE KEY uq_ic (type, valeur_lea, fiche_lea_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE personnel ADD COLUMN id_lea VARCHAR(30) NULL;
ALTER TABLE factures ADD COLUMN id_lea VARCHAR(30) NULL, ADD UNIQUE KEY uq_factures_lea (id_lea);
ALTER TABLE clients ADD UNIQUE KEY uq_clients_lea (id_lea);
ALTER TABLE parcelles ADD UNIQUE KEY uq_parcelles_lea (id_lea);
ALTER TABLE assolements ADD UNIQUE KEY uq_assolements_lea (id_lea);
ALTER TABLE personnel ADD UNIQUE KEY uq_personnel_lea (id_lea);
ALTER TABLE tracteurs ADD UNIQUE KEY uq_tracteurs_lea (id_lea);
ALTER TABLE outils ADD UNIQUE KEY uq_outils_lea (id_lea);
ALTER TABLE produits ADD UNIQUE KEY uq_produits_lea (id_lea);
ALTER TABLE travaux ADD UNIQUE KEY uq_travaux_lea (id_lea);

-- Écritures d'unités vues dans LÉA (cahier 10), relues par Agri Minon dans Paramètres > Import LÉA.
INSERT IGNORE INTO imports_correspondances (type, valeur_lea, valeur_mia, statut) VALUES
  ('unite', 'ha', 'ha', 'accepte'), ('unite', 'Ha', 'ha', 'accepte'), ('unite', 'Hectares', 'ha', 'accepte'),
  ('unite', 'heure', 'heures', 'accepte'), ('unite', 'Heures', 'heures', 'accepte'),
  ('unite', 'Ballot', 'ballots', 'accepte'), ('unite', 'ballot', 'ballots', 'accepte'), ('unite', 'Ballot préfané', 'ballots', 'accepte');
