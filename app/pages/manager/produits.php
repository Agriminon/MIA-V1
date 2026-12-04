<?php
// Fiche 5 : liste des produits (menu Stocks).
require_once MIA_RACINE . '/app/lib/produits.php';
exiger_manager();
exiger('produits', 'consulter');
if (table_existe('stock_mouvements')) { require_once MIA_RACINE . '/app/lib/stocks.php'; stock_initialiser(); }   // fiche 16
$q = trim((string)($_GET['q'] ?? ''));
$categorie = (int)($_GET['categorie'] ?? 0) ?: null;
$filtre = ($_GET['filtre'] ?? '') === 'archives' ? 'archives' : 'actifs';
$tri = (string)($_GET['tri'] ?? 'categorie');
$sens = ($_GET['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$donnees = ['q' => $q, 'categorie' => $categorie, 'filtre' => $filtre, 'tri' => $tri, 'sens' => $sens,
    'produits' => chercher_produits($q, $categorie, $filtre, $tri, $sens)];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('produits', colonnes_export('produits'), $donnees['produits']); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/produits_tableau', $donnees); exit; }
page('manager/produits', $donnees + ['titre' => 'Produits', 'menu_actif' => 'stocks', 'categories' => categories_produits()]);
