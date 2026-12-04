<?php
// Données de démo FICTIVES : parcelles et assolements (fiche 2).
require_once MIA_RACINE . '/app/lib/parcelles.php';
$annee = (int)date('Y');
$culture = fn(string $nom) => (int)valeur('SELECT id FROM types_cultures WHERE nom = ?', [$nom]);
$parcellesDemo = [
    'Ferme du Tilleul' => [['Le Moulin', 4.30, 'PAC-001'], ['Derrière la ferme', 2.15, 'PAC-002'], ['Grand Champ', 8.20, 'PAC-003'], ['La Sablière', 3.05, null]],
    'GAEC Lambert' => [['Les Trieux', 6.40, null], ['Bois de Mons', 5.10, null]],
    'Ferme Dubois' => [['Station', 12.00, 'PAC-101'], ['Pré du Ruisseau', 1.80, null]],
];
foreach ($parcellesDemo as $clientNom => $liste) {
    $cid = (int)valeur('SELECT id FROM clients WHERE nom = ?', [$clientNom]);
    if (!$cid) continue;
    $ids = [];
    foreach ($liste as [$nom, $ha, $num]) {
        $ids[] = creer_parcelle(['client_id' => $cid, 'nom' => $nom, 'surface_ha' => $ha, 'numero' => $num]);
    }
    $moitie = (int)ceil(count($ids) / 2);
    enregistrer_assolement(['client_id' => $cid, 'type_culture_id' => $culture('Maïs ensilage'), 'debut' => ($annee) . '-04-01', 'fin' => ($annee + 1) . '-03-31', 'commentaire' => null, 'parcelle_ids' => array_slice($ids, 0, $moitie)]);
    enregistrer_assolement(['client_id' => $cid, 'type_culture_id' => $culture("Froment d'hiver"), 'debut' => ($annee) . '-10-15', 'fin' => ($annee + 1) . '-08-15', 'commentaire' => null, 'parcelle_ids' => array_slice($ids, $moitie)]);
}
