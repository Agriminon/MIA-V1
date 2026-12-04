<?php
// Fiche 6 : liste du personnel.
require_once MIA_RACINE . '/app/lib/personnel.php';
exiger_manager();
exiger('personnel', 'consulter');
$q = trim((string)($_GET['q'] ?? ''));
$filtre = ($_GET['filtre'] ?? '') === 'archives' ? 'archives' : 'actifs';
$donnees = ['q' => $q, 'filtre' => $filtre, 'personnes' => chercher_personnel($q, $filtre)];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('personnel', colonnes_export('personnel'), $donnees['personnes']); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/personnel_tableau', $donnees); exit; }
page('manager/personnel', $donnees + ['titre' => 'Personnel', 'menu_actif' => 'personnel']);
