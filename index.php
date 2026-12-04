<?php
// Porte d'entrée unique de MIA : chaque page est choisie par ?p=...
declare(strict_types=1);

require __DIR__ . '/app/boot.php';
demarrer_session();

$routes = require __DIR__ . '/app/routes.php';

$p = (string)($_GET['p'] ?? '');
if ($p === '') {
    $u = moi();
    $p = !$u ? 'connexion' : ($u['role'] === 'chauffeur' ? 'mobile' : 'accueil');
}

if (!isset($routes[$p])) {
    introuvable();
}

try {
    require __DIR__ . '/app/pages/' . $routes[$p];
} catch (Throwable $e) {
    error_log('[MIA] ' . $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine());
    if (config('debug', false)) {
        throw $e;
    }
    http_response_code(500);
    page('erreur', ['titre' => 'Oups', 'message' => "Une erreur s'est produite. Réessayez ou prévenez le bureau."]);
}
