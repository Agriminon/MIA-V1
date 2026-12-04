<?php
// Fiche 6 : Paramètres, Utilisateurs et droits (gérant seulement).
require_once MIA_RACINE . '/app/lib/personnel.php';
exiger_manager();
if (!est_gerant()) exiger('__gerant__');
page('manager/utilisateurs', ['titre' => 'Utilisateurs et droits', 'menu_actif' => 'parametres', 'utilisateurs' => utilisateurs_liste()]);
