-- Fiche 5 : Produits (catégories, composition, prix par client)

CREATE TABLE IF NOT EXISTS produits_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  couleur CHAR(7) NULL,
  archive_le DATETIME NULL,
  UNIQUE KEY uq_pc_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO produits_categories (nom, ordre, couleur) VALUES
  ('Phytos Agri Minon', 10, '#E30514'), ('Engrais', 20, '#4A90D9'), ('Engrais bio', 30, '#6FCF73'),
  ('Semences céréales', 40, '#E8C547'), ('Semences maïs', 50, '#F2A93B'), ('Semences betteraves et chicorée', 60, '#B5651D'),
  ('Semences engrais verts', 70, '#3E8E41'), ('Semences herbe', 80, '#8BC34A'), ('Semences colza', 90, '#FFEE00'),
  ('Semences autres', 100, '#A0A0A0'), ('Plastic', 110, '#2B2C28'), ('Ballot', 120, '#C9A66B'), ('Additif ensilage', 130, '#9C6ADE');

CREATE TABLE IF NOT EXISTS produits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categorie_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  code VARCHAR(40) NULL,
  unite_dosage VARCHAR(20) NOT NULL,
  unite_stock VARCHAR(20) NOT NULL,
  conversion DECIMAL(10,4) NULL,
  visible_mobile TINYINT(1) NOT NULL DEFAULT 1,
  facture TINYINT(1) NOT NULL DEFAULT 1,
  prix_vente DECIMAL(10,4) NULL,
  tva DECIMAL(4,1) NULL,
  compte_compta VARCHAR(20) NULL,
  surnoms TEXT NULL,
  commentaire TEXT NULL,
  cree_par INT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archive_le DATETIME NULL,
  id_lea VARCHAR(30) NULL,
  KEY idx_produits_cat (categorie_id, nom),
  CONSTRAINT fk_produits_cat FOREIGN KEY (categorie_id) REFERENCES produits_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produits_substances (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  dose DECIMAL(10,4) NULL,
  unite VARCHAR(20) NULL,
  KEY idx_ps_produit (produit_id),
  CONSTRAINT fk_ps_produit FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produits_npk (
  produit_id INT PRIMARY KEY,
  n DECIMAL(5,2) NULL, p DECIMAL(5,2) NULL, k DECIMAL(5,2) NULL, s DECIMAL(5,2) NULL,
  mg DECIMAL(5,2) NULL, ca DECIMAL(5,2) NULL, b DECIMAL(5,2) NULL, zn DECIMAL(5,2) NULL,
  CONSTRAINT fk_pn_produit FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produits_prix_clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  client_id INT NOT NULL,
  prix DECIMAL(10,4) NOT NULL,
  UNIQUE KEY uq_ppc (produit_id, client_id),
  CONSTRAINT fk_ppc_produit FOREIGN KEY (produit_id) REFERENCES produits(id),
  CONSTRAINT fk_ppc_client FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
