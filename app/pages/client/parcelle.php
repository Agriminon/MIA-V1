<?php
// Fiche 18 : le client ajoute ou modifie une de ses parcelles. Le bureau est prévenu (règle 3).
require_once MIA_RACINE . '/app/lib/acces_client.php';
exiger_client('parcelles_modifier');
$cid = mon_client_id();
$id = (int)($_GET['id'] ?? 0);
$p = $id ? parcelle_du_client($id, $cid) : null;
if ($id && (!$p || $p['archive_le'])) introuvable('Parcelle introuvable.');
$v = $p ?? []; $erreurs = [];
if (est_post()) {
    verifier_csrf();
    $_POST['client_id'] = (string)$cid;   // jamais un autre client, quoi que le formulaire envoie
    $d = parcelle_depuis_post();
    $d['client_id'] = $cid;
    $erreurs = valider_parcelle($d, $p ? $id : null);
    if (!$erreurs) {
        if ($p) {
            modifier_parcelle($id, $d);
            noter_par_client('parcelle', $id, '« ' . $d['nom'] . ' » modifiée (' . nombre_fr($d['surface_ha']) . ' ha)');
        } else {
            $id = creer_parcelle($d, true);
            noter_par_client('parcelle', $id, '« ' . $d['nom'] . ' » ajoutée (' . nombre_fr($d['surface_ha']) . ' ha)');
        }
        flash('Parcelle enregistrée.');
        rediriger('espace', ['onglet' => 'parcelles']);
    }
    $v = $d;
}
page('client/parcelle', ['titre' => $p ? $p['nom'] : 'Nouvelle parcelle', 'onglet_client' => 'parcelles', 'p' => $p, 'v' => $v, 'erreurs' => $erreurs]);
