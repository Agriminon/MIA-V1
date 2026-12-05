<?php
// Fiche 16 : listes des entrées et des sorties de stock.
require_once MIA_RACINE . '/app/lib/stocks.php';
exiger_manager();
exiger('produits', 'consulter');
$type = ($_GET['p'] ?? '') === 'stock-sorties' ? 'sortie' : 'entree';
$page = $type === 'sortie' ? 'stock-sorties' : 'stock-entrees';
$f = ['q' => trim((string)($_GET['q'] ?? '')), 'produit_id' => (int)($_GET['produit'] ?? 0) ?: null, 'archives' => ($_GET['filtre'] ?? '') === 'archives',
    'du' => date_valide($_GET['du'] ?? null) ? $_GET['du'] : null, 'au' => date_valide($_GET['au'] ?? null) ? $_GET['au'] : null];
$donnees = ['type' => $type, 'page' => $page, 'f' => $f, 'mouvements' => chercher_mouvements($type, $f)];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv(($type === 'sortie' ? 'sorties de stock' : 'entrées de stock'), colonnes_export('mouvements'), $donnees['mouvements']); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/stock_mouvements_tableau', $donnees); exit; }
page('manager/stock_mouvements', $donnees + ['titre' => $type === 'sortie' ? 'Sorties de stock' : 'Entrées de stock', 'menu_actif' => 'stocks']);
