<?php
// Fiche 16 : produits sous le seuil de réappro, avec la quantité conseillée. Export CSV pour la commande.
require_once MIA_RACINE . '/app/lib/stocks.php';
exiger_manager();
exiger('produits', 'consulter');
$tous = ($_GET['tous'] ?? '') === '1';   // aussi ceux sous le seuil d'avertissement
$liste = produits_sous_seuil(!$tous);
if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reappro-' . date('Y-m-d') . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");   // pour qu'Excel lise les accents
    fputcsv($f, ['Catégorie', 'Produit', 'Code', 'Stock', 'Seuil de réappro', 'Quantité conseillée', 'Unité', 'Emplacement'], ';');
    foreach ($liste as $p) {
        fputcsv($f, [$p['categorie_nom'], $p['nom'], $p['code'], nombre_fr((float)$p['stock_actuel'], 2), $p['seuil_reappro'] !== null ? nombre_fr((float)$p['seuil_reappro'], 2) : '',
            nombre_fr($p['conseil'], 2), $p['unite_stock'], $p['emplacement']], ';');
    }
    exit;
}
page('manager/stock_reappro', ['titre' => 'Réappro', 'menu_actif' => 'stocks', 'liste' => $liste, 'tous' => $tous]);
