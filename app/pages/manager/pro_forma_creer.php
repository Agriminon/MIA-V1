<?php
// Fiche 17 : cocher les travaux d'un client facturé et créer sa pro forma.
require_once MIA_RACINE . '/app/lib/proforma.php';
exiger_manager();
exiger('proforma', 'consulter');
$clientId = (int)($_GET['client'] ?? $_POST['client'] ?? 0);
$client = ligne('SELECT id, nom, localite FROM clients WHERE id = ?', [$clientId]);
if (!$client) introuvable('Client introuvable.');
if (est_post()) {
    verifier_csrf();
    exiger('proforma', 'ajouter');
    $r = creer_pro_forma($clientId, (array)($_POST['travaux'] ?? []));
    if (is_string($r)) { flash($r, 'erreur'); rediriger('pro-forma-creer', ['client' => $clientId]); }
    flash('Pro forma créée. Relisez les lignes avant de l\'envoyer.');
    rediriger('pro-forma', ['id' => $r]);
}
page('manager/pro_forma_creer', ['titre' => 'Pro forma ' . $client['nom'], 'menu_actif' => 'proforma', 'client' => $client, 'travaux' => travaux_a_facturer($clientId)]);
