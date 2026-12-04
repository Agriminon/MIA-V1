<?php
// Paramètres : les listes qui alimentent MIA (cultures, et plus tard le reste).
exiger_manager();
exiger('parametres', 'consulter');
page('manager/parametres', ['titre' => 'Paramètres', 'menu_actif' => 'parametres']);
