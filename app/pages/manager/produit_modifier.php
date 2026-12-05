<?php
// Fiche 5 : formulaire Nouveau produit / Modifier.
require_once MIA_RACINE . '/app/lib/produits.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$p = $id ? produit($id) : null;
if ($id && !$p) introuvable('Produit introuvable.');
exiger('produits', $p ? 'modifier' : 'ajouter');

$valeurs = $p ?? ['categorie_id' => (int)($_GET['categorie'] ?? 0) ?: null, 'visible_mobile' => 1, 'facture' => 1, 'tva' => '6.0', 'suivre_stock' => 1];
$erreurs = [];
if (est_post()) {
    verifier_csrf();
    $d = produit_depuis_post();
    $erreurs = valider_produit($d, $id ?: null);
    if (!$erreurs) {
        $id = enregistrer_produit($d, $id ?: null);
        flash('Produit enregistré.');
        rediriger('produit', ['id' => $id]);
    }
    $valeurs = $d + $valeurs;
}
foreach (['prix_vente', 'conversion', 'seuil_avertissement', 'seuil_reappro', 'quantite_commande'] as $k) {
    if (isset($valeurs[$k]) && is_numeric($valeurs[$k])) $valeurs[$k] = $k === 'prix_vente' ? nombre_fr((float)$valeurs[$k], 2) : nombre_court((float)$valeurs[$k], 4);
}
if (isset($valeurs['tva']) && $valeurs['tva'] !== null && $valeurs['tva'] !== '') $valeurs['tva'] = number_format((float)$valeurs['tva'], 1, '.', '');
page('manager/produit_modifier', [
    'titre' => $p ? 'Modifier ' . $p['nom'] : 'Nouveau produit', 'menu_actif' => 'stocks',
    'p' => $p, 'valeurs' => $valeurs, 'erreurs' => $erreurs,
    'categories' => array_column(categories_produits(), 'nom', 'id'),
    'unitesDosage' => unites_produits('unite_dosage'), 'unitesStock' => unites_produits('unite_stock'),
]);
