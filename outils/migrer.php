<?php
// Met la base de données à jour : exécute une seule fois chaque fichier de database/migrations.
// Utilisation : php outils/migrer.php
// Sans accès en ligne de commande (hébergement OVH mutualisé) : page index.php?p=installation.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';
require MIA_RACINE . '/app/lib/installation.php';

$faites = faire_migrations();
foreach ($faites as $nom) echo "→ $nom\n";
echo $faites ? count($faites) . " mise(s) à jour faite(s).\n" : "La base est déjà à jour.\n";
