<?php
// Fiche 16 : inventaire. On choisit une catégorie, on tape le stock compté, Mia crée les corrections.
require_once MIA_RACINE . '/app/lib/stocks.php';
exiger_manager();
exiger('produits', 'consulter');
$categorie = (int)($_GET['categorie'] ?? 0) ?: null;
if (est_post()) {
    verifier_csrf();
    exiger('produits', 'modifier');
    $date = date_valide($_POST['date'] ?? null) ? $_POST['date'] : date('Y-m-d');
    $n = enregistrer_inventaire((array)($_POST['compte'] ?? []), $date, post_texte('commentaire', 500));
    flash($n ? $n . ' correction(s) d\'inventaire créée(s).' : 'Aucun écart : rien à corriger.');
    rediriger('stock-inventaire', array_filter(['categorie' => (int)($_POST['categorie'] ?? 0) ?: null]));
}
$produits = $categorie ? lignes('SELECT * FROM produits WHERE categorie_id = ? AND archive_le IS NULL AND suivre_stock = 1 ORDER BY nom', [$categorie]) : [];
foreach ($produits as $p) recalculer_stock((int)$p['id']);
if ($produits) $produits = lignes('SELECT * FROM produits WHERE categorie_id = ? AND archive_le IS NULL AND suivre_stock = 1 ORDER BY nom', [$categorie]);
page('manager/stock_inventaire', ['titre' => 'Inventaire', 'menu_actif' => 'stocks', 'categorie' => $categorie, 'categories' => categories_produits(), 'produits' => $produits,
    'derniers' => lignes("SELECT m.date, COUNT(*) n, MAX(m.cree_le) le FROM stock_mouvements m WHERE m.type = 'inventaire' AND m.archive_le IS NULL GROUP BY m.date ORDER BY m.date DESC LIMIT 5")]);
