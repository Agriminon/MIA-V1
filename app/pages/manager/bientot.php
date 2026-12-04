<?php
// Page d'attente pour les modules pas encore construits.
exiger_manager();
$p = (string)($_GET['p'] ?? '');
$noms = array_column(menu_manager(), 'titre', 'cle');
$noms['parametres'] = 'Paramètres';
$titre = $noms[$p] ?? 'Bientôt';
page('manager/bientot', ['titre' => $titre, 'menu_actif' => $p]);
