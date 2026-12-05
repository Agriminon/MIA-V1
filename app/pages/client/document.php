<?php
// Fiche 18 : le client ouvre une de ses factures (aperçu imprimable). Jamais la note interne.
require_once MIA_RACINE . '/app/lib/acces_client.php';
require_once MIA_RACINE . '/app/lib/proforma.php';
exiger_client('factures');
$cid = mon_client_id();
$id = (int)($_GET['facture'] ?? 0);
$ok = array_filter(factures_espace($cid), fn($f) => (int)$f['id'] === $id);
if (!$ok) introuvable('Document introuvable.');
$pf = pro_forma($id);
if (!$pf) introuvable('Document introuvable.');
$lignes = lignes_pro_forma($id);
echo rendre('manager/pro_forma_apercu', ['pf' => $pf, 'lignes' => $lignes, 'totaux' => totaux_lignes($lignes), 'entreprise' => entreprise()]);
