<?php
// Fiche 11 : un plein de carburant ouvert ou un nouveau plein encodé au bureau.
require_once MIA_RACINE . '/app/lib/entretiens.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$p = $id ? plein($id) : null;
if ($id && !$p) introuvable('Plein introuvable.');
exiger('pleins', $p ? 'consulter' : 'ajouter');
$modifiable = !$p || (!$p['archive_le'] && peut('pleins', 'modifier'));

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($p && in_array($action, ['archiver', 'desarchiver'], true)) {
        exiger('pleins', 'supprimer');
        if ($action === 'archiver') {
            $motif = post_texte('motif', 200);
            if (!$motif) { flash('Donnez un motif pour archiver.', 'erreur'); rediriger('plein', ['id' => $id]); }
            requete('UPDATE pleins SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
            noter_historique('plein', $id, 'archivage', 'motif', null, $motif);
        } else {
            requete('UPDATE pleins SET archive_le = NULL, motif_archive = NULL, version = version + 1 WHERE id = ?', [$id]);
            noter_historique('plein', $id, 'desarchivage');
        }
        recalculer_conso((int)$p['tracteur_id']);
        flash($action === 'archiver' ? 'Plein archivé.' : 'Plein désarchivé.');
        rediriger($action === 'archiver' ? 'pleins' : 'plein', $action === 'archiver' ? [] : ['id' => $id]);
    }
    if ($p && $action === 'devalider') {
        exiger('pleins', 'modifier');
        requete("UPDATE pleins SET statut = 'a_valider', valide_par = NULL, valide_le = NULL, version = version + 1 WHERE id = ?", [$id]);
        noter_historique('plein', $id, 'devalidation');
        rediriger('plein', ['id' => $id]);
    }
    if (!$modifiable) { flash('Vous ne pouvez pas modifier ce plein.', 'erreur'); rediriger($p ? 'plein' : 'pleins', $p ? ['id' => $id] : []); }
    if ($p && (int)($_POST['version'] ?? 0) !== (int)$p['version']) {
        flash('Quelqu\'un a modifié ce plein pendant que vous l\'aviez ouvert. La page a été rechargée : refaites vos corrections.', 'erreur');
        rediriger('plein', ['id' => $id]);
    }
    $d = plein_depuis_post();
    $erreurs = erreurs_plein($d);
    if ($erreurs) { flash(implode(' ', $erreurs) . ' Rien n\'a été enregistré.', 'erreur'); rediriger('plein', $p ? ['id' => $id] : []); }
    $avert = avertissement_compteur_materiel('tracteur', $d['tracteur_id'], $d['compteur']);
    $id = enregistrer_plein($d, $p ? $id : null);
    if ($action === 'valider') {
        valider_plein($id);
        $suivant = valeur("SELECT id FROM pleins WHERE statut = 'a_valider' AND archive_le IS NULL ORDER BY date, id LIMIT 1");
        flash('Plein validé.' . ($avert ? ' Attention : ' . $avert : '') . ($suivant ? ' Voici le suivant.' : ''), $avert ? 'erreur' : 'ok');
        rediriger($suivant ? 'plein' : 'pleins', $suivant ? ['id' => $suivant] : []);
    }
    flash('Enregistré.' . ($avert ? ' Attention : ' . $avert : ''), $avert ? 'erreur' : 'ok');
    rediriger('plein', ['id' => $id]);
}
page('manager/plein', [
    'titre' => $p ? 'Plein' : 'Nouveau plein', 'menu_actif' => 'materiel', 'p' => $p, 'modifiable' => $modifiable,
    'tracteur_defaut' => $p ? (int)$p['tracteur_id'] : (int)($_GET['tracteur_id'] ?? 0),
    'tracteurs' => choix_tracteurs($p['tracteur_id'] ?? null), 'citernes' => citernes(), 'ouvriers' => choix_ouvriers($p['ouvrier_id'] ?? null),
    'historique' => $p ? historique_fiche('plein', $id) : [],
]);
