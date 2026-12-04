<?php
// Fiche 15 : GET api-planning&ouvrier=&du=&au= (JSON). Un chauffeur ne reçoit que ce que son réglage permet.
require_once MIA_RACINE . '/app/lib/planning.php';
exiger_connexion();
$u = moi();
$du = (string)($_GET['du'] ?? date('Y-m-d'));
$au = (string)($_GET['au'] ?? date('Y-m-d', strtotime('+6 days')));
if (!date_valide($du) || !date_valide($au) || $au < $du || (strtotime($au) - strtotime($du)) > 62 * 86400) json(['ok' => false, 'erreur' => 'Période incorrecte (2 mois au plus).'], 422);
$ouvrier = (int)($_GET['ouvrier'] ?? 0) ?: null;
if ($u['role'] === 'chauffeur') {
    if (($u['planning_visible'] ?? 'siens') !== 'tous') $ouvrier = (int)$u['personne_id'];
} elseif (!peut('travaux_planifies', 'consulter')) {
    json(['ok' => false, 'erreur' => 'Accès refusé.'], 403);
}
$res = [];
foreach (chantiers_periode($du, $au, $ouvrier) as $c) {
    $res[] = ['id' => (int)$c['id'], 'date' => $c['date'], 'debut' => substr($c['debut_prevu'], 0, 5), 'fin' => substr($c['fin_prevue'], 0, 5),
        'duree_min' => (int)$c['duree_prevue_min'], 'statut' => $c['statut'], 'client' => $c['client_nom'], 'outil' => $c['outil_nom'],
        'tracteur' => $c['tracteur_nom'], 'ouvrier' => trim($c['ouvrier_prenom'] . ' ' . $c['ouvrier_nom']), 'consignes' => $c['consignes'], 'modifie_le' => $c['modifie_le']];
}
json(['ok' => true, 'chantiers' => $res]);
