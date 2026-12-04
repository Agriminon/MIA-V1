<?php
// Fiche 16 : une entrée ou une sortie de stock (nouvelle, corriger, archiver). Une ligne « travail » ou « inventaire » se consulte seulement.
require_once MIA_RACINE . '/app/lib/stocks.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$m = $id ? mouvement($id) : null;
if ($id && !$m) introuvable('Mouvement introuvable.');
$type = $m ? $m['type'] : (($_GET['type'] ?? '') === 'sortie' ? 'sortie' : 'entree');
exiger('produits', $m ? 'consulter' : 'ajouter');
$modifiable = in_array($type, ['entree', 'sortie'], true) && (!$m || (!$m['archive_le'] && peut('produits', 'modifier')));
$liste = $type === 'sortie' ? 'stock-sorties' : 'stock-entrees';
$erreurs = [];

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($m && in_array($action, ['archiver', 'desarchiver'], true) && in_array($type, ['entree', 'sortie', 'inventaire'], true)) {
        exiger('produits', 'supprimer');
        $motif = $action === 'archiver' ? post_texte('motif', 200) : null;
        if ($action === 'archiver' && !$motif) { flash('Donnez un motif pour archiver.', 'erreur'); rediriger('stock-mouvement', ['id' => $id]); }
        archiver_mouvement($id, $motif);
        flash($action === 'archiver' ? 'Mouvement archivé : le stock est recalculé.' : 'Mouvement désarchivé.');
        rediriger('stock-mouvement', ['id' => $id]);
    }
    if (!$modifiable) { flash('Ce mouvement ne peut pas être modifié.', 'erreur'); rediriger($m ? 'stock-mouvement' : $liste, $m ? ['id' => $id] : []); }
    if ($m && (int)($_POST['version'] ?? 0) !== (int)$m['version']) { flash('Quelqu\'un a modifié ce mouvement entre-temps. Refaites vos corrections.', 'erreur'); rediriger('stock-mouvement', ['id' => $id]); }
    $d = mouvement_depuis_post($type);
    $erreurs = erreurs_mouvement($d);
    if (!$erreurs) {
        $nouvel = enregistrer_mouvement($type, $d, $m ? $id : null);
        $p = produit((int)$d['produit_id']);
        flash(($m ? 'Corrigé.' : ($type === 'entree' ? 'Entrée enregistrée.' : 'Sortie enregistrée.')) . ' Stock de ' . $p['nom'] . ' : ' . stock_fr($p) . '.');
        if (!$m && !empty($_POST['encore'])) rediriger('stock-mouvement', ['type' => $type, 'date' => $d['date'], 'fournisseur' => $d['fournisseur']]);
        rediriger($m ? 'stock-mouvement' : $liste, $m ? ['id' => $nouvel] : []);
    }
}

$v = $m ? $m + ['fournisseur' => $m['fournisseur_nom'], 'quantite' => nombre_court(abs((float)$m['quantite']))]
        : ['date' => date_valide($_GET['date'] ?? null) ? $_GET['date'] : date('Y-m-d'), 'produit_id' => (int)($_GET['produit'] ?? 0) ?: null, 'fournisseur' => (string)($_GET['fournisseur'] ?? '')];
if ($erreurs) $v = $_POST + $v;
if ($m && $m['prix_achat'] !== null && !$erreurs) $v['prix_achat'] = nombre_fr((float)$m['prix_achat'], 2);
page('manager/stock_mouvement', [
    'titre' => $m ? TYPES_MOUVEMENT[$type] . ' · ' . $m['produit_nom'] : ($type === 'sortie' ? 'Nouvelle sortie' : 'Nouvelle entrée'), 'menu_actif' => 'stocks',
    'm' => $m, 'type' => $type, 'v' => $v, 'erreurs' => $erreurs, 'modifiable' => $modifiable, 'liste' => $liste,
    'produits' => lignes('SELECT p.id, p.nom, p.unite_stock, c.nom AS categorie FROM produits p JOIN produits_categories c ON c.id = p.categorie_id WHERE (p.archive_le IS NULL AND p.suivre_stock = 1) OR p.id = ? ORDER BY c.ordre, p.nom', [(int)($v['produit_id'] ?? 0)]),
    'fournisseurs' => fournisseurs(),
    'historique' => $m ? historique_de('stock', $id) : [],
]);
