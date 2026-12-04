<?php
// Fiche 7 : listes gardées sur le téléphone (clients, parcelles, tracteurs, outils, produits…).
require_once MIA_RACINE . '/app/lib/travaux.php';
$u = api_utilisateur();
header('Cache-Control: no-store');
json(listes_mobile($u));
