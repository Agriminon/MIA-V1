<?php
// Fiche 2 : liste des assolements.
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();
exiger('parcelles', 'consulter');

if (est_post()) {
    verifier_csrf();
    exiger('parcelles', 'supprimer');
    $aid = post_entier('assolement_id');
    if (($_POST['action'] ?? '') === 'archiver' && $aid) {
        requete('UPDATE assolements SET archive_le = NOW() WHERE id = ?', [$aid]);
        noter_historique('assolement', $aid, 'archivage');
        flash('Assolement archivé.');
    }
    rediriger('assolements', array_filter(['client_id' => $_GET['client_id'] ?? null, 'periode' => $_GET['periode'] ?? null]));
}

$clientId = (int)($_GET['client_id'] ?? 0) ?: null;
$periode = in_array($_GET['periode'] ?? '', ['en_cours', 'a_venir', 'passes', 'tous'], true) ? $_GET['periode'] : 'en_cours';
$where = ['a.archive_le IS NULL'];
$params = [];
if ($clientId) { $where[] = 'a.client_id = ?'; $params[] = $clientId; }
if ($periode === 'en_cours') $where[] = 'CURDATE() BETWEEN a.debut AND a.fin';
if ($periode === 'a_venir') $where[] = 'a.debut > CURDATE()';
if ($periode === 'passes') $where[] = 'a.fin < CURDATE()';
$assolements = lignes(
    "SELECT a.*, c.nom AS client_nom, tc.nom AS culture_nom, tc.couleur AS culture_couleur,
            COUNT(ap.parcelle_id) AS nb_parcelles, COALESCE(SUM(pa.surface_ha), 0) AS surface,
            GROUP_CONCAT(pa.nom ORDER BY pa.nom SEPARATOR ', ') AS parcelles_noms
     FROM assolements a JOIN clients c ON c.id = a.client_id JOIN types_cultures tc ON tc.id = a.type_culture_id
     LEFT JOIN assolements_parcelles ap ON ap.assolement_id = a.id LEFT JOIN parcelles pa ON pa.id = ap.parcelle_id
     WHERE " . implode(' AND ', $where) . "
     GROUP BY a.id ORDER BY c.nom, a.debut DESC LIMIT 500",
    $params
);
if (($_GET['format'] ?? '') === 'csv') { require_once MIA_RACINE . '/app/lib/exports.php'; exporter_csv('assolements', colonnes_export('assolements'), $assolements); }   // fiche 19
page('manager/assolements', [
    'titre' => 'Assolements', 'menu_actif' => 'clients', 'assolements' => $assolements, 'periode' => $periode,
    'clientId' => $clientId, 'clientNom' => $clientId ? valeur('SELECT nom FROM clients WHERE id = ?', [$clientId]) : '',
]);
