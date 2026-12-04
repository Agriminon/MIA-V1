<?php
// Recherche rapide de clients (pour les listes de choix). Répond en JSON.
require_once MIA_RACINE . '/app/lib/clients.php';
exiger_connexion();
if (!peut('clients', 'consulter') && moi()['role'] !== 'chauffeur') json([], 403);
$q = trim((string)($_GET['q'] ?? ''));
$res = [];
foreach (chercher_clients($q, 'actifs', 'nom', 'asc', 30) as $c) {
    // Le chauffeur ne voit que le nom et la localité (jamais la facturation).
    $res[] = ['id' => (int)$c['id'], 'nom' => $c['nom'], 'localite' => $c['localite'], 'nouveau' => (bool)$c['nouveau']];
}
json($res);
