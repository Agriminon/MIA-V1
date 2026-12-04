<?php
// Fiche 2 : formulaire Nouvelle parcelle / Modifier.
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();

$id = (int)($_GET['id'] ?? 0);
$pa = $id ? parcelle($id) : null;
if ($id && !$pa) introuvable('Parcelle introuvable.');
exiger('parcelles', $pa ? 'modifier' : 'ajouter');

$valeurs = $pa ?? ['client_id' => (int)($_GET['client_id'] ?? 0) ?: null];
if (!$pa && $valeurs['client_id']) $valeurs['client_nom'] = valeur('SELECT nom FROM clients WHERE id = ?', [$valeurs['client_id']]);
$erreurs = [];
$demanderConfirmationClient = false;

if (est_post()) {
    verifier_csrf();
    $d = parcelle_depuis_post();
    $erreurs = valider_parcelle($d, $id ?: null);
    $changeClient = $pa && (int)$pa['client_id'] !== (int)$d['client_id'];
    if (!$erreurs && $changeClient && empty($_POST['confirmer_client'])) {
        $demanderConfirmationClient = true;
    } elseif (!$erreurs) {
        if ($pa) {
            modifier_parcelle($id, $d);
            flash($changeClient ? 'Parcelle passée au nouveau client. Les anciens travaux restent chez l\'ancien client.' : 'Parcelle enregistrée.');
        } else {
            $id = creer_parcelle($d);
            flash('Parcelle créée.');
        }
        rediriger('parcelle', ['id' => $id]);
    }
    $valeurs = $d + $valeurs;
    $valeurs['client_nom'] = $d['client_id'] ? valeur('SELECT nom FROM clients WHERE id = ?', [$d['client_id']]) : '';
}

page('manager/parcelle_modifier', [
    'titre' => $pa ? 'Modifier ' . $pa['nom'] : 'Nouvelle parcelle', 'menu_actif' => 'clients',
    'pa' => $pa, 'valeurs' => $valeurs, 'erreurs' => $erreurs, 'demanderConfirmationClient' => $demanderConfirmationClient,
]);
