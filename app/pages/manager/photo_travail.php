<?php
// Fiche 8 : affiche une photo envoyée par le chauffeur (le dossier fichiers/ n'est pas accessible directement).
require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
exiger_manager();
$ph = ligne('SELECT ph.*, t.statut FROM travaux_photos ph JOIN travaux t ON t.id = ph.travail_id WHERE ph.id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$ph) introuvable('Photo introuvable.');
exiger($ph['statut'] === 'valide' ? 'travaux_realises' : 'travaux_a_valider', 'consulter');
$racine = realpath(MIA_RACINE . '/fichiers');
$chemin = realpath(MIA_RACINE . '/fichiers/' . $ph['chemin']);
if (!$chemin || !str_starts_with($chemin, $racine . DIRECTORY_SEPARATOR) || !is_file($chemin)) introuvable('Photo introuvable.');
$type = @getimagesize($chemin)['mime'] ?? 'application/octet-stream';
header('Content-Type: ' . (str_starts_with($type, 'image/') ? $type : 'application/octet-stream'));
header('Content-Length: ' . filesize($chemin));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($chemin);
