<?php
// Fiche 4 : formulaire Infos d'un outil (nouveau ou modifier).
require_once MIA_RACINE . '/app/lib/outils_lib.php';
require_once MIA_RACINE . '/app/lib/tracteurs.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$o = $id ? outil($id) : null;
if ($id && !$o) introuvable('Outil introuvable.');
exiger('outils', $o ? 'modifier' : 'ajouter');

$valeurs = $o ? $o + ['marque' => $o['marque_nom']] : [
    'tva_reelle' => (float)parametre('tva_reelle_defaut', '6'),
    'tva_forfait' => (float)parametre('tva_forfait_defaut', '6'),
];
$erreurs = [];
if (est_post()) {
    verifier_csrf();
    $d = outil_depuis_post();
    $erreurs = valider_outil($d, $id ?: null);
    if (!$erreurs) {
        $nouveau = !$id;
        $id = enregistrer_outil($d, $id ?: null);
        flash($nouveau ? 'Outil créé. Réglez maintenant ses quantités.' : 'Outil enregistré.');
        rediriger('outil', ['id' => $id, 'onglet' => $nouveau && !$d['stats_seulement'] ? 'quantites' : 'infos']);
    }
    $valeurs = $d + ['marque' => $d['marque_nom']] + $valeurs;
}
foreach (['tva_reelle', 'tva_forfait'] as $k) {
    if (isset($valeurs[$k]) && $valeurs[$k] !== null) $valeurs[$k] = number_format((float)$valeurs[$k], 1, '.', '');
}
page('manager/outil_modifier', [
    'titre' => $o ? 'Modifier ' . $o['nom'] : 'Nouvel outil', 'menu_actif' => 'materiel',
    'o' => $o, 'valeurs' => $valeurs, 'erreurs' => $erreurs, 'marques' => marques(),
]);
