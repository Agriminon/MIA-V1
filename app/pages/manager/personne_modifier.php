<?php
// Fiche 6 : formulaire Nouvelle personne / Modifier.
require_once MIA_RACINE . '/app/lib/personnel.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$p = $id ? personne($id) : null;
if ($id && !$p) introuvable('Personne introuvable.');
exiger('personnel', $p ? 'modifier' : 'ajouter');
$valeurs = $p ?? ['couleur' => '#4A90D9'];
$erreurs = [];
if (est_post()) {
    verifier_csrf();
    $d = personne_depuis_post();
    $erreurs = valider_personne($d, $id ?: null);
    if (!$erreurs) {
        $id = enregistrer_personne($d, $id ?: null);
        flash('Fiche enregistrée.');
        rediriger('personne', ['id' => $id]);
    }
    $valeurs = $d + $valeurs;
}
page('manager/personne_modifier', ['titre' => $p ? 'Modifier ' . $p['prenom'] . ' ' . $p['nom'] : 'Nouvelle personne', 'menu_actif' => 'personnel', 'p' => $p, 'valeurs' => $valeurs, 'erreurs' => $erreurs]);
