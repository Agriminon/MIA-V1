<?php
// Fiche 10 : un relevé d'heures ouvert (corriger, valider, archiver) ou un nouveau relevé (absence, journée oubliée).
require_once MIA_RACINE . '/app/lib/releves.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$r = $id ? releve($id) : null;
if ($id && !$r) introuvable('Relevé introuvable.');
exiger('releves', $r ? 'consulter' : 'ajouter');
$modifiable = !$r || (!$r['archive_le'] && peut('releves', 'modifier'));

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($r && $action === 'archiver') {
        exiger('releves', 'supprimer');
        $motif = post_texte('motif', 200);
        if (!$motif) { flash('Donnez un motif pour archiver.', 'erreur'); rediriger('releve', ['id' => $id]); }
        requete('UPDATE releves SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
        noter_historique('releve', $id, 'archivage', 'motif', null, $motif);
        flash('Relevé archivé.');
        rediriger('releves');
    }
    if ($r && $action === 'desarchiver') {
        exiger('releves', 'supprimer');
        requete('UPDATE releves SET archive_le = NULL, motif_archive = NULL, version = version + 1 WHERE id = ?', [$id]);
        noter_historique('releve', $id, 'desarchivage');
        rediriger('releve', ['id' => $id]);
    }
    if ($r && $action === 'devalider') {
        exiger('releves', 'modifier');
        requete("UPDATE releves SET statut = 'a_valider', valide_par = NULL, valide_le = NULL, version = version + 1 WHERE id = ?", [$id]);
        noter_historique('releve', $id, 'devalidation');
        flash('Le relevé est revenu dans « À valider ».');
        rediriger('releve', ['id' => $id]);
    }
    if (!$modifiable) { flash('Vous ne pouvez pas modifier ce relevé.', 'erreur'); rediriger($r ? 'releve' : 'releves', $r ? ['id' => $id] : []); }
    if ($r && (int)($_POST['version'] ?? 0) !== (int)$r['version']) {
        flash('Quelqu\'un a modifié ce relevé pendant que vous l\'aviez ouvert. La page a été rechargée : refaites vos corrections.', 'erreur');
        rediriger('releve', ['id' => $id]);
    }
    $d = releve_depuis_post();
    $erreurs = valider_releve_form($d);
    $au = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['au'] ?? '')) ? $_POST['au'] : null;
    if (!$r && $au && $d['date'] && $au < $d['date']) $erreurs['au'] = 'La date de fin est avant la date de début.';
    if ($erreurs) {
        flash(implode(' ', $erreurs) . ' Rien n\'a été enregistré.', 'erreur');
        rediriger('releve', $r ? ['id' => $id] : ['nouveau' => 1]);
    }
    if (!$r && $au && $au > $d['date']) {
        $n = creer_absences($d, $d['date'], $au, !empty($_POST['sans_weekend']));
        flash("$n relevé(s) créé(s), un par jour.");
        rediriger('releves');
    }
    $id = enregistrer_releve($d, $r ? $id : null);
    if ($action === 'valider') {
        requete("UPDATE releves SET statut = 'valide', valide_par = ?, valide_le = NOW(), version = version + 1 WHERE id = ?", [moi_id(), $id]);
        noter_historique('releve', $id, 'validation');
        $suivant = valeur("SELECT id FROM releves WHERE statut = 'a_valider' AND archive_le IS NULL ORDER BY date, id LIMIT 1");
        flash('Relevé validé.' . ($suivant ? ' Voici le suivant.' : ' Plus rien à valider.'));
        rediriger($suivant ? 'releve' : 'releves', $suivant ? ['id' => $suivant] : []);
    }
    flash('Enregistré.');
    rediriger('releve', ['id' => $id]);
}

page('manager/releve', [
    'titre' => $r ? "Relevé d'heures" : 'Nouveau relevé', 'menu_actif' => 'personnel',
    'r' => $r, 'modifiable' => $modifiable,
    'chevauche' => $r ? releves_chevauches($r) : [],
    'historique' => $r ? historique_releve($id) : [],
    'ouvriers' => choix_ouvriers($r['ouvrier_id'] ?? null),
    'types' => types_releves(),
    'type_travail' => type_travail_id(),
]);
