<?php
// Accueil du Manager. La version complète (compteurs, charge) arrive avec la fiche 14.
// Fiche 11 : bloc « À surveiller » avec les entretiens dus ou bientôt dus.
exiger_manager();
$aSurveiller = [];
if (table_existe('plans_entretien') && peut('entretiens')) {
    require_once MIA_RACINE . '/app/lib/entretiens.php';
    $aSurveiller = entretiens_a_faire();
}
// Fiche 12 : devis reçus des chauffeurs.
$devisRecus = 0;
if (table_existe('devis') && peut('devis')) {
    require_once MIA_RACINE . '/app/lib/devis.php';
    $devisRecus = nb_devis_recus();
}
page('manager/accueil', ['titre' => 'Accueil', 'menu_actif' => 'accueil', 'aSurveiller' => $aSurveiller, 'devisRecus' => $devisRecus]);
