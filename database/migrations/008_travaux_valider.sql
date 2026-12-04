-- Fiche 8 : travaux à valider (bureau)

ALTER TABLE travaux
  ADD COLUMN statut_facturation ENUM('a_facturer','non_facturable','sur_pro_forma','facture') NULL AFTER valide_le,
  ADD COLUMN motif_archive VARCHAR(200) NULL AFTER archive_le,
  ADD COLUMN version INT NOT NULL DEFAULT 1,
  ADD COLUMN ouvert_par INT NULL COMMENT 'utilisateur qui a ouvert le travail en dernier',
  ADD COLUMN ouvert_le DATETIME NULL,
  ADD KEY idx_travaux_envoye (statut, envoye_le);
