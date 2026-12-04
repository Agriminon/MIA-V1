<?php
// Fiche 3 : formulaire Nouveau tracteur / Modifier.
require_once MIA_RACINE . '/app/lib/tracteurs.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$t = $id ? tracteur($id) : null;
if ($id && !$t) introuvable('Tracteur introuvable.');
exiger('tracteurs', $t ? 'modifier' : 'ajouter');

$valeurs = $t ? $t + ['marque' => $t['marque_nom']] : ['genre' => 'tracteur', 'etat' => 'service', 'heures_dispo_jour' => 10];
$erreurs = [];
$avertissement = null;
if (est_post()) {
    verifier_csrf();
    $d = tracteur_depuis_post();
    $erreurs = valider_tracteur($d, $id ?: null);
    if (!$erreurs && empty($_POST['ignorer_compteur'])) $avertissement = avertissement_compteur($t, $d['compteur_h']);
    if (!$erreurs && !$avertissement) {
        $id = enregistrer_tracteur($d, $id ?: null);
        flash('Tracteur enregistré.');
        rediriger('tracteur', ['id' => $id]);
    }
    $valeurs = $d + ['marque' => $d['marque_nom']] + $valeurs;
}
$outils = table_existe('outils') ? array_column(lignes('SELECT id, nom FROM outils WHERE archive_le IS NULL ORDER BY nom'), 'nom', 'id') : [];
page('manager/tracteur_modifier', [
    'titre' => $t ? 'Modifier ' . $t['nom'] : 'Nouveau tracteur', 'menu_actif' => 'materiel',
    't' => $t, 'valeurs' => $valeurs, 'erreurs' => $erreurs, 'avertissement' => $avertissement, 'marques' => marques(), 'outils' => $outils,
]);
