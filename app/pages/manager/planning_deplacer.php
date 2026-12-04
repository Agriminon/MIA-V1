<?php
// Fiche 15 : glisser-déposer d'un chantier dans le planning (réponse JSON).
require_once MIA_RACINE . '/app/lib/planning.php';
exiger_manager();
if (!est_post()) json(['ok' => false, 'erreur' => 'Méthode incorrecte.'], 405);
verifier_csrf();
if (!peut('travaux_planifies', 'modifier')) json(['ok' => false, 'erreur' => 'Vous ne pouvez pas modifier le planning.'], 403);
$par = ($_POST['par'] ?? '') === 'tracteur' ? 'tracteur' : 'ouvrier';
$ligne = (int)($_POST['ligne'] ?? 0);
$err = deplacer_chantier((int)($_POST['id'] ?? 0), (string)($_POST['date'] ?? ''), $par === 'ouvrier' && $ligne ? $ligne : null, $par === 'tracteur' && $ligne ? $ligne : null);
json($err ? ['ok' => false, 'erreur' => $err] : ['ok' => true], $err ? 422 : 200);
