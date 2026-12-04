<?php
// Fiche 14 : tout l'accueil en un seul appel (compteurs, 5 derniers travaux à valider, alertes, charge des 6 jours).
require_once MIA_RACINE . '/app/lib/accueil.php';
exiger_manager();
header('Cache-Control: no-store');
$d = donnees_accueil();
json(['compteurs' => array_map(fn($c) => ['titre' => $c['titre'], 'nb' => $c['nb']], $d['compteurs']), 'travaux' => $d['travaux'],
    'alertes' => array_map(fn($a) => ['couleur' => $a['couleur'], 'texte' => $a['gras'] . $a['texte']], $d['alertes']), 'charges' => $d['charges']]);
