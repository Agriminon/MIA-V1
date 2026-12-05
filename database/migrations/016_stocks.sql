-- Fiche 16 : stocks de produits (entrées, sorties, utilisations sur les travaux validés, inventaires).

ALTER TABLE produits
  ADD COLUMN suivre_stock TINYINT(1) NOT NULL DEFAULT 1 AFTER commentaire,
  ADD COLUMN seuil_avertissement DECIMAL(12,3) NULL AFTER suivre_stock,
  ADD COLUMN seuil_reappro DECIMAL(12,3) NULL AFTER seuil_avertissement,
  ADD COLUMN quantite_commande DECIMAL(12,3) NULL AFTER seuil_reappro,
  ADD COLUMN emplacement VARCHAR(60) NULL AFTER quantite_commande,
  ADD COLUMN stock_actuel DECIMAL(12,3) NOT NULL DEFAULT 0 AFTER emplacement;

CREATE TABLE IF NOT EXISTS fournisseurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_fournisseurs_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_mouvements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  type ENUM('entree','sortie','travail','inventaire') NOT NULL,
  date DATE NOT NULL,
  quantite DECIMAL(12,3) NOT NULL COMMENT 'positive pour une entrée, négative pour une sortie ou une utilisation',
  prix_achat DECIMAL(10,4) NULL COMMENT '€ HT par unité de stockage',
  fournisseur_id INT NULL,
  destinataire VARCHAR(100) NULL,
  lot VARCHAR(60) NULL,
  motif VARCHAR(60) NULL,
  travail_id INT NULL,
  commentaire TEXT NULL,
  version INT NOT NULL DEFAULT 1,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  motif_archive VARCHAR(200) NULL,
  KEY idx_sm_produit (produit_id, date),
  KEY idx_sm_type (type, date),
  KEY idx_sm_travail (travail_id),
  CONSTRAINT fk_sm_produit FOREIGN KEY (produit_id) REFERENCES produits(id),
  CONSTRAINT fk_sm_fournisseur FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ce que l'agriculteur fournit (produit non facturé) ne se stocke pas chez nous, par défaut.
UPDATE produits SET suivre_stock = 0 WHERE facture = 0;
