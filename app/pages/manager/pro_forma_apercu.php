<?php
// Fiche 17 : aperçu imprimable de la pro forma (le navigateur l'enregistre en PDF). La note interne n'y est jamais.
require_once MIA_RACINE . '/app/lib/proforma.php';
exiger_manager();
exiger('proforma', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$pf = pro_forma($id);
if (!$pf) introuvable('Pro forma introuvable.');
$lignes = lignes_pro_forma($id);
echo rendre('manager/pro_forma_apercu', ['pf' => $pf, 'lignes' => $lignes, 'totaux' => totaux_lignes($lignes), 'entreprise' => entreprise()]);
