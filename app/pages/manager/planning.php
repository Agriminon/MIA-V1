<?php
// Fiche 15 : le planning du bureau (semaine ou jour, par ouvrier ou par tracteur).
require_once MIA_RACINE . '/app/lib/planning.php';
exiger_manager();
exiger('travaux_planifies', 'consulter');

$vue = ($_GET['vue'] ?? 'semaine') === 'jour' ? 'jour' : 'semaine';
$par = ($_GET['par'] ?? 'ouvrier') === 'tracteur' ? 'tracteur' : 'ouvrier';
$date = (string)($_GET['date'] ?? '');
if (!date_valide($date)) $date = date('Y-m-d');

if ($vue === 'jour') {
    $jours = [$date];
    $prec = date('Y-m-d', strtotime($date . ' -1 day')); $suiv = date('Y-m-d', strtotime($date . ' +1 day'));
} else {
    $lundi = lundi_de($date);
    $jours = [];
    for ($i = 0; $i < 7; $i++) $jours[] = date('Y-m-d', strtotime($lundi . " +$i days"));
    $prec = date('Y-m-d', strtotime($lundi . ' -7 days')); $suiv = date('Y-m-d', strtotime($lundi . ' +7 days'));
}
$chantiers = chantiers_periode($jours[0], end($jours));
// Le dimanche n'apparaît que s'il porte un chantier.
if ($vue === 'semaine' && !array_filter($chantiers, fn($c) => $c['date'] === $jours[6])) array_pop($jours);

$lignes = lignes_planning($par);
$connues = array_column($lignes, 'id');
$cases = [];
foreach ($chantiers as $c) {
    $cle = $par === 'tracteur' ? (int)$c['tracteur_id'] : (int)$c['ouvrier_id'];
    if (!in_array($cle, $connues, true)) {
        $lignes[] = $par === 'tracteur'
            ? ['id' => 0, 'nom' => 'Sans tracteur', 'couleur' => null, 'atelier' => false]
            : ['id' => $cle, 'nom' => trim($c['ouvrier_prenom'] . ' ' . $c['ouvrier_nom']), 'couleur' => $c['ouvrier_couleur'], 'atelier' => false];
        $connues[] = $cle;
    }
    $cases[$cle][$c['date']][] = $c;
}

page('manager/planning', [
    'titre' => 'Planning', 'menu_actif' => 'planning',
    'vue' => $vue, 'par' => $par, 'date' => $date, 'jours' => $jours, 'prec' => $prec, 'suiv' => $suiv,
    'lignes' => $lignes, 'cases' => $cases, 'conflits' => conflits_planning($chantiers),
    'charges' => array_map('charge_jour', $jours),
    'peutAjouter' => peut('travaux_planifies', 'ajouter'), 'peutModifier' => peut('travaux_planifies', 'modifier'),
    'commandes' => table_existe('commandes') ? (function () { require_once MIA_RACINE . '/app/lib/acces_client.php'; return commandes_a_planifier(); })() : [],
]);
