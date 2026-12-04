<?php
// Fiche 2 : formulaire d'assolement (client, culture, début, fin, parcelles cochées).
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();

$id = (int)($_GET['id'] ?? 0);
$a = $id ? assolement($id) : null;
if ($id && !$a) introuvable('Assolement introuvable.');
exiger('parcelles', $a ? 'modifier' : 'ajouter');

$valeurs = $a ?? [
    'client_id' => (int)($_GET['client_id'] ?? 0) ?: null,
    'parcelle_ids' => array_map('intval', (array)($_GET['parcelles'] ?? [])),
    'debut' => date('Y-m-d'),
    'fin' => date('Y-m-d', strtotime('+1 year -1 day')),
];
$erreurs = [];
$avertissements = [];

if (est_post()) {
    verifier_csrf();
    $d = assolement_depuis_post();
    $erreurs = valider_assolement($d);
    if (!$erreurs && empty($_POST['ignorer_chevauchements'])) {
        $avertissements = chevauchements($d, $id ?: null);
    }
    if (!$erreurs && !$avertissements) {
        $nouvelId = enregistrer_assolement($d, $id ?: null);
        flash('Assolement enregistré.');
        rediriger('client', ['id' => $d['client_id'], 'onglet' => 'parcelles']);
    }
    $valeurs = $d + $valeurs;
}
$clientId = (int)($valeurs['client_id'] ?? 0);

page('manager/assolement_modifier', [
    'titre' => $a ? 'Modifier l\'assolement' : 'Nouvel assolement', 'menu_actif' => 'clients',
    'a' => $a, 'valeurs' => $valeurs, 'erreurs' => $erreurs, 'avertissements' => $avertissements,
    'cultures' => array_column(types_cultures(), 'nom', 'id'),
    'clientNom' => $clientId ? valeur('SELECT nom FROM clients WHERE id = ?', [$clientId]) : '',
    'parcellesClient' => $clientId ? parcelles_du_client($clientId) : [],
]);
