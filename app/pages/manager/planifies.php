<?php
// Fiche 15 : onglet « Planifiés » du menu Travaux (le planning en liste).
require_once MIA_RACINE . '/app/lib/planning.php';
exiger_manager();
exiger('travaux_planifies', 'consulter');
$du = (string)($_GET['du'] ?? ''); if (!date_valide($du)) $du = date('Y-m-d');
$au = (string)($_GET['au'] ?? ''); if (!date_valide($au) || $au < $du) $au = date('Y-m-d', strtotime($du . ' +13 days'));
$ouvrier = (int)($_GET['ouvrier'] ?? 0) ?: null;
$liste = chantiers_periode($du, $au, $ouvrier);
page('manager/planifies', ['titre' => 'Travaux planifiés', 'menu_actif' => 'travaux', 'liste' => $liste, 'conflits' => conflits_planning(chantiers_periode($du, $au)),
    'du' => $du, 'au' => $au, 'ouvrier' => $ouvrier, 'ouvriers' => lignes_planning('ouvrier')]);
