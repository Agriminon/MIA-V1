<?php
// Données de démo FICTIVES (fiche 17) : les travaux de démo qui ont des lignes de prix passent « validés, à facturer ».
// Ainsi « Travaux à facturer » n'est pas vide. Les prix des suppléments mazout restent vides : à régler dans Paramètres.
require_once MIA_RACINE . '/app/lib/proforma.php';
if (!valeur('SELECT COUNT(*) FROM factures')) {
    requete("UPDATE travaux t SET t.statut = 'valide', t.valide_le = NOW(), t.statut_facturation = 'a_facturer'
             WHERE t.statut = 'a_valider' AND t.archive_le IS NULL AND EXISTS (SELECT 1 FROM travaux_lignes l WHERE l.travail_id = t.id)");
}
