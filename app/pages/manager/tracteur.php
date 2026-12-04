<?php
// Fiche 3 : fiche d'un tracteur et actions.
require_once MIA_RACINE . '/app/lib/tracteurs.php';
exiger_manager();
exiger('tracteurs', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$t = tracteur($id);
if (!$t) introuvable('Tracteur introuvable.');

if (est_post()) {
    verifier_csrf();
    if (traiter_actions_communes('tracteur', $id, 'tracteurs')) rediriger('tracteur', ['id' => $id, 'onglet' => $_POST['onglet'] ?? 'infos']);
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'etat') {
        exiger('tracteurs', 'modifier');
        $etat = $t['etat'] === 'atelier' ? 'service' : 'atelier';
        requete('UPDATE tracteurs SET etat = ? WHERE id = ?', [$etat, $id]);
        noter_historique('tracteur', $id, 'modification', 'etat', $t['etat'], $etat);
        flash($etat === 'atelier' ? 'Tracteur mis à l\'atelier.' : 'Tracteur remis en service.');
    } elseif ($action === 'archiver') {
        exiger('tracteurs', 'supprimer');
        requete('UPDATE tracteurs SET archive_le = NOW() WHERE id = ?', [$id]);
        noter_historique('tracteur', $id, 'archivage');
        flash('Tracteur archivé.');
    } elseif ($action === 'desarchiver') {
        exiger('tracteurs', 'supprimer');
        if (valeur('SELECT COUNT(*) FROM tracteurs WHERE nom = ? AND archive_le IS NULL AND id <> ?', [$t['nom'], $id])) {
            flash('Un tracteur actif porte déjà ce nom. Renommez-le d\'abord.', 'erreur');
        } else {
            requete('UPDATE tracteurs SET archive_le = NULL WHERE id = ?', [$id]);
            noter_historique('tracteur', $id, 'desarchivage');
            flash('Tracteur désarchivé.');
        }
    }
    rediriger('tracteur', ['id' => $id]);
}

$onglets = ['infos' => 'Infos', 'travaux' => 'Travaux', 'entretiens' => 'Entretiens et pleins', 'statistiques' => 'Statistiques', 'notes' => 'Notes', 'fichiers' => 'Fichiers', 'historique' => 'Historique'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';
$donnees = ['titre' => $t['nom'], 'menu_actif' => 'materiel', 't' => $t, 'onglets' => $onglets, 'onglet' => $onglet];
if ($onglet === 'infos' && table_existe('outils_prix_tracteurs')) {
    $donnees['prixSpeciaux'] = lignes('SELECT o.id, o.nom FROM outils_prix_tracteurs pt JOIN outils o ON o.id = pt.outil_id WHERE pt.tracteur_id = ? ORDER BY o.nom', [$id]);
}
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'tracteur_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'entretiens' && table_existe('plans_entretien')) {
    require_once MIA_RACINE . '/app/lib/entretiens.php';
    $donnees['entretiensMateriel'] = peut('entretiens') ? [
        'type' => 'tracteur', 'id' => $id, 'plans' => plans_de('tracteur', $id, true),
        'entretiens' => chercher_entretiens(['onglet' => 'tous', 'materiel' => ['tracteur', $id], 'limite' => 100]),
        'pleins' => peut('pleins') ? chercher_pleins(['onglet' => 'tous', 'tracteur_id' => $id, 'limite' => 50]) : [],
        'compteur' => valeur('SELECT compteur_h FROM tracteurs WHERE id = ?', [$id]),
    ] : null;
}
if ($onglet === 'notes') $donnees['notes'] = notes_de('tracteur', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('tracteur', $id);
if ($onglet === 'historique') $donnees['historique'] = historique_de('tracteur', $id, 200);
page('manager/tracteur', $donnees);
