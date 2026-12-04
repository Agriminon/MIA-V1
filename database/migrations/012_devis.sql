-- Fiche 12 : devis (dicté par un chauffeur ou créé au bureau)

CREATE TABLE IF NOT EXISTS devis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NULL,
  numero VARCHAR(20) NULL COMMENT 'D-AAAA-NNN, donné au passage en brouillon',
  client_id INT NULL,
  auteur_id INT NULL COMMENT 'personnel.id du chauffeur ou de la personne du bureau',
  source ENUM('mobile','bureau') NOT NULL DEFAULT 'bureau',
  texte_chauffeur TEXT NULL,
  prix_global DECIMAL(10,2) NULL,
  remarque TEXT NULL,
  statut ENUM('recu','brouillon','envoye','accepte','refuse') NOT NULL DEFAULT 'brouillon',
  date DATE NOT NULL,
  valable_jusqu_au DATE NULL,
  envoye_le DATETIME NULL COMMENT 'reçu du téléphone, puis envoyé au client',
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  motif_archive VARCHAR(200) NULL,
  version INT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_devis_uuid (uuid),
  UNIQUE KEY uq_devis_numero (numero),
  KEY idx_devis_statut (statut, date),
  CONSTRAINT fk_devis_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_devis_auteur FOREIGN KEY (auteur_id) REFERENCES personnel(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS devis_lignes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  devis_id INT NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  description VARCHAR(500) NOT NULL,
  quantite DECIMAL(10,2) NOT NULL DEFAULT 1,
  unite VARCHAR(20) NULL,
  prix_unitaire DECIMAL(10,2) NOT NULL DEFAULT 0,
  tva_code VARCHAR(20) NOT NULL DEFAULT '21',
  total_ht DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_devis_lignes_devis FOREIGN KEY (devis_id) REFERENCES devis(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO parametres (cle, valeur) VALUES ('devis_validite_jours', '30');
