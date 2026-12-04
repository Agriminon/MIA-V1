<?php
// Données de démo FICTIVES : produits (fiche 5).
require_once MIA_RACINE . '/app/lib/produits.php';
$cat = fn(string $nom) => (int)valeur('SELECT id FROM produits_categories WHERE nom = ?', [$nom]);
$base = ['code' => null, 'conversion' => null, 'visible_mobile' => 1, 'facture' => 1, 'prix_vente' => null, 'tva' => 6.0, 'compte_compta' => null, 'surnoms' => null, 'commentaire' => null];

$phyto = enregistrer_produit(['categorie_id' => $cat('Phytos Agri Minon'), 'nom' => 'Herbicide démo A', 'unite_dosage' => 'L/ha', 'unite_stock' => 'L', 'prix_vente' => 18.5, 'tva' => 21.0, 'surnoms' => 'herbicide'] + $base);
inserer('produits_substances', ['produit_id' => $phyto, 'nom' => 'Substance fictive X', 'dose' => 360, 'unite' => 'g/L']);

$engrais = enregistrer_produit(['categorie_id' => $cat('Engrais'), 'nom' => 'Engrais 27 % démo', 'unite_dosage' => 'kg/ha', 'unite_stock' => 'sacs', 'conversion' => 500, 'prix_vente' => 210, 'surnoms' => "ammo\nl'azote"] + $base);
requete('INSERT INTO produits_npk (produit_id, n, p, k, s) VALUES (?, 27, 0, 0, 4)', [$engrais]);

enregistrer_produit(['categorie_id' => $cat('Plastic'), 'nom' => 'Film d\'enrubannage 75 cm', 'unite_dosage' => 'sans dosage', 'unite_stock' => 'rouleaux', 'prix_vente' => 95, 'surnoms' => 'plastique'] + $base);
enregistrer_produit(['categorie_id' => $cat('Semences maïs'), 'nom' => 'Maïs fourni par le client', 'unite_dosage' => 'doses/ha', 'unite_stock' => 'doses', 'facture' => 0, 'tva' => null] + $base);
enregistrer_produit(['categorie_id' => $cat('Semences maïs'), 'nom' => 'Maïs variété démo', 'unite_dosage' => 'doses/ha', 'unite_stock' => 'doses', 'prix_vente' => 145] + $base);
enregistrer_produit(['categorie_id' => $cat('Additif ensilage'), 'nom' => 'Conservateur démo', 'unite_dosage' => 'L/ha', 'unite_stock' => 'L', 'prix_vente' => 9.8] + $base);
