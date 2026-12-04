<?php
// Fiche 14 : seuils de couleur de la barre de charge (Paramètres).
require_once MIA_RACINE . '/app/lib/accueil.php';
exiger_manager();
exiger('parametres', 'consulter');
if (est_post()) {
    verifier_csrf();
    exiger('parametres', 'modifier');
    $o = (int)($_POST['seuil_orange'] ?? 0);
    $r = (int)($_POST['seuil_rouge'] ?? 0);
    if ($o < 1 || $o > 200 || $r <= $o || $r > 300) {
        flash('Le seuil orange doit être entre 1 et 200 %, et le seuil rouge plus grand que l\'orange (300 % au plus).', 'erreur');
        rediriger('parametres-accueil');
    }
    [$avO, $avR] = seuils_charge();
    foreach (['seuil_charge_orange' => $o, 'seuil_charge_rouge' => $r] as $cle => $v) {
        requete('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)', [$cle, (string)$v]);
    }
    if ($avO !== $o || $avR !== $r) noter_historique('parametres', 0, 'modification', 'Seuils de charge', "$avO % / $avR %", "$o % / $r %");
    flash('Seuils enregistrés.');
    rediriger('parametres-accueil');
}
[$o, $r] = seuils_charge();
page('manager/parametres_accueil', ['titre' => 'Accueil et charge', 'menu_actif' => 'parametres', 'orange' => $o, 'rouge' => $r]);
