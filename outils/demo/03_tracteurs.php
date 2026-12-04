<?php
// Données de démo FICTIVES : tracteurs (fiche 3).
require_once MIA_RACINE . '/app/lib/tracteurs.php';
foreach ([
    ['Case 240', 'Case IH', 'Puma 240', 2019, 'tracteur', 4520, 'service', "le Puma\nle Case"],
    ['Fendt 724', 'Fendt', '724 Vario', 2021, 'tracteur', 3110, 'service', "le gros Fendt\nle 724"],
    ['Fendt 516', 'Fendt', '516 Vario', 2016, 'tracteur', 7820, 'atelier', 'le 516'],
    ['JD 6155', 'John Deere', '6155R', 2018, 'tracteur', 5200, 'service', 'le John Deere'],
    ['Manitou', 'Manitou', 'MLT 737', 2020, 'chargeur', 2100, 'service', 'le télescopique'],
    ['Arracheuse', 'Ropa', 'Tiger 6', 2017, 'automotrice', 3900, 'service', 'la Ropa'],
] as [$nom, $marque, $modele, $annee, $genre, $compteur, $etat, $surnoms]) {
    enregistrer_tracteur(['nom' => $nom, 'marque_nom' => $marque, 'modele' => $modele, 'annee' => (string)$annee, 'genre' => $genre, 'compteur_h' => $compteur, 'etat' => $etat, 'heures_dispo_jour' => 10, 'surnoms' => $surnoms]);
}
