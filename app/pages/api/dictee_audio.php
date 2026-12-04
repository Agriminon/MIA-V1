<?php
// Fiche 13 : son enregistré sans réseau, envoyé au retour du réseau (cahier 4.6).
require_once MIA_RACINE . '/app/lib/ia.php';
if (!est_post()) json(['erreur' => 'methode'], 405);
$u = api_utilisateur();
$r = recevoir_dictee_audio((string)($_POST['type'] ?? ''), (string)($_POST['element_uuid'] ?? ''), (string)($_POST['uuid'] ?? ''), $_FILES['son'] ?? null, $u);
json($r, $r['ok'] ? 200 : 422);
