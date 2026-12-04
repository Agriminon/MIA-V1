-- Fiche 17 (partie A) : pro forma. La même table servira aux factures définitives et notes de crédit (partie B).

CREATE TABLE IF NOT EXISTS factures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('pro_forma','facture_n','facture_peppol','note_credit','bordereau') NOT NULL DEFAULT 'pro_forma',
  numero VARCHAR(20) NULL COMMENT 'vide pour une pro forma ; donné par le serveur à la création définitive',
  numero_officiel VARCHAR(30) NULL,
  client_id INT NOT NULL COMMENT 'le client facturé',
  date DATE NOT NULL,
  echeance DATE NULL,
  remarque TEXT NULL COMMENT 'imprimée',
  note_interne TEXT NULL COMMENT 'jamais imprimée',
  statut ENUM('a_envoyer','envoyee','en_attente','payee') NOT NULL DEFAULT 'a_envoyer',
  total_ht DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_tva DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_ttc DECIMAL(12,2) NOT NULL DEFAULT 0,
  facture_origine_id INT NULL,
  envoyee_le DATETIME NULL,
  version INT NOT NULL DEFAULT 1,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  motif_archive VARCHAR(200) NULL,
  KEY idx_factures_type (type, statut),
  KEY idx_factures_client (client_id, date),
  UNIQUE KEY uq_factures_numero (type, numero),
  CONSTRAINT fk_factures_client FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS factures_lignes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  facture_id INT NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  origine ENUM('travail','libre','supplement') NOT NULL DEFAULT 'libre',
  travail_id INT NULL,
  date_travail DATE NULL,
  description VARCHAR(500) NOT NULL,
  quantite DECIMAL(10,2) NOT NULL DEFAULT 1,
  unite VARCHAR(30) NULL,
  prix_unitaire DECIMAL(10,4) NOT NULL DEFAULT 0,
  remise DECIMAL(5,2) NOT NULL DEFAULT 0,
  total_ht DECIMAL(12,2) NOT NULL DEFAULT 0,
  tva_code VARCHAR(20) NOT NULL,
  KEY idx_fl_facture (facture_id, ordre),
  KEY idx_fl_travail (travail_id),
  CONSTRAINT fk_fl_facture FOREIGN KEY (facture_id) REFERENCES factures(id),
  CONSTRAINT fk_fl_tva FOREIGN KEY (tva_code) REFERENCES tva_codes(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS factures_travaux (
  facture_id INT NOT NULL,
  travail_id INT NOT NULL,
  PRIMARY KEY (facture_id, travail_id),
  KEY idx_ft_travail (travail_id),
  CONSTRAINT fk_ft_facture FOREIGN KEY (facture_id) REFERENCES factures(id),
  CONSTRAINT fk_ft_travail FOREIGN KEY (travail_id) REFERENCES travaux(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO parametres (cle, valeur) VALUES
  ('echeance_jours', '30'),
  ('supplements_mazout', '[{"nom":"Supplément mazout ensilage","prix":null},{"nom":"Supplément mazout benne","prix":null},{"nom":"Supplément mazout bull","prix":null}]');
