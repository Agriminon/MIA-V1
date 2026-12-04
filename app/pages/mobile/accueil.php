<?php
// MIA Mobile (fiche 7) : l'appli du chauffeur. Tout se passe dans assets/mobile.js,
// qui garde ses listes et ses travaux sur le téléphone pour marcher sans réseau.
exiger_connexion();
header('Cache-Control: no-cache');
page('mobile/accueil', ['mise_en_page' => 'mobile', 'titre' => 'MIA']);
