<?php
// Données de démo FICTIVES (fiche 13) : une phrase dictée sur un travail reçu du téléphone, et une consigne pour Mia.
require_once MIA_RACINE . '/app/lib/ia.php';
$t = ligne("SELECT t.id, t.uuid, u.id AS utilisateur_id FROM travaux t JOIN utilisateurs u ON u.personne_id = t.ouvrier_id
            WHERE t.source = 'mobile' AND t.statut = 'a_valider' AND t.uuid IS NOT NULL ORDER BY t.id LIMIT 1");
if ($t && !valeur('SELECT COUNT(*) FROM dictees WHERE element_uuid = ?', [$t['uuid']])) {
    inserer('dictees', ['element_type' => 'travail', 'element_uuid' => $t['uuid'], 'utilisateur_id' => $t['utilisateur_id'],
        'texte' => 'Fini la parcelle du fond, une demi-heure de pause, le terrain était très humide.', 'langue' => 'fr-BE',
        'source' => 'mots_cles', 'reponse_ia' => json_encode(['arrets' => ['pause' => 30]]), 'dite_le' => date('Y-m-d H:i:s')]);
}
requete("UPDATE parametres SET valeur = ? WHERE cle = 'consignes_mia' AND (valeur IS NULL OR valeur = '')",
    ["« Le Puma », c'est le Case 240.\nUne panne de moins de 15 minutes ne se note pas."]);
