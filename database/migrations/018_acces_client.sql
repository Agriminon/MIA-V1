-- Fiche 18 : accès des clients (agriculteurs) à leur espace dans Mia.

-- Un compte client n'a pas de fiche Personnel : personne_id devient facultatif, client_id le remplace.
ALTER TABLE utilisateurs
  MODIFY personne_id INT NULL,
  ADD COLUMN client_id INT NULL AFTER personne_id,
  ADD UNIQUE KEY uq_utilisateurs_client (client_id),
  ADD CONSTRAINT fk_utilisateurs_client FOREIGN KEY (client_id) REFERENCES clients(id);

-- Droits du client : client_id vide = droits par défaut ; une ligne pour un client précis remplace le défaut.
CREATE TABLE IF NOT EXISTS acces_client_droits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NULL,
  droit VARCHAR(40) NOT NULL,
  autorise TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_acd (client_id, droit),
  CONSTRAINT fk_acd_client FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO acces_client_droits (client_id, droit, autorise) VALUES
  (NULL, 'infos', 1), (NULL, 'stats', 1), (NULL, 'travaux', 1), (NULL, 'travaux_prevus', 0), (NULL, 'produits', 1),
  (NULL, 'factures', 1), (NULL, 'parcelles', 1), (NULL, 'parcelles_modifier', 0), (NULL, 'fichiers', 0), (NULL, 'commander', 1);

ALTER TABLE outils ADD COLUMN visible_client TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS commandes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  outil_id INT NULL COMMENT 'vide = « Autre », voir texte',
  texte VARCHAR(500) NULL,
  periode_du DATE NOT NULL,
  periode_au DATE NOT NULL,
  remarque TEXT NULL,
  statut ENUM('nouvelle','planifiee','refusee') NOT NULL DEFAULT 'nouvelle',
  planning_id INT NULL,
  message_refus VARCHAR(500) NULL,
  traite_par INT NULL,
  traite_le DATETIME NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_commandes_statut (statut, periode_du),
  KEY idx_commandes_client (client_id),
  CONSTRAINT fk_commandes_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_commandes_outil FOREIGN KEY (outil_id) REFERENCES outils(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commandes_parcelles (
  commande_id INT NOT NULL,
  parcelle_id INT NOT NULL,
  PRIMARY KEY (commande_id, parcelle_id),
  CONSTRAINT fk_cp_commande FOREIGN KEY (commande_id) REFERENCES commandes(id),
  CONSTRAINT fk_cp_parcelle FOREIGN KEY (parcelle_id) REFERENCES parcelles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE planning ADD COLUMN commande_id INT NULL;

-- Changements faits par un client sur ses parcelles : signalés au bureau dans « À surveiller » jusqu'à ce qu'il ouvre la fiche du client.
CREATE TABLE IF NOT EXISTS acces_client_signalements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  fiche VARCHAR(30) NOT NULL,
  fiche_id INT NOT NULL,
  texte VARCHAR(300) NOT NULL,
  le DATETIME NOT NULL,
  vu_le DATETIME NULL,
  KEY idx_acs_vu (vu_le, client_id),
  CONSTRAINT fk_acs_client FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
