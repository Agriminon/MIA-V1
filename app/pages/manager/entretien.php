<?php
// Fiche 11 : un entretien ouvert (corriger, ajouter coût et pièces, valider, archiver) ou un nouvel entretien encodé au bureau.
require_once MIA_RACINE . '/app/lib/entretiens.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$x = $id ? entretien($id) : null;
if ($id && !$x) introuvable('Entretien introuvable.');
exiger('entretiens', $x ? 'consulter' : 'ajouter');
$modifiable = !$x || (!$x['archive_le'] && peut('entretiens', 'modifier'));

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($x && $action === 'archiver') {
        exiger('entretiens', 'supprimer');
        $motif = post_texte('motif', 200);
        if (!$motif) { flash('Donnez un motif pour archiver.', 'erreur'); rediriger('entretien', ['id' => $id]); }
        requete('UPDATE entretiens SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
        noter_historique('entretien', $id, 'archivage', 'motif', null, $motif);
        flash('Entretien archivé.');
        rediriger('entretiens');
    }
    if ($x && $action === 'desarchiver') {
        exiger('entretiens', 'supprimer');
        requete('UPDATE entretiens SET archive_le = NULL, motif_archive = NULL, version = version + 1 WHERE id = ?', [$id]);
        noter_historique('entretien', $id, 'desarchivage');
        rediriger('entretien', ['id' => $id]);
    }
    if ($x && $action === 'devalider') {
        exiger('entretiens', 'modifier');
        requete("UPDATE entretiens SET statut = 'a_valider', valide_par = NULL, valide_le = NULL, version = version + 1 WHERE id = ?", [$id]);
        noter_historique('entretien', $id, 'devalidation');
        flash('L\'entretien est revenu dans « À valider ».');
        rediriger('entretien', ['id' => $id]);
    }
    if (!$modifiable) { flash('Vous ne pouvez pas modifier cet entretien.', 'erreur'); rediriger($x ? 'entretien' : 'entretiens', $x ? ['id' => $id] : []); }
    if ($x && (int)($_POST['version'] ?? 0) !== (int)$x['version']) {
        flash('Quelqu\'un a modifié cet entretien pendant que vous l\'aviez ouvert. La page a été rechargée : refaites vos corrections.', 'erreur');
        rediriger('entretien', ['id' => $id]);
    }
    $d = entretien_depuis_post();
    $erreurs = erreurs_entretien($d);
    if ($erreurs) {
        flash(implode(' ', $erreurs) . ' Rien n\'a été enregistré.', 'erreur');
        rediriger('entretien', $x ? ['id' => $id] : []);
    }
    $avert = avertissement_compteur_materiel($d['materiel_type'], $d['materiel_id'], $d['compteur']);
    $id = enregistrer_entretien($d, $x ? $id : null);
    if ($action === 'valider') {
        valider_entretien($id);
        $suivant = valeur("SELECT id FROM entretiens WHERE statut = 'a_valider' AND archive_le IS NULL ORDER BY date, id LIMIT 1");
        flash('Entretien validé.' . ($avert ? ' Attention : ' . $avert : '') . ($suivant ? ' Voici le suivant.' : ' Plus rien à valider.'), $avert ? 'erreur' : 'ok');
        rediriger($suivant ? 'entretien' : 'entretiens', $suivant ? ['id' => $suivant] : []);
    }
    flash('Enregistré.' . ($avert ? ' Attention : ' . $avert : ''), $avert ? 'erreur' : 'ok');
    rediriger('entretien', ['id' => $id]);
}

// Nouveau : matériel et type peuvent venir de « Encoder » (À faire) ou d'une fiche tracteur.
$materiel = $x ? $x['materiel_type'] . ':' . $x['materiel_id'] : (lire_materiel((string)($_GET['materiel'] ?? '')) ? (string)$_GET['materiel'] : '');
$typeId = $x ? (int)$x['type_id'] : (int)($_GET['type_id'] ?? 0);
$produits = $x ? produits_entretien($id) : [];
if (!$x && $materiel && $typeId) {
    [$mt, $mi] = lire_materiel($materiel);
    $plan = plan_correspondant($mt, $mi, $typeId);
    if ($plan) foreach (plan_entretien($plan)['produits'] as $pid) $produits[] = ['produit_id' => $pid, 'quantite' => null];
}
page('manager/entretien', [
    'titre' => $x ? 'Entretien' : 'Nouvel entretien', 'menu_actif' => 'materiel',
    'x' => $x, 'modifiable' => $modifiable, 'materiel' => $materiel, 'type_id' => $typeId, 'produits' => $produits,
    'historique' => $x ? historique_fiche('entretien', $id) : [],
    'choix' => choix_materiel($materiel ?: null), 'types' => types_entretien(), 'ouvriers' => choix_ouvriers($x['ouvrier_id'] ?? null),
    'tous_produits' => choix_produits(),
    'avert' => $x ? avertissement_compteur_materiel($x['materiel_type'], (int)$x['materiel_id'], $x['compteur'] !== null ? (float)$x['compteur'] : null) : null,
]);
