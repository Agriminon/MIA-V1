<?php
// Fiche 17 : Documents. Onglet Fichiers : tous les fichiers joints (et ceux ajoutés ici). Onglet Factures : partie B.
require_once MIA_RACINE . '/app/lib/fiche_commune.php';
exiger_manager();
exiger('documents', 'consulter');
// fiche => [module, page, table, libellé]
const FICHES_DOCUMENTS = [
    'client' => ['clients', 'client', 'clients', 'Client'], 'parcelle' => ['parcelles', 'parcelle', 'parcelles', 'Parcelle'],
    'tracteur' => ['tracteurs', 'tracteur', 'tracteurs', 'Tracteur'], 'outil' => ['outils', 'outil', 'outils', 'Outil'],
    'produit' => ['produits', 'produit', 'produits', 'Produit'], 'personne' => ['personnel', 'personne', 'personnel', 'Personne'],
    'travail' => ['travaux_a_valider', 'travail', null, 'Travail'], 'document' => ['documents', null, null, 'Document'],
];
if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'envoyer_fichier') {
        exiger('documents', 'ajouter');
        $r = enregistrer_fichier_envoye('document', 0, $_FILES['fichier'] ?? null);
        flash($r === true ? 'Document ajouté.' : $r, $r === true ? 'ok' : 'erreur');
    } elseif ($action === 'archiver_fichier') {
        exiger('documents', 'supprimer');
        $fid = post_entier('fichier_id');
        if (valeur("SELECT COUNT(*) FROM fichiers WHERE id = ? AND fiche = 'document'", [$fid])) {
            requete('UPDATE fichiers SET archive_le = NOW() WHERE id = ?', [$fid]);
            noter_historique('document', 0, 'archivage', 'fichier', null, (string)$fid);
            flash('Document archivé.');
        }
    }
    rediriger('documents');
}
$onglet = ($_GET['onglet'] ?? '') === 'factures' ? 'factures' : 'fichiers';
$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
$fiches = array_keys(array_filter(FICHES_DOCUMENTS, fn($x) => peut($x[0])));
$fichiers = [];
if ($onglet === 'fichiers' && $fiches) {
    $params = $fiches;
    $where = 'f.archive_le IS NULL AND f.fiche IN (' . implode(',', array_fill(0, count($fiches), '?')) . ')';
    if ($q !== '') { $where .= ' AND f.nom_origine LIKE ?'; $params[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; }
    $fichiers = lignes("SELECT f.*, CONCAT(p.prenom, ' ', p.nom) AS auteur FROM fichiers f LEFT JOIN utilisateurs u ON u.id = f.auteur_id LEFT JOIN personnel p ON p.id = u.personne_id
                        WHERE $where ORDER BY f.cree_le DESC LIMIT 300", $params);
    foreach ($fichiers as &$f) {
        [, $page, $table, $lib] = FICHES_DOCUMENTS[$f['fiche']];
        $nom = $table ? valeur($table === 'personnel' ? "SELECT CONCAT(prenom, ' ', nom) FROM personnel WHERE id = ?" : "SELECT nom FROM $table WHERE id = ?", [$f['fiche_id']]) : null;
        $f['lie_a'] = $page ? $lib . ' ' . ($nom ?? ('n° ' . $f['fiche_id'])) : 'Ajouté dans Documents';
        $f['lien'] = $page ? url($page, ['id' => $f['fiche_id']]) : null;
    }
    unset($f);
}
page('manager/documents', ['titre' => 'Documents', 'menu_actif' => 'documents', 'onglet' => $onglet, 'q' => $q, 'fichiers' => $fichiers]);
