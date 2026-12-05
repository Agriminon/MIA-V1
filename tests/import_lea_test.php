<?php
// Tests de l'import LÉA (fiche 20), sur des fichiers fictifs. Tout est annulé à la fin.
// Utilisation : php tests/import_lea_test.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';
require_once MIA_RACINE . '/app/lib/import_lea.php';

$echecs = 0;
function verifier(string $nom, mixed $attendu, mixed $obtenu): void
{
    global $echecs;
    $ok = $attendu == $obtenu;
    echo ($ok ? '  ok   ' : '  ÉCHEC ') . $nom . ($ok ? '' : ' : attendu ' . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true)) . "\n";
    if (!$ok) $echecs++;
}

verifier('nombre 1.234,5', 1234.5, nombre_lea('1.234,5'));
verifier('nombre 12.5', 12.5, nombre_lea('12.5'));
verifier('nombre vide', null, nombre_lea(''));
verifier('date belge', '2025-03-15 08:00:00', date_lea('15/03/2025 08:00'));
verifier('date ISO sans heure', '2025-03-15', date_lea('2025-03-15', false));
verifier('date illisible', null, date_lea('demain'));
verifier('noms rapprochés', nom_compact('Herse Horsch Terrano'), nom_compact('HerseHorschTerrano'));
verifier('contour en points', 'Polygon', json_decode((string)contour_lea('50.70 4.60 | 50.71 4.60 | 50.71 4.62'), true)['type'] ?? null);
verifier('contour illisible', null, contour_lea('n\'importe quoi'));

$dossier = sys_get_temp_dir() . '/mia_test_lea_' . getmypid();
@mkdir($dossier);
$fichiers = [
    'clients.csv' => "id_lea;nom\nT-C1;Ferme test fictive\nT-C2;Ferme  Test fictive\n",
    'parcelles.csv' => "id_lea;client_id_lea;nom;surface_ha\nT-P1;T-C1;Champ test;4,5\nT-P2;T-X;Sans client;1\n",
    'bons.csv' => "id_lea;date_debut;date_fin;client_id_lea;statut_facturation;parcelles_id_lea\nT-B1;15/03/2025 08:00;15/03/2025 10:00;T-C1;Facturé;T-P1\n",
    'bons_lignes.csv' => "bon_id_lea;description;quantite;unite;prix_unitaire;total_ht;tva_code\nT-B1;Hersage;4,5;Hectares;40;180;6\nT-B1;Truc;1;unité martienne;1;1;6\n",
    'factures.csv' => "id_lea;numero;client_id_lea;date;total_ht\nT-F1;T-0001;T-C1;31/03/2025;180\n",
];
foreach ($fichiers as $f => $contenu) file_put_contents("$dossier/$f", $contenu);

db()->beginTransaction();
try {
    $id1 = importer_lea($dossier);
    $r1 = json_decode((string)valeur('SELECT resume FROM imports WHERE id = ?', [$id1]), true);
    verifier('clients ajoutés', 2, $r1['clients']['ajoutes']);
    verifier('parcelle sans client refusée', 1, $r1['parcelles']['refuses']);
    verifier('ligne avec unité inconnue refusée', 1, $r1['travaux_lignes']['refuses']);
    verifier('unité inconnue proposée', 1, (int)valeur("SELECT COUNT(*) FROM imports_correspondances WHERE type = 'unite' AND valeur_lea = 'unité martienne'"));
    verifier('rapprochement de clients proposé', 1, (int)valeur("SELECT COUNT(*) FROM imports_correspondances WHERE type = 'client' AND valeur_lea = 'Ferme  Test fictive'"));
    $t = ligne("SELECT * FROM travaux WHERE id_lea = 'T-B1'");
    verifier('bon importé validé', 'valide', $t['statut']);
    verifier('statut de facturation d\'origine', 'facture', $t['statut_facturation']);
    verifier('durée', 120, (int)$t['duree_min']);
    verifier('prix repris tel quel', '180.00', valeur('SELECT total_ht FROM travaux_lignes WHERE travail_id = ?', [$t['id']]));
    verifier('total 2025', 180.0, $r1['factures_par_annee']['2025'] ?? null);

    importer_lea($dossier);
    verifier('2e import : pas de client en double', 2, (int)valeur("SELECT COUNT(*) FROM clients WHERE id_lea LIKE 'T-C%'"));
    verifier('2e import : pas de bon en double', 1, (int)valeur("SELECT COUNT(*) FROM travaux WHERE id_lea = 'T-B1'"));
    verifier('2e import : pas de ligne en double', 1, (int)valeur('SELECT COUNT(*) FROM travaux_lignes WHERE travail_id = ?', [$t['id']]));
    verifier('2e import : une seule proposition', 1, (int)valeur("SELECT COUNT(*) FROM imports_correspondances WHERE type = 'client' AND valeur_lea = 'Ferme  Test fictive'"));
} finally {
    db()->rollBack();
    foreach (array_keys($fichiers) as $f) @unlink("$dossier/$f");
    @rmdir($dossier);
}
echo $echecs ? "\n$echecs échec(s).\n" : "\nTout est bon.\n";
exit($echecs ? 1 : 0);
