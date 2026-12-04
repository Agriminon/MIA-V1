<?php
// Fiche 19 (C) : « Exporter la carte » : fichier KML pour Google My Maps, et la liste des parcelles sans contour.
require_once MIA_RACINE . '/app/lib/carte.php';
exiger_manager();
exiger('parcelles', 'consulter');
$clientId = (int)($_GET['client_id'] ?? 0) ?: null;
$client = $clientId ? ligne('SELECT id, nom FROM clients WHERE id = ?', [$clientId]) : null;
if ($clientId && !$client) introuvable('Client introuvable.');
$avec = parcelles_carte($clientId, true);
$groupes = groupes_carte($avec);
$fichier = isset($_GET['fichier']) ? (int)$_GET['fichier'] : null;
if ($fichier !== null) {
    if (!isset($groupes[$fichier])) introuvable('Fichier introuvable.');
    $g = $groupes[$fichier];
    $nom = $client ? 'parcelles-' . normaliser($client['nom']) : 'parcelles-' . normaliser(mb_substr($g[0]['client_nom'], 0, 1)) . '-' . normaliser(mb_substr(end($g)['client_nom'], 0, 1));
    $nom = preg_replace('/[^a-z0-9-]+/', '-', $nom);
    noter_historique('export', 0, 'export', 'carte des parcelles', null, count($g) . ' parcelle(s)' . ($client ? ', ' . $client['nom'] : ''));
    header('Content-Type: application/vnd.google-earth.kml+xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nom . '.kml"');
    echo kml($g, $client ? 'Parcelles ' . $client['nom'] : 'Parcelles Agri Minon');
    exit;
}
page('manager/carte_kml', ['titre' => 'Carte des parcelles', 'menu_actif' => 'clients', 'client' => $client, 'groupes' => $groupes, 'nbAvec' => count($avec),
    'sans' => parcelles_carte($clientId, false)]);
