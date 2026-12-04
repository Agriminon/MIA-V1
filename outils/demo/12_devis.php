<?php
// Données de démo FICTIVES : le premier chauffeur peut dicter un devis, et il en a envoyé un (fiche 12).
require_once MIA_RACINE . '/app/lib/devis.php';
$ch = ligne("SELECT u.id, u.personne_id FROM utilisateurs u WHERE u.role = 'chauffeur' ORDER BY u.id LIMIT 1");
$client = (int)valeur("SELECT id FROM clients WHERE nom = 'Ferme du Tilleul'");
if ($ch && $client) {
    requete('UPDATE utilisateurs SET peut_devis = 1 WHERE id = ?', [$ch['id']]);
    recevoir_devis(['uuid' => sprintf('%08x-0000-4000-8000-%012x', mt_rand(), mt_rand()), 'client_id' => $client,
        'texte' => "Déchaumage de 12 ha en septembre, deux passages.\nLe client fournit le gasoil.", 'prix_global' => 960],
        ['id' => $ch['id'], 'personne_id' => $ch['personne_id'], 'peut_devis' => 1]);
}
