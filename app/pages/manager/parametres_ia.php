<?php
// Fiche 13 : consignes pour Mia et suivi du coût de l'IA (Paramètres).
require_once MIA_RACINE . '/app/lib/ia.php';
exiger_manager();
exiger('parametres', 'consulter');
if (est_post()) {
    verifier_csrf();
    exiger('parametres', 'modifier');
    $avant = (string)parametre('consignes_mia', '');
    $apres = (string)post_texte('consignes', 5000);
    requete('INSERT INTO parametres (cle, valeur) VALUES (\'consignes_mia\', ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)', [$apres]);
    if ($avant !== $apres) noter_historique('parametres', 0, 'modification', 'Consignes pour Mia', $avant, $apres);
    flash('Consignes enregistrées. Mia les suit dès la prochaine dictée.');
    rediriger('parametres-ia');
}
page('manager/parametres_ia', ['titre' => 'Mia et l\'IA', 'menu_actif' => 'parametres',
    'consignes' => (string)parametre('consignes_mia', ''), 'branche' => FournisseurIA::branche(), 'modele' => FournisseurIA::modele(),
    'couts' => couts_ia(6),
    'corrections' => lignes('SELECT c.*, d.texte FROM ia_corrections c JOIN dictees d ON d.id = c.dictee_id ORDER BY c.id DESC LIMIT 20'),
    'dictees' => [
        'total' => (int)valeur("SELECT COUNT(DISTINCT element_uuid) FROM dictees WHERE element_type = 'travail' AND texte IS NOT NULL AND cree_le >= ?", [date('Y-m-d', strtotime('-14 days'))]),
        'corriges' => (int)valeur("SELECT COUNT(DISTINCT d.element_uuid) FROM ia_corrections c JOIN dictees d ON d.id = c.dictee_id WHERE d.element_type = 'travail' AND d.cree_le >= ?", [date('Y-m-d', strtotime('-14 days'))]),
    ],
]);
