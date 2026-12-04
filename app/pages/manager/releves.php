<?php
// Fiche 10 : relevés d'heures (À valider, Validés, Archivés).
require_once MIA_RACINE . '/app/lib/releves.php';
exiger_manager();
exiger('releves', 'consulter');
$onglet = in_array($_GET['onglet'] ?? '', ['a_valider', 'valides', 'archives'], true) ? $_GET['onglet'] : 'a_valider';
$date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? $_GET[$k] : null;
$f = ['onglet' => $onglet, 'ouvrier_id' => id_ou_null($_GET['ouvrier_id'] ?? null), 'type_id' => id_ou_null($_GET['type_id'] ?? null), 'du' => $date('du'), 'au' => $date('au')];
if ($onglet === 'valides' && !isset($_GET['du']) && !isset($_GET['au'])) { $f['du'] = date('Y-m-01'); $f['au'] = date('Y-m-t'); }
$releves = chercher_releves($f);
$donnees = ['onglet' => $onglet, 'f' => $f, 'releves' => $releves, 'totaux' => $onglet === 'valides' ? totaux_releves($releves) : []];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('releves', colonnes_export('releves'), $releves); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/releves_tableau', $donnees); exit; }
page('manager/releves', $donnees + ['titre' => "Relevés d'heures", 'menu_actif' => 'personnel', 'ouvriers' => choix_ouvriers(null), 'types' => types_releves(true)]);
