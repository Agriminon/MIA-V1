-- Fiche 13 : dictée avec l'IA, Discuter avec Mia, remarques de l'IA

CREATE TABLE IF NOT EXISTS dictees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  element_type ENUM('travail','prestation','entretien','plein','devis') NOT NULL,
  element_uuid CHAR(36) NOT NULL,
  utilisateur_id INT NULL,
  texte TEXT NULL COMMENT 'phrase dite par le chauffeur (vide si son pas encore transcrit)',
  audio_chemin VARCHAR(255) NULL COMMENT 'son enregistré hors réseau, dans fichiers/dictees',
  langue VARCHAR(10) NULL,
  source ENUM('ia','mots_cles','aucune') NOT NULL DEFAULT 'aucune' COMMENT 'qui a compris la phrase',
  reponse_ia MEDIUMTEXT NULL COMMENT 'champs compris (JSON)',
  duree_ms INT NULL,
  dite_le DATETIME NULL COMMENT 'heure sur le téléphone',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dictees_element (element_type, element_uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ia_corrections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dictee_id INT NOT NULL,
  champ VARCHAR(60) NOT NULL,
  valeur_comprise VARCHAR(255) NULL,
  valeur_corrigee VARCHAR(255) NULL,
  corrige_par INT NULL,
  corrige_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ia_corrections_le (corrige_le),
  CONSTRAINT fk_ia_corrections_dictee FOREIGN KEY (dictee_id) REFERENCES dictees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ia_appels (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usage_ia ENUM('dictee','discussion','controle') NOT NULL,
  modele VARCHAR(60) NULL,
  jetons_entree INT NOT NULL DEFAULT 0,
  jetons_sortie INT NOT NULL DEFAULT 0,
  cout_estime DECIMAL(10,5) NOT NULL DEFAULT 0 COMMENT 'en dollars, estimation',
  duree_ms INT NULL,
  erreur VARCHAR(255) NULL,
  utilisateur_id INT NULL,
  le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ia_appels_le (le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ia_remarques (
  id INT AUTO_INCREMENT PRIMARY KEY,
  travail_id INT NOT NULL,
  type VARCHAR(30) NOT NULL,
  texte VARCHAR(500) NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ignoree_par INT NULL,
  ignoree_le DATETIME NULL,
  UNIQUE KEY uq_ia_remarques (travail_id, type),
  CONSTRAINT fk_ia_remarques_travail FOREIGN KEY (travail_id) REFERENCES travaux(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  cote ENUM('mobile','bureau') NOT NULL DEFAULT 'mobile',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_conversations_utilisateur (utilisateur_id, cree_le),
  CONSTRAINT fk_conversations_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  auteur ENUM('utilisateur','mia') NOT NULL,
  message TEXT NOT NULL,
  formulaire TEXT NULL COMMENT 'formulaire préparé par Mia (JSON)',
  le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cm_conversation (conversation_id, id),
  CONSTRAINT fk_cm_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO parametres (cle, valeur) VALUES ('consignes_mia', '');
