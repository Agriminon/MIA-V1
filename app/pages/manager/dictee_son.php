<?php
// Fiche 13 : écouter un son dicté sans réseau (le dossier fichiers/ n'est pas accessible directement).
require_once MIA_RACINE . '/app/lib/ia.php';
exiger_manager();
$d = ligne('SELECT * FROM dictees WHERE id = ? AND audio_chemin IS NOT NULL', [(int)($_GET['id'] ?? 0)]);
if (!$d) introuvable('Son introuvable.');
$modules = ['travail' => 'travaux_a_valider', 'prestation' => 'releves', 'entretien' => 'entretiens', 'plein' => 'pleins', 'devis' => 'devis'];
$module = $modules[$d['element_type']];
if ($d['element_type'] === 'travail' && !peut('travaux_a_valider') && peut('travaux_realises')) $module = 'travaux_realises';
exiger($module, 'consulter');
$chemin = realpath(MIA_RACINE . '/fichiers/' . $d['audio_chemin']);
if (!$chemin || !str_starts_with($chemin, realpath(MIA_RACINE . '/fichiers') . DIRECTORY_SEPARATOR) || !is_file($chemin)) introuvable('Son introuvable.');
header('Content-Type: ' . ((new finfo(FILEINFO_MIME_TYPE))->file($chemin) ?: 'application/octet-stream'));
header('Content-Length: ' . filesize($chemin));
header('X-Content-Type-Options: nosniff');
readfile($chemin);
