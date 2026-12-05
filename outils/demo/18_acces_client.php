<?php
// Données de démo FICTIVES (fiche 18) : un accès client pour le premier client de démo, deux outils commandables.
require_once MIA_RACINE . '/app/lib/acces_client.php';
$cl = ligne('SELECT id, nom FROM clients WHERE archive_le IS NULL ORDER BY id LIMIT 1');
if ($cl && !valeur("SELECT COUNT(*) FROM utilisateurs WHERE role = 'client'")) {
    $mdp = mdp_hasard();
    inserer('utilisateurs', ['personne_id' => null, 'client_id' => (int)$cl['id'], 'identifiant' => 'demo.client', 'mot_de_passe_hash' => password_hash($mdp, PASSWORD_DEFAULT),
        'doit_changer_mdp' => 0, 'role' => 'client', 'actif' => 1, 'cree_le' => date('Y-m-d H:i:s')]);
    $comptes[] = ['demo.client', $mdp, 'client (' . $cl['nom'] . ')'];
    requete('UPDATE outils SET visible_client = 1 WHERE archive_le IS NULL ORDER BY id LIMIT 2');
}
