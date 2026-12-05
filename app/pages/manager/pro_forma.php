<?php
// Fiche 17 : une pro forma ouverte (lignes, suppléments, note interne, statut).
require_once MIA_RACINE . '/app/lib/proforma.php';
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();
exiger('proforma', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$pf = pro_forma($id);
if (!$pf) introuvable('Pro forma introuvable.');
$modifiable = !$pf['archive_le'] && $pf['statut'] === 'a_envoyer' && peut('proforma', 'modifier');

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    $retour = fn() => rediriger('pro-forma', ['id' => $id]);
    if ($action === 'supprimer') {
        exiger('proforma', 'supprimer');
        $motif = post_texte('motif', 200);
        if (!$motif) { flash('Donnez un motif pour supprimer.', 'erreur'); $retour(); }
        if ($pf['archive_le']) $retour();
        supprimer_pro_forma($id, $motif);
        flash('Pro forma supprimée. Ses travaux sont revenus dans « Travaux à facturer ».');
        rediriger('pro-formas');
    }
    if (in_array($action, ['envoyee', 'a_envoyer'], true)) {
        exiger('proforma', 'modifier');
        changer_statut_pro_forma($id, $action);
        flash($action === 'envoyee' ? 'Marquée comme envoyée. Elle n\'est plus modifiable.' : 'Revenue à « à envoyer » : vous pouvez la corriger.');
        $retour();
    }
    if (!$modifiable) { flash('Cette pro forma ne peut plus être modifiée.', 'erreur'); $retour(); }
    if ((int)($_POST['version'] ?? 0) !== (int)$pf['version']) {
        flash('Quelqu\'un a modifié cette pro forma pendant que vous l\'aviez ouverte. La page a été rechargée : refaites vos corrections.', 'erreur');
        $retour();
    }
    if ($action === 'supplement') {
        $err = ajouter_supplement($id, (string)($_POST['sup_nom'] ?? ''), lire_nombre($_POST['sup_prix'] ?? ''));
        flash($err ?? 'Supplément ajouté.', $err ? 'erreur' : 'ok');
        $retour();
    }
    if ($action === 'retirer_travail') {
        $tid = post_entier('travail_id');
        if ($tid && valeur('SELECT COUNT(*) FROM factures_travaux WHERE facture_id = ? AND travail_id = ?', [$id, $tid])) {
            retirer_travail_pro_forma($id, $tid);
            flash('Travail retiré : il est revenu dans « Travaux à facturer ».');
        }
        $retour();
    }
    // enregistrer
    $date = (string)($_POST['date'] ?? '');
    $ech = (string)($_POST['echeance'] ?? '');
    if (!date_valide($date) || ($ech !== '' && (!date_valide($ech) || $ech < $date))) {
        flash('Vérifiez les dates : l\'échéance ne peut pas être avant la date. Rien n\'a été enregistré.', 'erreur');
        $retour();
    }
    enregistrer_pro_forma($id, ['date' => $date, 'echeance' => $ech ?: null, 'remarque' => post_texte('remarque', 2000), 'note_interne' => post_texte('note_interne', 2000)], lignes_pro_forma_depuis_post());
    flash('Enregistré.');
    $retour();
}

$lignes = lignes_pro_forma($id);
page('manager/pro_forma', [
    'titre' => 'Pro forma ' . $id, 'menu_actif' => 'proforma', 'pf' => $pf, 'modifiable' => $modifiable, 'lignes' => $lignes,
    'totaux' => totaux_lignes($lignes), 'tva' => tva_codes(), 'travaux' => travaux_pro_forma($id),
    'historique' => historique_pro_forma($id),
]);
