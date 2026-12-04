<?php
// Fiche 5 : catégories et produits visibles (JSON) pour le formulaire du chauffeur (fiche 7).
require_once MIA_RACINE . '/app/lib/produits.php';
exiger_connexion();
if (!peut('produits', 'consulter') && moi()['role'] !== 'chauffeur') json([], 403);
json(produits_pour_mobile());
