<?php
// Fiche 15 : un chantier planifié (nouveau, modifier, dupliquer sur le jour suivant, annuler).
require_once MIA_RACINE . '/app/lib/planning.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$c = $id ? chantier($id) : null;
if ($id && !$c) introuvable('Chantier introuvable.');
exiger('travaux_planifies', $c ? 'consulter' : 'ajouter');
$modifiable = !$c || (!$c['archive_le'] && $c['statut'] === 'prevu' && peut('travaux_planifies', 'modifier'));

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($c && $action === 'dupliquer') {
        exiger('travaux_planifies', 'ajouter');
        $n = dupliquer_chantier_jour_suivant($id);
        flash('Chantier copié sur le ' . date_fr(chantier($n)['date']) . '.');
        rediriger('chantier', ['id' => $n]);
    }
    if ($c && $action === 'annuler') {
        exiger('travaux_planifies', 'supprimer');
        $motif = post_texte('motif', 200);
        if (!$motif) { flash('Donnez un motif pour annuler (pluie, client a reporté…).', 'erreur'); rediriger('chantier', ['id' => $id]); }
        annuler_chantier($id, $motif);
        flash('Chantier annulé. Il disparaît du téléphone et reste dans l\'historique.');
        rediriger('planning', ['date' => $c['date']]);
    }
    if ($c && $action === 'retablir') {
        exiger('travaux_planifies', 'supprimer');
        retablir_chantier($id);
        flash('Chantier rétabli.');
        rediriger('chantier', ['id' => $id]);
    }
    if (!$modifiable) { flash('Ce chantier ne peut plus être modifié.', 'erreur'); rediriger($c ? 'chantier' : 'planning', $c ? ['id' => $id] : []); }
    if ($c && (int)($_POST['version'] ?? 0) !== (int)$c['version']) {
        flash('Quelqu\'un a modifié ce chantier pendant que vous l\'aviez ouvert. La page a été rechargée : refaites vos changements.', 'erreur');
        rediriger('chantier', ['id' => $id]);
    }
    $d = chantier_depuis_post();
    $d['devis_id'] = post_entier('devis_id');
    $commandeId = $c ? 0 : (int)post_entier('commande_id');   // fiche 18
    $err = erreurs_chantier($d);
    if ($err) {
        $_SESSION['chantier_post'] = $_POST;
        flash(implode(' ', $err) . ' Rien n\'a été enregistré.', 'erreur');
        rediriger('chantier', $c ? ['id' => $id] : ['reprise' => 1]);
    }
    $nouvelId = enregistrer_chantier($d, $c ? $id : null);
    if ($commandeId && table_existe('commandes')) {
        require_once MIA_RACINE . '/app/lib/acces_client.php';
        requete('UPDATE planning SET commande_id = ? WHERE id = ?', [$commandeId, $nouvelId]);
        commande_planifiee($commandeId, $nouvelId);
    }
    $avert = conflits_planning(chantiers_periode($d['date'], $d['date']))[$nouvelId] ?? null;
    if ($d['tracteur_id'] && valeur("SELECT etat FROM tracteurs WHERE id = ?", [$d['tracteur_id']]) === 'atelier') $avert = trim(($avert ? $avert . ' ; ' : '') . 'ce tracteur est à l\'atelier');
    flash(($c ? 'Chantier enregistré.' : 'Chantier planifié. Le chauffeur le voit sur son téléphone.') . ($avert ? ' Attention : ' . $avert . '.' : ''), $avert ? 'erreur' : 'ok');
    rediriger(isset($_POST['et_planning']) ? 'planning' : 'chantier', isset($_POST['et_planning']) ? ['date' => $d['date']] : ['id' => $nouvelId]);
}

// Valeurs du formulaire : le chantier, ou ce que le planning (ou le devis) propose.
[$hDebut, $hFin] = heures_planning_defaut();
if ($c) {
    $v = $c;
    $v['parcelles'] = array_map('intval', array_column(parcelles_chantier($id), 'id'));
    $v['options'] = options_chantier($id);
} elseif (!empty($_GET['reprise']) && !empty($_SESSION['chantier_post'])) {
    $v = $_SESSION['chantier_post'];
    $v['parcelles'] = array_map('intval', (array)($v['parcelles'] ?? []));
    $v['options'] = array_map('intval', (array)($v['options'] ?? []));
} else {
    $v = ['date' => date_valide($_GET['date'] ?? null) ? $_GET['date'] : date('Y-m-d'), 'debut_prevu' => $hDebut, 'fin_prevue' => $hFin,
        'ouvrier_id' => (int)($_GET['ouvrier_id'] ?? 0) ?: null, 'tracteur_id' => (int)($_GET['tracteur_id'] ?? 0) ?: null,
        'client_id' => (int)($_GET['client_id'] ?? 0) ?: null, 'outil_id' => null, 'consignes' => null, 'parcelles' => [], 'options' => [],
        'devis_id' => (int)($_GET['devis_id'] ?? 0) ?: null, 'commande_id' => (int)($_GET['commande_id'] ?? 0) ?: null];
    if ($v['commande_id'] && table_existe('commandes')) {   // fiche 18 : commande d'un client
        require_once MIA_RACINE . '/app/lib/acces_client.php';
        $co = commande((int)$v['commande_id']);
        if ($co && $co['statut'] === 'nouvelle') {
            $v['client_id'] = (int)$co['client_id'];
            $v['outil_id'] = $co['outil_id'] ? (int)$co['outil_id'] : null;
            $v['parcelles'] = array_map('intval', array_column($co['parcelles'], 'id'));
            if (empty($_GET['date'])) $v['date'] = max($co['periode_du'], date('Y-m-d'));
            $v['consignes'] = trim('Commande du client (entre le ' . date_fr($co['periode_du']) . ' et le ' . date_fr($co['periode_au']) . ')' . ($co['texte'] ? ' : ' . $co['texte'] : '') . ($co['remarque'] ? '. ' . $co['remarque'] : ''));
        } else $v['commande_id'] = null;
    }
    if ($v['devis_id'] && table_existe('devis')) {
        $dv = ligne('SELECT client_id, numero, texte_chauffeur, remarque FROM devis WHERE id = ?', [$v['devis_id']]);
        if ($dv) {
            $v['client_id'] = $v['client_id'] ?: ($dv['client_id'] ? (int)$dv['client_id'] : null);
            $v['consignes'] = trim('Devis ' . ($dv['numero'] ?: 'n° ' . $v['devis_id']) . ' : ' . mb_strimwidth(trim((string)($dv['texte_chauffeur'] ?: $dv['remarque'])), 0, 300, '…'), ' :');
        }
    }
}
unset($_SESSION['chantier_post']);
$v['client_nom'] = $v['client_id'] ? valeur('SELECT nom FROM clients WHERE id = ?', [$v['client_id']]) : '';

// Outils : leurs listes d'options, et le tracteur où chaque outil est l'outil habituel.
$outils = [];
foreach (choix_outils($v['outil_id'] ? (int)$v['outil_id'] : null) as $o) {
    $outils[(int)$o['id']] = ['nom' => $o['nom'], 'listes' => array_map(fn($l) => ['id' => (int)$l['id'], 'libelle' => $l['libelle'],
        'valeurs' => array_map(fn($x) => ['id' => (int)$x['id'], 'libelle' => $x['libelle']], $l['valeurs'])], listes_outil((int)$o['id']))];
}
$habituel = [];
foreach (lignes('SELECT id, outil_habituel_id FROM tracteurs WHERE archive_le IS NULL AND outil_habituel_id IS NOT NULL ORDER BY nom') as $t) $habituel[(int)$t['outil_habituel_id']] ??= (int)$t['id'];

$avert = null;
if ($c && !$c['archive_le']) {
    $avert = conflits_planning(chantiers_periode($c['date'], $c['date']))[$id] ?? null;
    if ($c['tracteur_id'] && $c['tracteur_etat'] === 'atelier') $avert = trim(($avert ? $avert . ' ; ' : '') . 'le ' . $c['tracteur_nom'] . ' est à l\'atelier');
}

page('manager/chantier', [
    'titre' => $c ? 'Chantier · ' . $c['client_nom'] : 'Nouveau chantier', 'menu_actif' => 'planning',
    'c' => $c, 'v' => $v, 'modifiable' => $modifiable, 'avert' => $avert,
    'ouvriers' => lignes_planning('ouvrier'), 'tracteurs' => choix_tracteurs($v['tracteur_id'] ? (int)$v['tracteur_id'] : null),
    'outils' => $outils, 'habituel' => $habituel,
    'parcellesClient' => $v['client_id'] ? parcelles_du_client((int)$v['client_id'], (string)$v['date']) : [],
    'travaux' => $c ? lignes('SELECT id, statut, date_debut FROM travaux WHERE planning_id = ? AND archive_le IS NULL', [$id]) : [],
    'historique' => $c ? historique_de('chantier', $id) : [],
]);
