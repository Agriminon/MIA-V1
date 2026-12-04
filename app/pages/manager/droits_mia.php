<?php
// Fiche 6 : Paramètres, Droits de Mia (ce à quoi Mia peut répondre sur le mobile, fiche 13).
require_once MIA_RACINE . '/app/lib/personnel.php';
exiger_manager();
exiger('parametres', 'consulter');
if (est_post()) {
    verifier_csrf();
    exiger('parametres', 'modifier');
    $avant = array_column(lignes('SELECT info, autorise FROM droits_mia'), 'autorise', 'info');
    foreach (array_keys(INFOS_MIA) as $k) {
        $v = empty($_POST['infos'][$k]) ? 0 : 1;
        requete('INSERT INTO droits_mia (info, autorise) VALUES (?, ?) ON DUPLICATE KEY UPDATE autorise = VALUES(autorise)', [$k, $v]);
        if ((int)($avant[$k] ?? 0) !== $v) noter_historique('droits_mia', 0, 'modification', $k, (string)($avant[$k] ?? 0), (string)$v);
    }
    flash('Droits de Mia enregistrés.');
    rediriger('droits-mia');
}
page('manager/droits_mia', ['titre' => 'Droits de Mia', 'menu_actif' => 'parametres',
    'autorises' => array_column(lignes('SELECT info, autorise FROM droits_mia'), 'autorise', 'info'),
    'historique' => historique_de('droits_mia', 0, 30)]);
