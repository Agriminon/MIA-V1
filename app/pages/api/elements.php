<?php
// Fiche 7 : reçoit un élément envoyé par le téléphone (travail). Un numéro unique déjà reçu est ignoré.
require_once MIA_RACINE . '/app/lib/travaux.php';
if (!est_post()) json(['erreur' => 'methode'], 405);
$u = api_utilisateur();
$e = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($e)) json(['ok' => false, 'erreur' => 'Données illisibles.'], 400);
if (($e['type'] ?? '') !== 'travail') json(['ok' => false, 'erreur' => 'Type inconnu.'], 400);
$r = recevoir_travail($e, $u);
json($r, $r['ok'] ? 200 : 422);
