<?php
// Fiche 12 : un devis ouvert (texte du chauffeur, lignes, statut) ou un nouveau devis créé au bureau.
require_once MIA_RACINE . '/app/lib/devis.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$d = $id ? devis_un($id) : null;
if ($id && !$d) introuvable('Devis introuvable.');
exiger('devis', $d ? 'consulter' : 'ajouter');
$modifiable = !$d || (!$d['archive_le'] && in_array($d['statut'], ['recu', 'brouillon'], true) && peut('devis', 'modifier'));

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($d && in_array($action, ['archiver', 'desarchiver'], true)) {
        exiger('devis', 'supprimer');
        if ($action === 'archiver') {
            $motif = post_texte('motif', 200);
            if (!$motif) { flash('Donnez un motif pour archiver.', 'erreur'); rediriger('devis', ['id' => $id]); }
            requete('UPDATE devis SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
            noter_historique('devis', $id, 'archivage', 'motif', null, $motif);
            flash('Devis archivé.');
            rediriger('devis-liste');
        }
        requete('UPDATE devis SET archive_le = NULL, motif_archive = NULL, version = version + 1 WHERE id = ?', [$id]);
        noter_historique('devis', $id, 'desarchivage');
        rediriger('devis', ['id' => $id]);
    }
    if ($d && str_starts_with($action, 'statut_')) {
        exiger('devis', 'modifier');
        $err = changer_statut_devis($id, substr($action, 7));
        flash($err ?? 'Statut changé : ' . mb_strtolower(STATUTS_DEVIS[substr($action, 7)]) . '.', $err ? 'erreur' : 'ok');
        rediriger('devis', ['id' => $id]);
    }
    if (!$modifiable) { flash('Ce devis ne peut plus être modifié. Repassez-le en brouillon d\'abord.', 'erreur'); rediriger($d ? 'devis' : 'devis-liste', $d ? ['id' => $id] : []); }
    if ($d && (int)($_POST['version'] ?? 0) !== (int)$d['version']) {
        flash('Quelqu\'un a modifié ce devis pendant que vous l\'aviez ouvert. La page a été rechargée : refaites vos corrections.', 'erreur');
        rediriger('devis', ['id' => $id]);
    }
    $x = devis_depuis_post();
    if (!$x['client_id'] || !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$x['client_id']])) {
        flash('Choisissez le client. Rien n\'a été enregistré.', 'erreur');
        rediriger('devis', $d ? ['id' => $id] : ['nouveau' => 1]);
    }
    $id = enregistrer_devis($x, $d ? $id : null);
    flash('Enregistré.');
    rediriger('devis', ['id' => $id]);
}

$lignes = $d ? lignes_devis($id) : [];
$proposee = $d && !$lignes ? ligne_proposee($d) : null;
page('manager/devis', [
    'titre' => $d ? 'Devis ' . ($d['numero'] ?? '') : 'Nouveau devis', 'menu_actif' => 'proforma',
    'd' => $d, 'modifiable' => $modifiable, 'lignes' => $lignes, 'proposee' => $proposee,
    'tva' => tva_codes(), 'tva_defaut' => tva_proposee((string)($d['type_tva'] ?? 'reelle'), 'outil', null, null),
    'totaux' => totaux_lignes($lignes), 'historique' => $d ? historique_devis($id) : [],
]);

