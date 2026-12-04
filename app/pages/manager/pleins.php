<?php
// Fiche 11 : pleins de carburant (À valider, Tous, Archivés), consommation et litres par citerne.
require_once MIA_RACINE . '/app/lib/entretiens.php';
exiger_manager();
exiger('pleins', 'consulter');
$onglets = ['a_valider' => 'À valider', 'tous' => 'Tous', 'archives' => 'Archivés'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : (nb_pleins_a_valider() ? 'a_valider' : 'tous');
$date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? $_GET[$k] : null;
$f = ['onglet' => $onglet, 'tracteur_id' => id_ou_null($_GET['tracteur_id'] ?? null), 'citerne_id' => id_ou_null($_GET['citerne_id'] ?? null), 'du' => $date('du'), 'au' => $date('au')];
if ($onglet === 'tous' && !isset($_GET['du']) && !isset($_GET['au'])) $f['du'] = date('Y-m-01', strtotime('-11 months'));
$pleins = chercher_pleins($f);
$donnees = ['onglet' => $onglet, 'onglets' => $onglets, 'f' => $f, 'pleins' => $pleins, 'totaux' => $onglet === 'tous' ? totaux_pleins($pleins) : []];
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/pleins_tableau', $donnees); exit; }
page('manager/pleins', $donnees + ['titre' => 'Pleins', 'menu_actif' => 'materiel', 'tracteurs' => choix_tracteurs(null), 'citernes' => citernes(true), 'nb' => nb_pleins_a_valider()]);
