<?php
// Fiche 18 : droits donnés par défaut aux clients qui ont un accès.
require_once MIA_RACINE . '/app/lib/acces_client.php';
exiger_manager();
exiger('parametres', 'consulter');
if (est_post()) {
    verifier_csrf();
    exiger('parametres', 'modifier');
    enregistrer_droits_client(null, (array)($_POST['droits'] ?? []));
    flash('Droits par défaut enregistrés. Ils s\'appliquent aux clients qui n\'ont pas de droits propres.');
    rediriger('parametres-acces-client');
}
page('manager/parametres_acces_client', ['titre' => 'Accès client', 'menu_actif' => 'parametres', 'droits' => droits_client(null),
    'nbAcces' => (int)valeur("SELECT COUNT(*) FROM utilisateurs WHERE role = 'client' AND actif = 1"),
    'nbOutils' => (int)valeur('SELECT COUNT(*) FROM outils WHERE visible_client = 1 AND archive_le IS NULL')]);
