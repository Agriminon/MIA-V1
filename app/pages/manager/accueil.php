<?php
// Fiche 14 : accueil du Manager. Les blocs se rafraîchissent seuls toutes les 30 secondes.
require_once MIA_RACINE . '/app/lib/accueil.php';
exiger_manager();
$d = donnees_accueil();
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/accueil_blocs', $d); exit; }
page('manager/accueil', ['titre' => 'Accueil', 'menu_actif' => 'accueil'] + $d);
