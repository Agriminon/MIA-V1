<?php
// Télécharge un fichier joint à une fiche (le dossier fichiers/ n'est pas accessible directement).
exiger_connexion();
$f = ligne('SELECT * FROM fichiers WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$f) introuvable('Fichier introuvable.');
if ((moi()['role'] ?? '') === 'client') {   // fiche 18 : un client n'ouvre que ses fichiers
    require_once MIA_RACINE . '/app/lib/acces_client.php';
    if (!client_peut('fichiers') || !fichier_du_client($f, mon_client_id())) introuvable('Fichier introuvable.');
} else {
$modules = ['client' => 'clients', 'parcelle' => 'parcelles', 'tracteur' => 'tracteurs', 'outil' => 'outils', 'produit' => 'produits', 'personne' => 'personnel', 'travail' => 'travaux_a_valider', 'document' => 'documents'];
exiger($modules[$f['fiche']] ?? 'documents', 'consulter');
}
$chemin = realpath(MIA_RACINE . '/fichiers/' . $f['chemin']);
if (!$chemin || !str_starts_with($chemin, realpath(MIA_RACINE . '/fichiers') . DIRECTORY_SEPARATOR) || !is_file($chemin)) {
    introuvable('Fichier introuvable.');
}
header('Content-Type: ' . ($f['type_mime'] ?: 'application/octet-stream'));
header('Content-Length: ' . filesize($chemin));
header('Content-Disposition: inline; filename="' . str_replace('"', '', $f['nom_origine']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($chemin);
