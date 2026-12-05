<?php
// Données de démo FICTIVES (fiche 16) : seuils, deux fournisseurs, quelques entrées et une sortie.
require_once MIA_RACINE . '/app/lib/stocks.php';
if (!valeur('SELECT COUNT(*) FROM stock_mouvements WHERE type <> \'travail\'')) {
    $produits = lignes('SELECT id, unite_stock FROM produits WHERE archive_le IS NULL AND suivre_stock = 1 ORDER BY id LIMIT 6');
    $fournisseurs = [fournisseur_id('Négoce fictif SA'), fournisseur_id('Coopérative Exemple')];
    foreach ($produits as $i => $p) {
        $entree = [200, 40, 15, 500, 30, 12][$i] ?? 50;
        requete('UPDATE produits SET seuil_avertissement = ?, seuil_reappro = ?, quantite_commande = ?, emplacement = ? WHERE id = ?',
            [round($entree * 0.4, 1), round($entree * 0.2, 1), $entree, $i % 2 ? 'Hangar 2' : 'Local phyto', $p['id']]);
        $id = inserer('stock_mouvements', ['produit_id' => (int)$p['id'], 'type' => 'entree', 'date' => date('Y-m-d', strtotime('-20 days')), 'quantite' => $entree,
            'prix_achat' => 4.5 + $i, 'fournisseur_id' => $fournisseurs[$i % 2], 'lot' => 'LOT-DEMO-' . (100 + $i), 'cree_le' => date('Y-m-d H:i:s')]);
        if ($i === 2) inserer('stock_mouvements', ['produit_id' => (int)$p['id'], 'type' => 'sortie', 'date' => date('Y-m-d', strtotime('-5 days')), 'quantite' => -12,
            'motif' => 'Vente directe', 'destinataire' => 'Client fictif', 'cree_le' => date('Y-m-d H:i:s')]);
    }
    stock_initialiser();
    foreach ($produits as $p) recalculer_stock((int)$p['id']);
}
