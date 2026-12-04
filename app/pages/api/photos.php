<?php
// Fiche 7 : reçoit une photo d'un travail déjà envoyé.
require_once MIA_RACINE . '/app/lib/travaux.php';
if (!est_post()) json(['erreur' => 'methode'], 405);
$u = api_utilisateur();
$r = recevoir_photo((string)($_POST['travail_uuid'] ?? ''), (string)($_POST['uuid'] ?? ''), $_FILES['photo'] ?? null, $u);
json($r, $r['ok'] ? 200 : 422);
