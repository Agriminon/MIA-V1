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

    // Fiche 13 : intelligence artificielle (dictée, Discuter avec Mia).
    // Sans clé, Mia comprend quand même les mots simples (surnoms, nombres).
    'ia_cle'    => '',           // clé de l'API Claude (Anthropic), à remplir sur le serveur uniquement
    'ia_modele' => 'claude-opus-5-5',
    'ia_prix_entree' => 4,       // dollars par million de jetons envoyés (pour estimer le coût)
    'ia_prix_sortie' => 20,      // dollars par million de jetons reçus
];
