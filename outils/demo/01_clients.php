<?php
// Données de démo FICTIVES : clients (fiche 1). Appelé par outils/donnees_demo.php.
require_once MIA_RACINE . '/app/lib/clients.php';
$clientsDemo = [
    ['Ferme du Tilleul', 'Tilleul SRL', 'Rue des Champs 1', '1300', 'Wavre', 'reelle', 'BE0100000001', "le Tilleul\nJean du Tilleul"],
    ['GAEC Lambert', 'GAEC Lambert', 'Chemin du Moulin 12', '1340', 'Ottignies', 'forfait', null, 'Lambert'],
    ['Ferme Dubois', 'Dubois et Fils SRL', 'Rue de la Station 5', '7000', 'Mons', 'reelle', 'BE0100000002', 'Dubois'],
    ['Dupont SRL', 'Dupont SRL', 'Route de Namur 40', '1480', 'Tubize', 'cocontractant', 'BE0100000003', 'Dupont'],
    ['Intercommunale des Eaux', 'Intercommunale des Eaux SCRL', 'Avenue du Lac 3', '1400', 'Nivelles', 'reelle', 'BE0100000004', 'les Eaux'],
    ['Agri Minon', 'Agri Minon', 'Rue de l\'Exemple 1', '1300', 'Wavre', 'reelle', null, "nous\nAgri Minon\natelier"],
    ['Ferme de la Croix', 'Ferme de la Croix', 'Rue de la Croix 8', '7090', 'Braine-le-Comte', 'forfait', null, 'la Croix'],
];
foreach ($clientsDemo as [$nom, $nf, $rue, $cp, $loc, $tva, $num, $surnoms]) {
    creer_client([
        'nom' => $nom, 'nom_facturation' => $nf, 'rue' => $rue, 'code_postal' => $cp, 'localite' => $loc, 'pays' => 'BE',
        'type_tva' => $tva, 'numero_tva' => $num, 'numero_entreprise' => numero_entreprise_depuis_tva($num),
        'telephone' => '010 00 00 00', 'surnoms' => $surnoms,
    ]);
}
// Un client créé « sur le terrain », à vérifier, et un doublon à fusionner.
creer_client(['nom' => 'Ferme Martin', 'nom_facturation' => 'Ferme Martin', 'localite' => 'Rebecq', 'pays' => 'BE', 'type_tva' => 'reelle'], true);
creer_client(['nom' => 'Ferme Dubbois', 'nom_facturation' => 'Ferme Dubbois', 'localite' => 'Mons', 'pays' => 'BE', 'type_tva' => 'reelle'], true);
