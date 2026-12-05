<?php
// Fiche 17 : liste des pro forma (à envoyer, envoyées, supprimées), export CSV.
require_once MIA_RACINE . '/app/lib/proforma.php';
exiger_manager();
exiger('proforma', 'consulter');
$statut = (string)($_GET['statut'] ?? '');
if (!isset(STATUTS_PRO_FORMA[$statut]) && $statut !== 'archives') $statut = '';
$f = ['statut' => $statut, 'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60)];
$liste = chercher_pro_formas($f);
if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pro-forma-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");   // pour qu'Excel lise les accents
    fputcsv($o, ['N°', 'Date', 'Échéance', 'Client', 'Travaux', 'Total HT', 'TVA', 'Total TVAC', 'Statut'], ';');
    foreach ($liste as $p) {
        fputcsv($o, [$p['id'], date_fr($p['date']), date_fr($p['echeance']), $p['client_nom'], $p['nb_travaux'], montant((float)$p['total_ht']),
            montant((float)$p['total_tva']), montant((float)$p['total_ttc']), $p['archive_le'] ? 'Supprimée' : STATUTS_PRO_FORMA[$p['statut']]], ';');
    }
    exit;
}
$donnees = ['f' => $f, 'liste' => $liste];
if (!empty($_SERVER['HTTP_X_PARTIEL'])) { echo rendre('manager/pro_formas_tableau', $donnees); exit; }
page('manager/pro_formas', $donnees + ['titre' => 'Pro forma', 'menu_actif' => 'proforma']);
