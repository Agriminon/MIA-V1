<?php
// Fiche 12 : liste des devis (reçus des chauffeurs, brouillons, envoyés, acceptés, refusés).
require_once MIA_RACINE . '/app/lib/devis.php';
exiger_manager();
exiger('devis', 'consulter');
$statut = (string)($_GET['statut'] ?? '');
if (!isset(STATUTS_DEVIS[$statut]) && $statut !== 'archives') $statut = '';
$f = ['statut' => $statut, 'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60)];
$donnees = ['f' => $f, 'devis' => chercher_devis($f)];
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/devis_tableau', $donnees); exit; }
page('manager/devis_liste', $donnees + ['titre' => 'Devis', 'menu_actif' => 'proforma', 'nb_recus' => nb_devis_recus()]);
