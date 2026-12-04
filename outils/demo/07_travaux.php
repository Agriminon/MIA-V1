<?php
// Données de démo FICTIVES : quelques travaux envoyés par les chauffeurs (fiches 7 et 8), à valider au bureau.
require_once MIA_RACINE . '/app/lib/travaux.php';

$chauffeurs = lignes("SELECT u.id, u.personne_id FROM utilisateurs u WHERE u.role = 'chauffeur' ORDER BY u.id LIMIT 2");
$client = (int)valeur("SELECT id FROM clients WHERE nom = 'Ferme du Tilleul'");
$herse = outil_pour_formulaire((int)valeur("SELECT id FROM outils WHERE nom = 'Herse rotative 4 m'"));
$chargement = outil_pour_formulaire((int)valeur("SELECT id FROM outils WHERE nom = 'Chargement télescopique'"));
$parcelles = lignes('SELECT id, surface_ha FROM parcelles WHERE client_id = ? AND archive_le IS NULL ORDER BY nom LIMIT 2', [$client]);
$uuid = fn() => sprintf('%04x%04x-%04x-4%03x-%04x-%04x%04x%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xfff), mt_rand(0x8000, 0xbfff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));

if ($chauffeurs && $client && $herse && $chargement) {
    $hier = date('Y-m-d', strtotime('-1 day'));
    $ha = array_sum(array_map(fn($p) => (float)$p['surface_ha'], $parcelles));
    $options = fn($o) => array_map(fn($l) => ['liste_id' => $l['id'], 'valeur_id' => $l['valeurs'][0]['id'] ?? null], array_filter($o['listes'], fn($l) => $l['obligatoire']));
    $u = ligne('SELECT u.*, p.prenom FROM utilisateurs u JOIN personnel p ON p.id = u.personne_id WHERE u.id = ?', [$chauffeurs[0]['id']]);
    recevoir_travail([
        'uuid' => $uuid(), 'client_id' => $client, 'outil_id' => $herse['id'], 'date_debut' => "$hier 07:30", 'date_fin' => "$hier 10:15", 'pause_min' => 15,
        'quantites' => [['quantite_id' => $herse['quantites'][0]['id'], 'valeur' => $ha]], 'options' => $options($herse),
        'parcelles' => array_map(fn($p) => ['parcelle_id' => $p['id']], $parcelles), 'remarque' => 'Terre un peu humide au fond.',
    ], $u);
    recevoir_travail([
        'uuid' => $uuid(), 'client_id' => $client, 'outil_id' => $chargement['id'], 'date_debut' => "$hier 13:00", 'date_fin' => "$hier 14:30",
        'quantites' => array_map(fn($q) => ['quantite_id' => $q['id'], 'valeur' => 1.5], array_filter($chargement['quantites'], fn($q) => $q['obligatoire'])),
        'options' => $options($chargement),
    ], $u);
}
