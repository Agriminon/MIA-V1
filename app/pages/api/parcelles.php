<?php
// Fiche 7 : parcelle « nouvelle » créée par un chauffeur.
require_once MIA_RACINE . '/app/lib/travaux.php';
if (!est_post()) json(['erreur' => 'methode'], 405);
api_utilisateur();
$d = json_decode((string)file_get_contents('php://input'), true);
$r = is_array($d) ? recevoir_parcelle_nouvelle($d) : ['ok' => false, 'erreur' => 'Données illisibles.'];
json($r, $r['ok'] ? 200 : 422);
