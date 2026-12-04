<?php
// Met la base de données à jour : exécute une seule fois chaque fichier de database/migrations.
// Utilisation : php outils/migrer.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';

db()->exec("CREATE TABLE IF NOT EXISTS migrations (nom VARCHAR(190) PRIMARY KEY, faite_le DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$faites = array_column(lignes('SELECT nom FROM migrations'), 'nom');
$fichiers = glob(MIA_RACINE . '/database/migrations/*.sql');
sort($fichiers);
$n = 0;
foreach ($fichiers as $f) {
    $nom = basename($f);
    if (in_array($nom, $faites, true)) continue;
    echo "→ $nom\n";
    $sql = file_get_contents($f);
    // découpe simple sur les « ; » de fin de ligne (pas de procédures stockées dans MIA)
    foreach (preg_split('/;\s*$/m', $sql) as $instruction) {
        $instruction = trim(preg_replace('/^--.*$/m', '', $instruction));
        if ($instruction !== '') db()->exec($instruction);
    }
    requete('INSERT INTO migrations (nom, faite_le) VALUES (?, NOW())', [$nom]);
    $n++;
}
echo $n ? "$n mise(s) à jour faite(s).\n" : "La base est déjà à jour.\n";
