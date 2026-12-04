<?php
// Fiche 1 : liste des clients.
require_once MIA_RACINE . '/app/lib/clients.php';
exiger_manager();
exiger('clients', 'consulter');

$q = trim((string)($_GET['q'] ?? ''));
$filtre = in_array($_GET['filtre'] ?? '', ['actifs', 'nouveaux', 'archives'], true) ? $_GET['filtre'] : 'actifs';
$tri = (string)($_GET['tri'] ?? 'nom');
$sens = ($_GET['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$clients = chercher_clients($q, $filtre, $tri, $sens);
$nbNouveaux = (int)valeur('SELECT COUNT(*) FROM clients WHERE nouveau = 1 AND archive_le IS NULL');

$donnees = compact('q', 'filtre', 'tri', 'sens', 'clients', 'nbNouveaux');
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('clients', colonnes_export('clients'), $clients); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) {
    echo rendre('manager/clients_tableau', $donnees);
    exit;
}
page('manager/clients', $donnees + ['titre' => 'Clients', 'menu_actif' => 'clients']);
