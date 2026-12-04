<?php
// Fiche 5 : fiche d'un produit et actions.
require_once MIA_RACINE . '/app/lib/produits.php';
exiger_manager();
exiger('produits', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$p = produit($id);
if (!$p) introuvable('Produit introuvable.');
$erreurs = [];

if (est_post()) {
    verifier_csrf();
    if (traiter_actions_communes('produit', $id, 'produits')) rediriger('produit', ['id' => $id, 'onglet' => $_POST['onglet'] ?? 'infos']);
    switch ((string)($_POST['action'] ?? '')) {
        case 'composition':
            exiger('produits', 'modifier');
            $erreurs = enregistrer_composition($id, $_POST);
            if (!$erreurs) { flash('Composition enregistrée.'); rediriger('produit', ['id' => $id, 'onglet' => 'composition']); }
            $_GET['onglet'] = 'composition';
            break;
        case 'prix_client':
            if (!peut('prix', 'modifier') && !peut('produits', 'modifier')) exiger('prix', 'modifier');
            $client = post_entier('client_id');
            $prix = lire_nombre($_POST['prix'] ?? '');
            if (!$client || $prix === null || $prix < 0 || !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$client])) {
                flash('Choisissez un client et un prix (0 ou plus).', 'erreur');
            } else {
                requete('INSERT INTO produits_prix_clients (produit_id, client_id, prix) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE prix = VALUES(prix)', [$id, $client, $prix]);
                noter_historique('produit', $id, 'modification', 'prix_client', null, "client=$client prix=$prix");
                flash('Prix client enregistré.');
            }
            rediriger('produit', ['id' => $id, 'onglet' => 'facturation']);
        case 'retirer_prix_client':
            if (!peut('prix', 'modifier') && !peut('produits', 'modifier')) exiger('prix', 'modifier');
            $avant = ligne('SELECT * FROM produits_prix_clients WHERE id = ? AND produit_id = ?', [post_entier('prix_id'), $id]);
            if ($avant) {
                requete('DELETE FROM produits_prix_clients WHERE id = ?', [$avant['id']]);
                noter_historique('produit', $id, 'suppression', 'prix_client', "client={$avant['client_id']} prix={$avant['prix']}", null);
                flash('Prix client retiré.');
            }
            rediriger('produit', ['id' => $id, 'onglet' => 'facturation']);
        case 'archiver':
            exiger('produits', 'supprimer');
            requete('UPDATE produits SET archive_le = NOW() WHERE id = ?', [$id]);
            noter_historique('produit', $id, 'archivage');
            flash('Produit archivé. Il ne sort plus sur le mobile.');
            rediriger('produit', ['id' => $id]);
        case 'desarchiver':
            exiger('produits', 'supprimer');
            if (valeur('SELECT COUNT(*) FROM produits WHERE categorie_id = ? AND nom = ? AND archive_le IS NULL AND id <> ?', [$p['categorie_id'], $p['nom'], $id])) {
                flash('Un produit actif porte déjà ce nom dans la catégorie. Renommez-le d\'abord.', 'erreur');
            } elseif (valeur('SELECT archive_le FROM produits_categories WHERE id = ?', [$p['categorie_id']])) {
                flash('Sa catégorie est archivée. Désarchivez-la d\'abord.', 'erreur');
            } else {
                requete('UPDATE produits SET archive_le = NULL WHERE id = ?', [$id]);
                noter_historique('produit', $id, 'desarchivage');
                flash('Produit désarchivé.');
            }
            rediriger('produit', ['id' => $id]);
    }
}

$onglets = ['infos' => 'Infos', 'composition' => 'Composition', 'facturation' => 'Facturation', 'stock' => 'Stock', 'travaux' => 'Travaux', 'notes' => 'Notes', 'fichiers' => 'Fichiers', 'historique' => 'Historique'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';
$donnees = ['titre' => $p['nom'], 'menu_actif' => 'stocks', 'p' => $p, 'onglets' => $onglets, 'onglet' => $onglet, 'erreurs' => $erreurs];
if ($onglet === 'composition') {
    $donnees['substances'] = $erreurs ? array_values(array_filter((array)($_POST['substances'] ?? []), fn($s) => trim((string)($s['nom'] ?? '')) !== '')) : substances_produit($id);
    $donnees['npk'] = $erreurs ? (array)($_POST['npk'] ?? []) : array_map(fn($v) => $v === null ? '' : nombre_fr((float)$v), array_intersect_key(npk_produit($id), ELEMENTS_ENGRAIS));
}
if ($onglet === 'facturation') $donnees['prixClients'] = prix_clients_produit($id);
if ($onglet === 'stock' && table_existe('stock_mouvements')) { require_once MIA_RACINE . '/app/lib/stocks.php'; stock_initialiser(); $donnees['mouvements'] = mouvements_produit($id); $donnees['p'] = produit($id); }
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'produit_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'notes') $donnees['notes'] = notes_de('produit', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('produit', $id);
if ($onglet === 'historique') $donnees['historique'] = historique_de('produit', $id, 200);
page('manager/produit', $donnees);
