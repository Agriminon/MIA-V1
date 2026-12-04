<?php
// Fiche 1 : formulaire Nouveau client / Modifier.
require_once MIA_RACINE . '/app/lib/clients.php';
exiger_manager();

$id = (int)($_GET['id'] ?? 0);
$c = $id ? client($id) : null;
if ($id && !$c) introuvable('Client introuvable.');
exiger('clients', $c ? 'modifier' : 'ajouter');

$valeurs = $c ?? ['pays' => 'BE', 'type_tva' => 'reelle', 'remise_defaut' => 0];
$erreurs = [];
$doublons = [];

if (est_post()) {
    verifier_csrf();
    $d = client_depuis_post();
    $erreurs = valider_client($d, $id ?: null);
    $identiteChangee = !$c || normaliser($c['nom']) !== normaliser($d['nom']) || (string)$c['numero_tva'] !== (string)$d['numero_tva'];
    if (!$erreurs && $identiteChangee && empty($_POST['ignorer_doublons'])) {
        $doublons = doublons_possibles($d, $id ?: null);
    }
    if (!$erreurs && !$doublons) {
        if ($c) {
            modifier_client($id, $d);
            flash('Client enregistré.');
        } else {
            $id = creer_client($d);
            flash('Client créé.');
        }
        rediriger('client', ['id' => $id]);
    }
    $valeurs = $d + $valeurs;
    if (!empty($d['client_facture_id'])) {
        $valeurs['client_facture_nom'] = valeur('SELECT nom FROM clients WHERE id = ?', [$d['client_facture_id']]);
    }
}

page('manager/client_modifier', [
    'titre' => $c ? 'Modifier ' . $c['nom'] : 'Nouveau client',
    'menu_actif' => 'clients', 'c' => $c, 'valeurs' => $valeurs, 'erreurs' => $erreurs, 'doublons' => $doublons,
    'types' => types_tva(), 'typesAvecNumero' => types_tva_avec_numero(), 'pays' => liste_pays(),
]);
