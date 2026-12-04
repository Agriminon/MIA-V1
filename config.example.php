<?php
// Copier ce fichier en config.local.php et remplir les valeurs.
// Ne jamais mettre config.local.php sur GitHub (il est ignoré).
return [
    'db_hote'   => 'localhost',
    'db_nom'    => 'mia',
    'db_user'   => 'mia',
    'db_mdp'    => '',           // à remplir sur le serveur uniquement
    'url_base'  => '',           // ex. '/test' si MIA est dans un sous-dossier
    'fuseau'    => 'Europe/Brussels',
    'debug'     => false,
    // Pour installer ou mettre à jour par le navigateur (index.php?p=installation) :
    // mettre ici une longue phrase secrète (16 caractères minimum), puis la vider après usage.
    'cle_installation' => '',
];
