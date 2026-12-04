<?php
// Fiche 14 : recherche de l'en-tête (clients, parcelles, travaux). En JSON pour la liste sous le champ, sinon une page.
require_once MIA_RACINE . '/app/lib/accueil.php';
exiger_manager();
$q = (string)($_GET['q'] ?? '');
if (($_GET['format'] ?? '') === 'json') { header('Cache-Control: no-store'); json(recherche_globale($q)); }
page('manager/recherche', ['titre' => 'Recherche', 'menu_actif' => 'accueil', 'q' => $q, 'res' => recherche_globale($q, 20)]);
