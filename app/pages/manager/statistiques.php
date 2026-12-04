<?php
// Fiche 19 (B) : export des statistiques d'une fiche, et écran « Heures par ouvrier ».
require_once MIA_RACINE . '/app/lib/statistiques.php';
require_once MIA_RACINE . '/app/lib/exports.php';
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();
$fiche = (string)($_GET['fiche'] ?? '');
if (isset(STATS_FICHES[$fiche])) {
    exiger(STATS_FICHES[$fiche][0], 'consulter');
    $id = (int)($_GET['id'] ?? 0);
    [$du, $au] = periode_stats();
    $h = fn($k) => fn($l) => nombre_fr((int)$l[$k] / 60);
    $cols = ['Mois' => 'mois', 'Travaux' => 'nb'];
    foreach (COLONNES_STATS as $k => $lib) $cols[$lib . ' (h)'] = $h($k);
    exporter_csv('statistiques ' . $fiche . ' ' . $id, $cols, statistiques_fiche($fiche, $id, $du, $au));
}
exiger('personnel', 'consulter');
[$periodes, $heures] = heures_par_ouvrier();
if (demande_export()) {
    $cols = ['Ouvrier' => 'nom'];
    foreach ($periodes as $k => [$lib]) { $cols[$lib . ' relevés (h)'] = fn($l) => nombre_fr($l[$k . '_releves'] / 60); $cols[$lib . ' travaux (h)'] = fn($l) => nombre_fr($l[$k . '_travaux'] / 60); }
    exporter_csv('heures par ouvrier', $cols, $heures);
}
page('manager/heures_ouvriers', ['titre' => 'Heures par ouvrier', 'menu_actif' => 'personnel', 'periodes' => $periodes, 'heures' => $heures]);
