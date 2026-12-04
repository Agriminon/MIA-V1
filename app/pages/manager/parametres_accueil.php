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
    $hd = trim((string)($_POST['planning_debut'] ?? '08:00')); $hf = trim((string)($_POST['planning_fin'] ?? '18:00'));
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hd) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hf) || $hf <= $hd) {
        flash('Heures du planning : début et fin au format HH:MM, la fin après le début.', 'erreur');
        rediriger('parametres-accueil');
    }
    foreach (['planning_debut' => $hd, 'planning_fin' => $hf] as $cle => $v) {
        $av = (string)parametre($cle, '');
        requete('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)', [$cle, $v]);
        if ($av !== $v) noter_historique('parametres', 0, 'modification', $cle === 'planning_debut' ? 'Début proposé du planning' : 'Fin proposée du planning', $av, $v);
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
page('manager/parametres_accueil', ['titre' => 'Planning et charge', 'menu_actif' => 'parametres', 'orange' => $o, 'rouge' => $r,
    'hDebut' => (string)parametre('planning_debut', '08:00'), 'hFin' => (string)parametre('planning_fin', '18:00')]);
