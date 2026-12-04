<?php
// Fiche 4 : fiche d'un outil (onglets Infos, Quantités, Options, Prix spéciaux…) et actions.
require_once MIA_RACINE . '/app/lib/outils_lib.php';
exiger_manager();
exiger('outils', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$o = outil($id);
if (!$o) introuvable('Outil introuvable.');
$erreurs = [];
$avertissements = [];
$onglets = ['infos' => 'Infos', 'quantites' => 'Quantités', 'options' => 'Options', 'prix' => 'Prix spéciaux', 'entretiens' => 'Entretiens', 'travaux' => 'Travaux', 'statistiques' => 'Statistiques', 'notes' => 'Notes', 'fichiers' => 'Fichiers', 'historique' => 'Historique'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';

if (est_post()) {
    verifier_csrf();
    if (traiter_actions_communes('outil', $id, 'outils')) rediriger('outil', ['id' => $id, 'onglet' => $onglet]);
    $action = (string)($_POST['action'] ?? '');
    switch ($action) {
        case 'quantites':
            exiger('outils', 'modifier');
            [$lignesQ, $erreurs, $avertissements] = quantites_depuis_post($id, (bool)$o['stats_seulement']);
            if (!$erreurs && (!$avertissements || !empty($_POST['confirmer']))) {
                enregistrer_quantites($id, $lignesQ);
                flash('Quantités enregistrées.');
                rediriger('outil', ['id' => $id, 'onglet' => 'quantites']);
            }
            break;
        case 'liste':
            exiger('outils', 'modifier');
            $pos = (int)($_POST['position'] ?? 0);
            if (in_array($pos, [1, 2], true)) {
                $erreurs = enregistrer_liste($id, $pos, (array)($_POST['liste'] ?? []));
                if (!$erreurs) {
                    flash('Options enregistrées.');
                    rediriger('outil', ['id' => $id, 'onglet' => 'options']);
                }
            }
            break;
        case 'prix_client':
        case 'prix_tracteur':
            if (!peut('prix', 'modifier') && !peut('outils', 'modifier')) exiger('prix', 'modifier');
            $cible = $action === 'prix_client' ? post_entier('client_id') : post_entier('tracteur_id');
            $qid = post_entier('quantite_id');
            $sup = lire_nombre($_POST['supplement'] ?? '');
            $table = $action === 'prix_client' ? 'outils_prix_clients' : 'outils_prix_tracteurs';
            $col = $action === 'prix_client' ? 'client_id' : 'tracteur_id';
            if (!$cible || !$qid || $sup === null || !valeur('SELECT COUNT(*) FROM outils_quantites WHERE id = ? AND outil_id = ? AND archive_le IS NULL', [$qid, $id])) {
                flash('Choisissez ' . ($action === 'prix_client' ? 'un client' : 'un tracteur') . ', une quantité et un supplément.', 'erreur');
            } else {
                requete("INSERT INTO $table (outil_id, $col, quantite_id, supplement) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE supplement = VALUES(supplement)", [$id, $cible, $qid, $sup]);
                noter_historique('outil', $id, 'modification', $action, null, "$col=$cible quantite=$qid supplement=$sup");
                flash('Prix spécial enregistré.');
            }
            rediriger('outil', ['id' => $id, 'onglet' => 'prix']);
        case 'retirer_prix_client':
        case 'retirer_prix_tracteur':
            if (!peut('prix', 'modifier') && !peut('outils', 'modifier')) exiger('prix', 'modifier');
            $table = $action === 'retirer_prix_client' ? 'outils_prix_clients' : 'outils_prix_tracteurs';
            $pid = post_entier('prix_id');
            $avant = ligne("SELECT * FROM $table WHERE id = ? AND outil_id = ?", [$pid, $id]);
            if ($avant) {
                requete("DELETE FROM $table WHERE id = ?", [$pid]);
                noter_historique('outil', $id, 'suppression', $action, json_encode($avant), null);
                flash('Prix spécial retiré.');
            }
            rediriger('outil', ['id' => $id, 'onglet' => 'prix']);
        case 'dupliquer':
            exiger('outils', 'ajouter');
            $nouvel = dupliquer_outil($id);
            flash('Outil dupliqué. Pensez à le renommer.');
            rediriger('outil', ['id' => $nouvel]);
        case 'archiver':
            exiger('outils', 'supprimer');
            requete('UPDATE outils SET archive_le = NOW() WHERE id = ?', [$id]);
            noter_historique('outil', $id, 'archivage');
            flash('Outil archivé.');
            rediriger('outil', ['id' => $id]);
        case 'desarchiver':
            exiger('outils', 'supprimer');
            if (valeur('SELECT COUNT(*) FROM outils WHERE nom = ? AND archive_le IS NULL AND id <> ?', [$o['nom'], $id])) {
                flash('Un outil actif porte déjà ce nom. Renommez-le d\'abord.', 'erreur');
            } else {
                requete('UPDATE outils SET archive_le = NULL WHERE id = ?', [$id]);
                noter_historique('outil', $id, 'desarchivage');
                flash('Outil désarchivé.');
            }
            rediriger('outil', ['id' => $id]);
    }
}

$donnees = [
    'titre' => $o['nom'], 'menu_actif' => 'materiel', 'o' => $o, 'onglets' => $onglets, 'onglet' => $onglet,
    'erreurs' => $erreurs, 'avertissements' => $avertissements,
    'apercu' => outil_pour_formulaire($id), 'quantites' => quantites_outil($id),
];
if ($onglet === 'quantites') {
    $donnees['quantitesParPosition'] = array_column(quantites_outil($id), null, 'position');
    $donnees['unites'] = unites();
}
if ($onglet === 'options') $donnees['listes'] = array_column(listes_outil($id), null, 'position');
if ($onglet === 'prix') {
    $donnees['prixClients'] = prix_speciaux_clients($id);
    $donnees['prixTracteurs'] = prix_speciaux_tracteurs($id);
    $donnees['tracteurs'] = array_column(lignes('SELECT id, nom FROM tracteurs WHERE archive_le IS NULL ORDER BY nom'), 'nom', 'id');
}
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'outil_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'entretiens' && table_existe('plans_entretien')) {
    require_once MIA_RACINE . '/app/lib/entretiens.php';
    $donnees['entretiensMateriel'] = peut('entretiens') ? [
        'type' => 'outil', 'id' => $id, 'plans' => plans_de('outil', $id, true),
        'entretiens' => chercher_entretiens(['onglet' => 'tous', 'materiel' => ['outil', $id], 'limite' => 100]),
        'pleins' => [],
        'compteur' => null,
    ] : null;
}
if ($onglet === 'notes') $donnees['notes'] = notes_de('outil', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('outil', $id);
if ($onglet === 'historique') $donnees['historique'] = historique_de('outil', $id, 300);
page('manager/outil', $donnees);
