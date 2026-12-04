<?php
// Fiche 8 : le travail ouvert (corriger, enregistrer, valider, dévalider, dupliquer, archiver) et le nouveau travail du bureau.
require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
exiger_manager();

$id = (int)($_GET['id'] ?? 0);
$t = $id ? travail($id) : null;
if ($id && !$t) introuvable('Travail introuvable.');
if (!$t) exiger('travaux_a_valider', 'ajouter');
$module = module_travail($t);
exiger($module, 'consulter');

$modifiable = !$t || (!$t['archive_le'] && peut($module, 'modifier') && !in_array($t['statut_facturation'], ['facture', 'sur_pro_forma'], true) && $t['statut'] !== 'planifie');

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');

    if ($t && $action === 'dupliquer') {
        exiger('travaux_a_valider', 'ajouter');
        $nouveau = dupliquer_travail($id);
        flash('Copie créée dans « À valider ». Corrigez la date ou les quantités si besoin.');
        rediriger('travail', ['id' => $nouveau]);
    }
    if ($t && $action === 'archiver') {
        exiger($module, 'supprimer');
        $motif = post_texte('motif', 200);
        if (!$motif) { flash('Donnez un motif pour archiver (doublon, travail annulé…).', 'erreur'); rediriger('travail', ['id' => $id]); }
        if (in_array($t['statut_facturation'], ['facture', 'sur_pro_forma'], true)) { flash('Ce travail est sur une pro forma ou une facture : il ne peut pas être archivé.', 'erreur'); rediriger('travail', ['id' => $id]); }
        archiver_travail($id, $motif);
        flash('Travail archivé. Il reste visible dans « Archivés ».');
        rediriger('travaux', ['onglet' => $t['statut'] === 'valide' ? 'realises' : 'a_valider']);
    }
    if ($t && $action === 'ignorer_remarque' && table_existe('ia_remarques')) {   // fiche 13
        if (!$modifiable) { flash('Vous ne pouvez pas modifier ce travail.', 'erreur'); rediriger('travail', ['id' => $id]); }
        require_once MIA_RACINE . '/app/lib/ia.php';
        ignorer_remarque($id, (int)($_POST['remarque_id'] ?? 0));
        flash('Remarque ignorée.');
        rediriger('travail', ['id' => $id]);
    }
    if ($t && $action === 'desarchiver') {
        exiger($module, 'supprimer');
        desarchiver_travail($id);
        flash('Travail désarchivé.');
        rediriger('travail', ['id' => $id]);
    }
    if ($t && $action === 'devalider') {
        exiger('travaux_realises', 'modifier');
        $ok = devalider_travail($id);
        flash($ok ? 'Le travail est revenu dans « À valider ».' : 'Ce travail ne peut pas être dévalidé (il est sur une pro forma ou une facture).', $ok ? 'ok' : 'erreur');
        rediriger('travail', ['id' => $id]);
    }

    // Enregistrer ou Valider : d'abord on garde les corrections.
    if (!in_array($action, ['enregistrer', 'valider'], true)) rediriger($t ? 'travail' : 'travaux', $t ? ['id' => $id] : []);
    if (!$modifiable) { flash('Vous ne pouvez pas modifier ce travail.', 'erreur'); rediriger($t ? 'travail' : 'travaux', $t ? ['id' => $id] : []); }
    if ($t && (int)($_POST['version'] ?? 0) !== (int)$t['version']) {
        flash('Quelqu\'un a modifié ce travail pendant que vous l\'aviez ouvert. La page a été rechargée : refaites vos corrections.', 'erreur');
        rediriger('travail', ['id' => $id]);
    }
    $d = travail_depuis_post();
    $erreurs = erreurs_travail($d);
    if ($erreurs) {
        flash(implode(' ', $erreurs) . ' Rien n\'a été enregistré.', 'erreur');
        rediriger('travail', $t ? ['id' => $id] : ['nouveau' => 1]);
    }
    // Fiche 9 : prix, remises, TVA et lignes libres (droit « Prix : Modifier »), avant le recalcul.
    if ($t && peut('prix', 'modifier')) {
        $erreursLignes = [];
        try {
            transaction(function () use ($id, &$erreursLignes) {
                $erreursLignes = appliquer_lignes_post($id, $_POST);
                if ($erreursLignes) throw new DomainException('lignes');   // tout est annulé
            });
        } catch (DomainException) {
        }
        if ($erreursLignes) {
            flash(implode(' ', $erreursLignes) . ' Rien n\'a été enregistré.', 'erreur');
            rediriger('travail', ['id' => $id]);
        }
    }
    $r = enregistrer_travail($d, $t ? $id : null);
    $id = $r['id'];
    if ($t && table_existe('ia_corrections')) {   // fiche 13 : Mia apprend des corrections du bureau
        require_once MIA_RACINE . '/app/lib/ia.php';
        noter_corrections_travail($id);
    }
    $msg = $r['messages'];
    if ($action === 'valider') {
        $manque = valider_travail($id);
        if ($manque) {
            flash(implode(' ', $msg) . ' Enregistré, mais pas validé. Il manque : ' . implode(', ', $manque) . '.', 'erreur');
            rediriger('travail', ['id' => $id]);
        }
        $apres = travail($id);
        [, $suivant] = voisins_a_valider(['id' => $id, 'statut' => 'a_valider', 'archive_le' => null, 'date_debut' => $apres['date_debut']]);
        flash('Travail validé.' . ($suivant ? ' Voici le suivant.' : ' Plus rien à valider.'));
        rediriger($suivant ? 'travail' : 'travaux', $suivant ? ['id' => $suivant] : []);
    }
    flash(trim(implode(' ', $msg) . ' Enregistré.'));
    rediriger('travail', ['id' => $id]);
}

// Affichage
// Travail arrivé avant la fiche 9 : on propose ses lignes à la première ouverture.
if ($t && $t['statut'] === 'a_valider' && !$t['archive_le'] && !valeur('SELECT COUNT(*) FROM travaux_lignes WHERE travail_id = ?', [$id])) calculer_lignes($id);
$deja = $t ? ouvrir_travail($t) : null;
[$prec, $suiv] = $t ? voisins_a_valider($t) : [null, null];
$outil = $t && $t['outil_id'] ? outil_pour_formulaire((int)$t['outil_id']) : null;
$parcellesCochees = $t ? parcelles_travail($id) : [];
$parcellesClient = $t && $t['client_id'] ? parcelles_du_client((int)$t['client_id'], substr((string)($t['date_debut'] ?: date('Y-m-d')), 0, 10)) : [];

// Fiche 13 : phrases dictées et remarques de l'IA.
$dictees = []; $remarques = [];
if ($t && table_existe('dictees')) {
    require_once MIA_RACINE . '/app/lib/ia.php';
    $dictees = dictees_de('travail', $t['uuid']);
    $remarques = remarques_travail($id, $t['statut'] === 'a_valider' && !$t['archive_le']);
}

page('manager/travail', [
    'dictees' => $dictees, 'remarques' => $remarques,
    'titre' => $t ? 'Travail' . ($t['client_nom'] ? ' · ' . $t['client_nom'] : '') : 'Nouveau travail',
    'menu_actif' => 'travaux',
    't' => $t,
    'module' => $module,
    'modifiable' => $modifiable,
    'deja' => $deja,
    'prec' => $prec, 'suiv' => $suiv,
    'outil' => $outil,
    'quantites' => $t ? array_column(quantites_travail($id), null, 'quantite_id') : [],
    'options' => $t ? array_column(options_travail($id), null, 'liste_id') : [],
    'parcellesCochees' => array_column($parcellesCochees, null, 'parcelle_id'),
    'parcellesClient' => $parcellesClient,
    'produits' => $t ? produits_travail($id) : [],
    'photos' => $t ? photos_travail($id) : [],
    'manques' => $t && $t['statut'] === 'a_valider' && !$t['archive_le'] ? manques_validation($id) : [],
    'historique' => $t ? historique_travail($id) : [],
    'lignes' => $t ? lignes_travail($id) : [],
    'peutPrix' => peut('prix', 'modifier'),
    'voitPrix' => peut('prix', 'consulter') || peut('prix', 'modifier'),
    'unites' => array_column(lignes('SELECT nom FROM unites ORDER BY nom'), 'nom'),
    'ouvriers' => choix_ouvriers($t['ouvrier_id'] ?? null),
    'tracteurs' => choix_tracteurs($t['tracteur_id'] ?? null),
    'outils' => choix_outils($t['outil_id'] ?? null),
    'choixProduits' => choix_produits(),
]);
