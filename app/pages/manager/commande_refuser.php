<?php
// Fiche 18 : le bureau refuse la commande d'un client, avec un message qu'il verra dans son espace.
require_once MIA_RACINE . '/app/lib/acces_client.php';
exiger_manager();
exiger('travaux_planifies', 'ajouter');
if (!est_post()) rediriger('planning');
verifier_csrf();
$message = post_texte('message', 500);
if (!$message) { flash('Écrivez un message pour le client.', 'erreur'); rediriger('planning'); }
refuser_commande(post_entier('id') ?? 0, $message);
flash('Commande refusée. Le client verra votre message dans son espace.');
rediriger('planning');
