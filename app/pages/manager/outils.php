<?php
// Fiche 4 : liste des outils.
require_once MIA_RACINE . '/app/lib/outils_lib.php';
exiger_manager();
exiger('outils', 'consulter');
$q = trim((string)($_GET['q'] ?? ''));
$filtre = ($_GET['filtre'] ?? '') === 'archives' ? 'archives' : 'actifs';
$tri = (string)($_GET['tri'] ?? 'nom');
$sens = ($_GET['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$donnees = ['q' => $q, 'filtre' => $filtre, 'tri' => $tri, 'sens' => $sens, 'outils' => chercher_outils($q, $filtre, $tri, $sens)];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('outils', colonnes_export('outils'), $donnees['outils']); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/outils_tableau', $donnees); exit; }
page('manager/outils', $donnees + ['titre' => 'Outils', 'menu_actif' => 'materiel']);
