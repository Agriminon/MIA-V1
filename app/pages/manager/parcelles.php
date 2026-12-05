<?php
// Fiche 2 : liste des parcelles.
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();
exiger('parcelles', 'consulter');

$q = trim((string)($_GET['q'] ?? ''));
$filtres = [
    'statut' => in_array($_GET['statut'] ?? '', ['actives', 'nouvelles', 'archivees'], true) ? $_GET['statut'] : 'actives',
    'client_id' => (int)($_GET['client_id'] ?? 0) ?: null,
    'culture_id' => (int)($_GET['culture_id'] ?? 0) ?: null,
];
$tri = (string)($_GET['tri'] ?? 'client');
$sens = ($_GET['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$parcelles = chercher_parcelles($q, $filtres, $tri, $sens);
$donnees = [
    'q' => $q, 'filtres' => $filtres, 'tri' => $tri, 'sens' => $sens, 'parcelles' => $parcelles,
    'cultures' => array_column(types_cultures(), 'nom', 'id'),
    'clientNom' => $filtres['client_id'] ? valeur('SELECT nom FROM clients WHERE id = ?', [$filtres['client_id']]) : '',
    'nbNouvelles' => (int)valeur('SELECT COUNT(*) FROM parcelles WHERE nouveau = 1 AND archive_le IS NULL'),
];
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('parcelles', colonnes_export('parcelles'), $parcelles); }   // fiche 19
if (!empty($_SERVER['HTTP_X_PARTIEL'])) {
    echo rendre('manager/parcelles_tableau', $donnees);
    exit;
}
page('manager/parcelles', $donnees + ['titre' => 'Parcelles', 'menu_actif' => 'clients']);
