<?php
// Fiche 20 : page de contrôle de l'import LÉA (gérant seulement).
require_once MIA_RACINE . '/app/lib/import_lea.php';
exiger_manager();
if (!est_gerant()) exiger('__gerant__');

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'lancer') {
            if (!is_dir(IMPORT_LEA_DOSSIER) || !glob(IMPORT_LEA_DOSSIER . '/*.csv')) throw new RuntimeException('Aucun fichier CSV dans le dossier fichiers/import_lea du serveur.');
            $n = importer_lea(IMPORT_LEA_DOSSIER, moi_id());
            flash("Import n° $n terminé. Regardez le tableau de contrôle.");
        } elseif ($action === 'accepter') {
            accepter_correspondance($id, post_texte('unite'));
            flash('Rapprochement accepté.');
        } elseif ($action === 'refuser') {
            refuser_correspondance($id);
            flash('Rapprochement refusé : les deux fiches restent séparées.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    rediriger('import-lea');
}

$dernier = ligne("SELECT i.*, TRIM(CONCAT(COALESCE(p.prenom, ''), ' ', COALESCE(p.nom, ''))) AS par
    FROM imports i LEFT JOIN utilisateurs u ON u.id = i.lance_par LEFT JOIN personnel p ON p.id = u.personne_id ORDER BY i.id DESC LIMIT 1");
$resume = $dernier ? (json_decode((string)$dernier['resume'], true) ?: []) : null;
page('manager/import_lea', ['titre' => 'Import LÉA', 'menu_actif' => 'parametres',
    'dernier' => $dernier, 'resume' => $resume,
    'controle' => controle_import($resume),
    'annees' => totaux_factures_annees($resume),
    'rejets' => $dernier ? lignes('SELECT * FROM imports_rejets WHERE import_id = ? ORDER BY id LIMIT 500', [$dernier['id']]) : [],
    'nbRejets' => $dernier ? (int)valeur('SELECT COUNT(*) FROM imports_rejets WHERE import_id = ?', [$dernier['id']]) : 0,
    'proposes' => lignes("SELECT * FROM imports_correspondances WHERE statut = 'propose' ORDER BY type, valeur_lea"),
    'faits' => lignes("SELECT * FROM imports_correspondances WHERE statut <> 'propose' AND accepte_le IS NOT NULL ORDER BY accepte_le DESC LIMIT 50"),
    'unites' => array_column(lignes('SELECT nom FROM unites ORDER BY nom'), 'nom'),
    'fichiers' => is_dir(IMPORT_LEA_DOSSIER) ? array_map('basename', glob(IMPORT_LEA_DOSSIER . '/*.csv')) : [],
]);
