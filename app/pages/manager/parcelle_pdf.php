<?php
// Fiche 19 (B) : fiche parcelle imprimable (PDF par le navigateur) : les travaux d'une période, produits, NPK, matières actives.
require_once MIA_RACINE . '/app/lib/parcelles.php';
require_once MIA_RACINE . '/app/lib/produits.php';
require_once MIA_RACINE . '/app/lib/proforma.php';
exiger_manager();
exiger('parcelles', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$pa = parcelle($id);
if (!$pa) introuvable('Parcelle introuvable.');
$du = date_valide($_GET['du'] ?? null) ? $_GET['du'] : date('Y') . '-01-01';
$au = date_valide($_GET['au'] ?? null) ? $_GET['au'] : date('Y') . '-12-31';
if ($au < $du) [$du, $au] = [$au, $du];

$travaux = lignes("SELECT t.id, t.date_debut, t.remarque, o.nom AS outil_nom, p.initiales, tp.surface_ha
                   FROM travaux_parcelles tp JOIN travaux t ON t.id = tp.travail_id LEFT JOIN outils o ON o.id = t.outil_id LEFT JOIN personnel p ON p.id = t.ouvrier_id
                   WHERE tp.parcelle_id = ? AND t.statut = 'valide' AND t.archive_le IS NULL AND DATE(t.date_debut) BETWEEN ? AND ?
                   ORDER BY t.date_debut, t.id", [$id, $du, $au]);
foreach ($travaux as &$t) {
    $t['quantites'] = lignes('SELECT unite, valeur FROM travaux_quantites WHERE travail_id = ? AND valeur IS NOT NULL ORDER BY position', [$t['id']]);
    $t['produits'] = lignes('SELECT tp.produit_id, tp.dose, tp.unite_dosage, pr.nom FROM travaux_produits tp JOIN produits pr ON pr.id = tp.produit_id WHERE tp.travail_id = ? ORDER BY pr.nom', [$t['id']]);
    foreach ($t['produits'] as &$p) {
        $npk = array_filter(array_intersect_key(npk_produit((int)$p['produit_id']), ELEMENTS_ENGRAIS), fn($v) => $v !== null && (float)$v > 0);
        $parKg = $p['dose'] !== null && str_starts_with(mb_strtolower((string)$p['unite_dosage']), 'kg');
        $p['npk'] = implode(' · ', array_map(fn($k, $v) => ELEMENTS_ENGRAIS[$k] . ' ' . ($parKg ? nombre_fr((float)$p['dose'] * (float)$v / 100) . ' kg/ha' : nombre_fr((float)$v, 1) . ' %'), array_keys($npk), $npk));
        $p['substances'] = implode(', ', array_map(fn($s) => $s['nom'] . ($s['dose'] !== null ? ' ' . nombre_fr((float)$s['dose']) . ' ' . $s['unite'] : ''), substances_produit((int)$p['produit_id'])));
    }
    unset($p);
}
unset($t);
$assolements = lignes('SELECT a.debut, a.fin, a.commentaire, tc.nom AS culture_nom FROM assolements a JOIN assolements_parcelles ap ON ap.assolement_id = a.id JOIN types_cultures tc ON tc.id = a.type_culture_id
                       WHERE ap.parcelle_id = ? AND a.archive_le IS NULL AND a.debut <= ? AND a.fin >= ? ORDER BY a.debut', [$id, $au, $du]);
noter_historique('export', 0, 'export', 'fiche parcelle', null, $pa['client_nom'] . ' / ' . $pa['nom']);
echo rendre('manager/parcelle_pdf', ['pa' => $pa, 'du' => $du, 'au' => $au, 'travaux' => $travaux, 'assolements' => $assolements, 'entreprise' => entreprise()]);
