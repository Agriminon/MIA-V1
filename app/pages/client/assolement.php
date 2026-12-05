<?php
// Fiche 18 : le client ajoute ou modifie un assolement de ses parcelles.
require_once MIA_RACINE . '/app/lib/acces_client.php';
exiger_client('parcelles_modifier');
$cid = mon_client_id();
$id = (int)($_GET['id'] ?? 0);
$a = $id ? assolement($id) : null;
if ($id && (!$a || (int)$a['client_id'] !== $cid || $a['archive_le'])) introuvable('Assolement introuvable.');
$v = $a ?? ['parcelle_ids' => []]; $erreurs = []; $avert = [];
if (est_post()) {
    verifier_csrf();
    $d = assolement_depuis_post();
    $d['client_id'] = $cid;   // valider_assolement refuse les parcelles d'un autre client
    $erreurs = valider_assolement($d);
    if (!$erreurs) {
        $nouvel = enregistrer_assolement($d, $a ? $id : null);
        $culture = (string)valeur('SELECT nom FROM types_cultures WHERE id = ?', [$d['type_culture_id']]);
        noter_par_client('assolement', $nouvel, $culture . ' du ' . date_fr($d['debut']) . ' au ' . date_fr($d['fin']) . ($a ? ' modifié' : ' ajouté'));
        flash('Assolement enregistré.');
        rediriger('espace', ['onglet' => 'parcelles']);
    }
    $v = $d;
}
page('client/assolement', ['titre' => 'Assolement', 'onglet_client' => 'parcelles', 'a' => $a, 'v' => $v, 'erreurs' => $erreurs,
    'cultures' => types_cultures(), 'parcelles' => parcelles_du_client($cid)]);
