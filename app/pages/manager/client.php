<?php
// Fiche 1 : fiche d'un client (onglets) et actions (archiver, vérifié, fusionner).
require_once MIA_RACINE . '/app/lib/clients.php';
exiger_manager();
exiger('clients', 'consulter');

$id = (int)($_GET['id'] ?? 0);
$c = client($id);
if (!$c) introuvable('Client introuvable.');

if (est_post()) {
    verifier_csrf();
    if (traiter_actions_communes('client', $id, 'clients')) {
        rediriger('client', ['id' => $id, 'onglet' => $_POST['onglet'] ?? 'infos']);
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'archiver') {
        exiger('clients', 'supprimer');
        requete('UPDATE clients SET archive_le = NOW() WHERE id = ?', [$id]);
        noter_historique('client', $id, 'archivage');
        flash('Client archivé.');
    } elseif ($action === 'desarchiver') {
        exiger('clients', 'supprimer');
        requete('UPDATE clients SET archive_le = NULL WHERE id = ? AND fusionne_dans_id IS NULL', [$id]);
        noter_historique('client', $id, 'desarchivage');
        flash('Client désarchivé.');
    } elseif ($action === 'verifie') {
        exiger('clients', 'modifier');
        if (!$c['nom_facturation'] || !$c['type_tva']) {
            flash('Complétez au moins le nom de facturation et le type TVA.', 'erreur');
        } else {
            requete('UPDATE clients SET nouveau = 0, verifie_par = ?, verifie_le = NOW() WHERE id = ?', [moi_id(), $id]);
            noter_historique('client', $id, 'verification', 'nouveau', '1', '0');
            flash('Client vérifié.');
        }
    } elseif ($action === 'fusionner') {
        exiger('clients', 'modifier');
        $bonId = post_entier('bon_client_id');
        $bon = $bonId ? client($bonId) : null;
        if (!$c['nouveau'] || !$bon || $bon['archive_le'] || $bonId === $id) {
            flash('Choisissez le bon client (actif, différent de celui-ci).', 'erreur');
        } else {
            $d = fusionner_client($id, $bonId);
            flash(sprintf('Fusion faite : %d travaux et %d parcelles déplacés vers %s.', $d['travaux'], $d['parcelles'], $bon['nom']));
            rediriger('client', ['id' => $bonId]);
        }
    }
    rediriger('client', ['id' => $id]);
}

$onglets = ['infos' => 'Infos', 'parcelles' => 'Parcelles', 'travaux' => 'Travaux', 'statistiques' => 'Statistiques', 'notes' => 'Notes', 'fichiers' => 'Fichiers', 'historique' => 'Historique'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';

$donnees = [
    'titre' => $c['nom'], 'menu_actif' => 'clients', 'c' => $c, 'onglets' => $onglets, 'onglet' => $onglet,
    'types' => types_tva(), 'pays' => liste_pays(),
    'enAttente' => travaux_en_attente_client($id),
    'apercuFusion' => $c['nouveau'] ? apercu_fusion($id) : null,
    'fusionneDans' => $c['fusionne_dans_id'] ? client((int)$c['fusionne_dans_id']) : null,
];
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'client_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'notes') $donnees['notes'] = notes_de('client', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('client', $id);
if ($onglet === 'historique') $donnees['historique'] = historique_de('client', $id, 200);
if ($onglet === 'parcelles' && table_existe('parcelles')) {
    require_once MIA_RACINE . '/app/lib/parcelles.php';
    $donnees['parcelles'] = parcelles_du_client($id);
}
page('manager/client', $donnees);
