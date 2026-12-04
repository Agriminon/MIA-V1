<?php
// Fiches 7, 10, 11, 12 et 13 : reçoit un élément envoyé par le téléphone (travail, prestation, entretien, plein ou devis). Un numéro unique déjà reçu est ignoré.
require_once MIA_RACINE . '/app/lib/travaux.php';
if (!est_post()) json(['erreur' => 'methode'], 405);
$u = api_utilisateur();
$e = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($e)) json(['ok' => false, 'erreur' => 'Données illisibles.'], 400);
$type = $e['type'] ?? '';
if ($type === 'prestation') {   // fiche 10 : relevé d'heures
    require_once MIA_RACINE . '/app/lib/releves.php';
    $r = recevoir_releve($e, $u);
} elseif ($type === 'entretien' || $type === 'plein') {   // fiche 11
    require_once MIA_RACINE . '/app/lib/entretiens.php';
    $r = $type === 'entretien' ? recevoir_entretien($e, $u) : recevoir_plein($e, $u);
} elseif ($type === 'devis') {   // fiche 12
    require_once MIA_RACINE . '/app/lib/devis.php';
    $r = recevoir_devis($e, $u);
} elseif ($type === 'travail') {
    $r = recevoir_travail($e, $u);
} else {
    json(['ok' => false, 'erreur' => 'Type inconnu.'], 400);
}
// Fiche 13 : les phrases dictées sont gardées avec l'élément, pour le bureau.
if ($r['ok'] && !empty($e['dictees']) && table_existe('dictees')) {
    require_once MIA_RACINE . '/app/lib/ia.php';
    enregistrer_dictees($type, (string)($e['uuid'] ?? ''), $e['dictees'], $u);
}
json($r, $r['ok'] ? 200 : 422);
