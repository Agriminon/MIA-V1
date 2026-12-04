<?php
// Accueil du Manager. La version complète (compteurs, À surveiller, charge) arrive avec la fiche 14.
exiger_manager();
page('manager/accueil', ['titre' => 'Accueil', 'menu_actif' => 'accueil']);
