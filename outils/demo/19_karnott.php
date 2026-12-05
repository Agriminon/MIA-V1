<?php
// Données de démo FICTIVES (fiche 19) : un boîtier sur le premier tracteur et deux activités hier.
if (table_existe('boitiers') && !valeur('SELECT COUNT(*) FROM boitiers_activites')) {
    $tr = ligne('SELECT id FROM tracteurs WHERE archive_le IS NULL ORDER BY id LIMIT 1');
    if ($tr) {
        requete("UPDATE tracteurs SET boitier_id = 'KRN-DEMO-001' WHERE id = ?", [$tr['id']]);
        $bid = inserer('boitiers', ['identifiant' => 'KRN-DEMO-001', 'materiel_type' => 'tracteur', 'materiel_id' => (int)$tr['id']]);
        $hier = date('Y-m-d', strtotime('-1 day'));
        inserer('boitiers_activites', ['boitier_id' => $bid, 'debut' => "$hier 07:32:00", 'fin' => "$hier 09:50:00", 'surface_ha' => 4.2, 'distance_km' => 12.5, 'position_lat' => 50.68, 'position_lng' => 4.61]);
        inserer('boitiers_activites', ['boitier_id' => $bid, 'debut' => "$hier 10:05:00", 'fin' => "$hier 11:48:00", 'surface_ha' => 3.1, 'distance_km' => 8.0, 'position_lat' => 50.69, 'position_lng' => 4.62]);
    }
}
