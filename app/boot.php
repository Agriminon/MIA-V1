<?php
// Démarrage commun : configuration, base de données, session, outils.
declare(strict_types=1);

define('MIA_RACINE', dirname(__DIR__));

$fichierConfig = MIA_RACINE . '/config.local.php';
if (!is_file($fichierConfig)) {
    http_response_code(500);
    exit("MIA n'est pas encore configurée : copiez config.example.php en config.local.php.");
}
$GLOBALS['MIA_CONFIG'] = require $fichierConfig;
date_default_timezone_set(config('fuseau', 'Europe/Brussels'));

if (config('debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require __DIR__ . '/lib/outils.php';
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/historique.php';
require __DIR__ . '/lib/vue.php';
require __DIR__ . '/lib/formulaire.php';
require __DIR__ . '/lib/fiche_commune.php';

function config(string $cle, mixed $defaut = null): mixed
{
    return $GLOBALS['MIA_CONFIG'][$cle] ?? $defaut;
}
