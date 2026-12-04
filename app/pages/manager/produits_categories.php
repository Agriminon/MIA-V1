<?php
// Fiche 5 : catégories de produits (nom unique, ordre des boutons sur le mobile, couleur).
require_once MIA_RACINE . '/app/lib/produits.php';
exiger_manager();
exiger('produits', 'consulter');

$erreurs = [];
$valeurs = [];
if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    $cid = post_entier('id');
    if ($action === 'enregistrer') {
        exiger('produits', $cid ? 'modifier' : 'ajouter');
        $d = [
            'nom' => post_texte('nom', 60),
            'ordre' => post_entier('ordre'),
            'couleur' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($_POST['couleur'] ?? '')) ? strtoupper($_POST['couleur']) : null,
        ];
        if (!$d['nom']) $erreurs['nom'] = 'Le nom est obligatoire.';
        elseif (valeur('SELECT COUNT(*) FROM produits_categories WHERE nom = ? AND id <> ?', [$d['nom'], $cid ?? 0])) $erreurs['nom'] = 'Cette catégorie existe déjà.';
        if ($d['ordre'] === null) $erreurs['ordre'] = 'L\'ordre est obligatoire (10, 20, 30…).';
        if (!$erreurs) {
            if ($cid) {
                $avant = ligne('SELECT * FROM produits_categories WHERE id = ?', [$cid]);
                mettre_a_jour('produits_categories', $cid, $d);
                noter_changements('categorie_produit', $cid, $avant ?? [], $d);
            } else {
                $cid = inserer('produits_categories', $d);
                noter_historique('categorie_produit', $cid, 'creation', null, null, $d['nom']);
            }
            flash('Catégorie enregistrée.');
            rediriger('produits-categories');
        }
        $valeurs = $d + ['id' => $cid];
    } elseif ($action === 'archiver' && $cid) {
        exiger('produits', 'supprimer');
        $n = (int)valeur('SELECT COUNT(*) FROM produits WHERE categorie_id = ? AND archive_le IS NULL', [$cid]);
        if ($n) {
            flash("Impossible : cette catégorie a encore $n produit(s) actif(s). Déplacez-les ou archivez-les d'abord.", 'erreur');
        } else {
            requete('UPDATE produits_categories SET archive_le = NOW() WHERE id = ?', [$cid]);
            noter_historique('categorie_produit', $cid, 'archivage');
            flash('Catégorie archivée.');
        }
        rediriger('produits-categories');
    } elseif ($action === 'desarchiver' && $cid) {
        exiger('produits', 'supprimer');
        requete('UPDATE produits_categories SET archive_le = NULL WHERE id = ?', [$cid]);
        noter_historique('categorie_produit', $cid, 'desarchivage');
        rediriger('produits-categories');
    }
}
$modifier = isset($_GET['id']) ? ligne('SELECT * FROM produits_categories WHERE id = ?', [(int)$_GET['id']]) : null;
$prochain = (int)valeur('SELECT COALESCE(MAX(ordre), 0) + 10 FROM produits_categories');
page('manager/produits_categories', [
    'titre' => 'Catégories de produits', 'menu_actif' => 'stocks',
    'categories' => categories_produits(true), 'erreurs' => $erreurs,
    'valeurs' => $valeurs ?: ($modifier ?? ['couleur' => '#A0A0A0', 'ordre' => $prochain]),
]);
