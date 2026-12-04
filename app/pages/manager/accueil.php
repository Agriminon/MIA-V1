<?php
// Accueil du Manager. La version complète (compteurs, charge) arrive avec la fiche 14.
// Fiche 11 : bloc « À surveiller » avec les entretiens dus ou bientôt dus.
exiger_manager();
$aSurveiller = [];
if (table_existe('plans_entretien') && peut('entretiens')) {
    require_once MIA_RACINE . '/app/lib/entretiens.php';
    $aSurveiller = entretiens_a_faire();
}
page('manager/accueil', ['titre' => 'Accueil', 'menu_actif' => 'accueil', 'aSurveiller' => $aSurveiller]);
