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
    if (str_starts_with($action, 'acces_') && table_existe('acces_client_droits')) {   // fiche 18
        require_once MIA_RACINE . '/app/lib/acces_client.php';
        require_once MIA_RACINE . '/app/lib/personnel.php';
        exiger('clients', 'modifier');
        $u = acces_du_client($id);
        $retour = fn() => rediriger('client', ['id' => $id, 'onglet' => 'acces']);
        if ($action === 'acces_creer' && !$u) {
            $r = creer_acces_client($id, (string)($_POST['identifiant'] ?? ''), (string)($_POST['mdp'] ?? ''));
            if (is_array($r)) { flash(implode(' ', $r), 'erreur'); $retour(); }
            flash('Accès créé. Donnez l\'identifiant et le mot de passe provisoire au client : Mia lui demandera d\'en choisir un nouveau.');
        } elseif ($action === 'acces_mdp' && $u) {
            $mdp = (string)($_POST['mdp'] ?? '');
            if ($m = valider_mdp($mdp)) { flash($m, 'erreur'); $retour(); }
            requete('UPDATE utilisateurs SET mot_de_passe_hash = ?, doit_changer_mdp = 1, essais_rates = 0, bloque_jusqua = NULL WHERE id = ?', [password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
            noter_historique('client', $id, 'modification', 'Accès client', null, 'nouveau mot de passe provisoire');
            flash('Nouveau mot de passe provisoire enregistré.');
        } elseif (in_array($action, ['acces_desactiver', 'acces_activer'], true) && $u) {
            $actif = $action === 'acces_activer' ? 1 : 0;
            requete('UPDATE utilisateurs SET actif = ? WHERE id = ?', [$actif, $u['id']]);
            if (!$actif) requete('UPDATE appareils SET revoque_le = NOW() WHERE utilisateur_id = ? AND revoque_le IS NULL', [$u['id']]);
            noter_historique('client', $id, 'modification', 'Accès client', $actif ? 'désactivé' : 'actif', $actif ? 'actif' : 'désactivé');
            flash($actif ? 'Accès réactivé.' : 'Accès désactivé.');
        } elseif ($action === 'acces_droits') {
            enregistrer_droits_client($id, (array)($_POST['droits'] ?? []), !empty($_POST['defaut']));
            flash('Droits enregistrés.');
        }
        $retour();
    }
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
if (table_existe('acces_client_droits')) {   // fiche 18
    require_once MIA_RACINE . '/app/lib/acces_client.php';
    $onglets = array_slice($onglets, 0, 4, true) + ['acces' => 'Accès client'] + array_slice($onglets, 4, null, true);
    if (peut('parcelles')) requete('UPDATE acces_client_signalements SET vu_le = NOW() WHERE client_id = ? AND vu_le IS NULL', [$id]);
}
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';

$donnees = [
    'titre' => $c['nom'], 'menu_actif' => 'clients', 'c' => $c, 'onglets' => $onglets, 'onglet' => $onglet,
    'types' => types_tva(), 'pays' => liste_pays(),
    'enAttente' => travaux_en_attente_client($id),
    'apercuFusion' => $c['nouveau'] ? apercu_fusion($id) : null,
    'fusionneDans' => $c['fusionne_dans_id'] ? client((int)$c['fusionne_dans_id']) : null,
];
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'client_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'acces') {
    $donnees['acces'] = acces_du_client($id);
    $donnees['droitsClient'] = droits_client($id);
    $donnees['droitsPropres'] = droits_client_propres($id);
    $donnees['identifiantPropose'] = identifiant_propose($c['nom']);
}
if ($onglet === 'notes') $donnees['notes'] = notes_de('client', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('client', $id);
if ($onglet === 'historique') $donnees['historique'] = historique_de('client', $id, 200);
if ($onglet === 'parcelles' && table_existe('parcelles')) {
    require_once MIA_RACINE . '/app/lib/parcelles.php';
    $donnees['parcelles'] = parcelles_du_client($id);
}
page('manager/client', $donnees);
