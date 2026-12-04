<?php
// Parcelles d'un client (JSON) : pour le formulaire d'assolement et le mobile (fiche 7).
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_connexion();
if (!peut('parcelles', 'consulter') && moi()['role'] !== 'chauffeur') json([], 403);
$date = (string)($_GET['date'] ?? '');
$res = [];
foreach (parcelles_du_client((int)($_GET['client_id'] ?? 0), date_valide($date) ? $date : null) as $p) {
    $res[] = [
        'id' => (int)$p['id'], 'nom' => $p['nom'], 'surface_ha' => (float)$p['surface_ha'], 'nouveau' => (bool)$p['nouveau'],
        'culture_id' => $p['culture_id'] ? (int)$p['culture_id'] : null, 'culture' => $p['culture_nom'], 'couleur' => $p['culture_couleur'],
    ];
}
json($res);
