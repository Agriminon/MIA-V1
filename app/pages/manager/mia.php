<?php
// Fiche 13 : « Demander à Mia » depuis le bureau, avec les droits de la personne connectée.
require_once MIA_RACINE . '/app/lib/ia.php';
exiger_manager();
$u = moi();
if (est_post()) {
    verifier_csrf();
    $r = discuter((string)($_POST['question'] ?? ''), $u, 'bureau');
    if (!$r['ok']) flash($r['erreur'], 'erreur');
    rediriger('mia');
}
page('manager/mia', ['titre' => 'Demander à Mia', 'menu_actif' => 'accueil', 'branche' => FournisseurIA::branche(),
    'messages' => messages_conversation(conversation_du_jour((int)$u['id'], 'bureau', false))]);
