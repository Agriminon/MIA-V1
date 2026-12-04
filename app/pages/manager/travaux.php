<?php
// Fiche 8 : listes « À valider », « Réalisés » et « Archivés ».
require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
exiger_manager();
$onglet = in_array($_GET['onglet'] ?? '', ['a_valider', 'realises', 'archives'], true) ? $_GET['onglet'] : 'a_valider';
exiger($onglet === 'realises' ? 'travaux_realises' : 'travaux_a_valider', 'consulter');

$date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? $_GET[$k] : null;
$filtres = [
    'onglet' => $onglet,
    'q' => trim((string)($_GET['q'] ?? '')),
    'ouvrier_id' => id_ou_null($_GET['ouvrier_id'] ?? null),
    'outil_id' => id_ou_null($_GET['outil_id'] ?? null),
    'client_id' => id_ou_null($_GET['client_id'] ?? null),
    'du' => $date('du'),
    'au' => $date('au'),
    'facturation' => $onglet === 'realises' ? (string)($_GET['facturation'] ?? '') : '',
];
// Réalisés : ce mois par défaut.
if ($onglet === 'realises' && !isset($_GET['du']) && !isset($_GET['au'])) {
    $filtres['du'] = date('Y-m-01');
    $filtres['au'] = date('Y-m-t');
}
$donnees = ['onglet' => $onglet, 'f' => $filtres, 'travaux' => chercher_travaux($filtres)];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('travaux', colonnes_export('travaux'), $donnees['travaux']); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/travaux_tableau', $donnees); exit; }
page('manager/travaux', $donnees + [
    'titre' => 'Travaux', 'menu_actif' => 'travaux', 'nb_a_valider' => nb_a_valider(),
    'ouvriers' => choix_ouvriers(null), 'outils' => choix_outils(null),
    'client_nom' => $filtres['client_id'] ? valeur('SELECT nom FROM clients WHERE id = ?', [$filtres['client_id']]) : null,
]);
