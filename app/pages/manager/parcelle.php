<?php
// Fiche 2 : fiche d'une parcelle et actions.
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();
exiger('parcelles', 'consulter');

$id = (int)($_GET['id'] ?? 0);
$pa = parcelle($id);
if (!$pa) introuvable('Parcelle introuvable.');

if (est_post()) {
    verifier_csrf();
    if (traiter_actions_communes('parcelle', $id, 'parcelles')) {
        rediriger('parcelle', ['id' => $id, 'onglet' => $_POST['onglet'] ?? 'infos']);
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'archiver') {
        exiger('parcelles', 'supprimer');
        requete('UPDATE parcelles SET archive_le = NOW() WHERE id = ?', [$id]);
        noter_historique('parcelle', $id, 'archivage');
        flash('Parcelle archivée.');
    } elseif ($action === 'desarchiver') {
        exiger('parcelles', 'supprimer');
        if (nom_parcelle_pris((int)$pa['client_id'], $pa['nom'], $id)) {
            flash('Une autre parcelle active de ce client porte déjà ce nom. Renommez-la d\'abord.', 'erreur');
        } else {
            requete('UPDATE parcelles SET archive_le = NULL WHERE id = ? AND fusionne_dans_id IS NULL', [$id]);
            noter_historique('parcelle', $id, 'desarchivage');
            flash('Parcelle désarchivée.');
        }
    } elseif ($action === 'verifie') {
        exiger('parcelles', 'modifier');
        requete('UPDATE parcelles SET nouveau = 0, verifie_par = ?, verifie_le = NOW() WHERE id = ?', [moi_id(), $id]);
        noter_historique('parcelle', $id, 'verification', 'nouveau', '1', '0');
        flash('Parcelle vérifiée.');
    } elseif ($action === 'fusionner') {
        exiger('parcelles', 'modifier');
        $bonId = post_entier('bonne_parcelle_id');
        $bonne = $bonId ? parcelle($bonId) : null;
        if (!$pa['nouveau'] || !$bonne || $bonne['archive_le'] || $bonId === $id || (int)$bonne['client_id'] !== (int)$pa['client_id']) {
            flash('Choisissez la bonne parcelle (active, du même client).', 'erreur');
        } else {
            fusionner_parcelle($id, $bonId);
            flash('Fusion faite vers « ' . $bonne['nom'] . ' ».');
            rediriger('parcelle', ['id' => $bonId]);
        }
    }
    rediriger('parcelle', ['id' => $id]);
}

$onglets = ['infos' => 'Infos', 'assolements' => 'Assolements', 'travaux' => 'Travaux', 'statistiques' => 'Statistiques', 'notes' => 'Notes', 'fichiers' => 'Fichiers', 'historique' => 'Historique'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';
$donnees = [
    'titre' => $pa['nom'], 'menu_actif' => 'clients', 'pa' => $pa, 'onglets' => $onglets, 'onglet' => $onglet,
    'cultureActuelle' => ligne('SELECT tc.nom, tc.couleur, a.fin FROM assolements a JOIN types_cultures tc ON tc.id = a.type_culture_id WHERE a.id = ' . sql_culture_a_date('?'), [$id]),
    'autres' => $pa['nouveau'] ? lignes('SELECT id, nom FROM parcelles WHERE client_id = ? AND id <> ? AND archive_le IS NULL ORDER BY nom', [$pa['client_id'], $id]) : [],
];
if ($onglet === 'assolements') {
    $donnees['assolements'] = lignes(
        'SELECT a.*, tc.nom AS culture_nom, tc.couleur AS culture_couleur FROM assolements a
         JOIN assolements_parcelles ap ON ap.assolement_id = a.id JOIN types_cultures tc ON tc.id = a.type_culture_id
         WHERE ap.parcelle_id = ? AND a.archive_le IS NULL ORDER BY a.debut DESC', [$id]);
}
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'parcelle_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'notes') $donnees['notes'] = notes_de('parcelle', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('parcelle', $id);
if ($onglet === 'historique') $donnees['historique'] = historique_de('parcelle', $id, 200);
page('manager/parcelle', $donnees);
