<?php
// Fiche 17 : Travaux à facturer, regroupés par client facturé. Point de départ des pro forma.
require_once MIA_RACINE . '/app/lib/proforma.php';
require_once MIA_RACINE . '/app/lib/devis.php';
exiger_manager();
if (!peut('proforma') && peut('devis')) rediriger('devis-liste');
exiger('proforma', 'consulter');
$tri = in_array($_GET['tri'] ?? '', ['ancien', 'montant', 'nom'], true) ? $_GET['tri'] : 'ancien';
page('manager/a_facturer', ['titre' => 'Travaux à facturer', 'menu_actif' => 'proforma', 'tri' => $tri, 'clients' => clients_a_facturer($tri)]);
