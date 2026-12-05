<?php
// Fiche 3 : liste des tracteurs.
require_once MIA_RACINE . '/app/lib/tracteurs.php';
exiger_manager();
exiger('tracteurs', 'consulter');
$q = trim((string)($_GET['q'] ?? ''));
$filtre = in_array($_GET['filtre'] ?? '', ['service', 'atelier', 'archives', 'tous'], true) ? $_GET['filtre'] : 'tous';
$tri = (string)($_GET['tri'] ?? 'nom');
$sens = ($_GET['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$donnees = ['q' => $q, 'filtre' => $filtre, 'tri' => $tri, 'sens' => $sens, 'tracteurs' => chercher_tracteurs($q, $filtre, $tri, $sens)];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('tracteurs', colonnes_export('tracteurs'), $donnees['tracteurs']); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/tracteurs_tableau', $donnees); exit; }
page('manager/tracteurs', $donnees + ['titre' => 'Tracteurs', 'menu_actif' => 'materiel']);
