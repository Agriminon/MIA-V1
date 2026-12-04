<?php
// Fiche 20 : importe l'historique LÉA depuis un dossier de fichiers CSV.
// Utilisation : php outils/import_lea.php [dossier]   (par défaut : fichiers/import_lea)
// Relançable : ce qui existe déjà (même id LÉA) est mis à jour, rien n'est mis en double.
// Les fichiers LÉA contiennent de vraies données : ils restent sur le serveur, jamais dans le dépôt de code.
// En production : faire une sauvegarde complète de la base juste avant.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';
require MIA_RACINE . '/app/lib/import_lea.php';

$dossier = $argv[1] ?? IMPORT_LEA_DOSSIER;
if (!is_dir($dossier)) { fwrite(STDERR, "Dossier introuvable : $dossier\n"); exit(1); }
$id = importer_lea($dossier, null, fn($t) => print("$t\n"));
$imp = ligne('SELECT * FROM imports WHERE id = ?', [$id]);
$resume = json_decode((string)$imp['resume'], true) ?: [];
printf("\n%-24s %8s %8s %8s %8s %8s\n", 'Type', 'LÉA', 'ajoutés', 'modifiés', 'refusés', 'dans Mia');
foreach (controle_import($resume) as $r) {
    if ($r['lea'] === null) continue;
    printf("%-24s %8d %8d %8d %8d %8d\n", $r['libelle'], $r['lea'], $r['ajoutes'], $r['modifies'], $r['refuses'], $r['mia']);
}
$nbRejets = (int)valeur('SELECT COUNT(*) FROM imports_rejets WHERE import_id = ?', [$id]);
echo "\nImport n° $id terminé. $nbRejets remarque(s) ou refus : voir Paramètres > Import LÉA.\n";
