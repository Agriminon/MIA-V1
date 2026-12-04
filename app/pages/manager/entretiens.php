<?php
// Fiche 11 : entretiens (À valider, À faire, Réalisés, Archivés).
require_once MIA_RACINE . '/app/lib/entretiens.php';
exiger_manager();
exiger('entretiens', 'consulter');
$onglets = ['a_valider' => 'À valider', 'a_faire' => 'À faire', 'realises' => 'Réalisés', 'archives' => 'Archivés'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : (nb_entretiens_a_valider() ? 'a_valider' : 'a_faire');
$date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? $_GET[$k] : null;
$f = ['onglet' => $onglet, 'materiel' => lire_materiel((string)($_GET['materiel'] ?? '')), 'type_id' => id_ou_null($_GET['type_id'] ?? null), 'du' => $date('du'), 'au' => $date('au')];
$donnees = ['onglet' => $onglet, 'onglets' => $onglets, 'f' => $f, 'materiel' => (string)($_GET['materiel'] ?? ''),
    'entretiens' => $onglet === 'a_faire' ? [] : chercher_entretiens($f),
    'a_faire' => $onglet === 'a_faire' ? entretiens_a_faire(empty($_GET['tous'])) : [], 'tous' => !empty($_GET['tous'])];
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/entretiens_tableau', $donnees); exit; }
page('manager/entretiens', $donnees + ['titre' => 'Entretiens', 'menu_actif' => 'materiel', 'choix' => choix_materiel(), 'types' => types_entretien(true), 'nb' => nb_entretiens_a_valider()]);
