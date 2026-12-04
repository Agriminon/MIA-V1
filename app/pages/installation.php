<?php
// Installation et mises à jour par le navigateur (pour un hébergement sans ligne de commande).
// Ouverte seulement si 'cle_installation' (16 caractères minimum) est remplie dans config.local.php.
require MIA_RACINE . '/app/lib/installation.php';

$cle = (string)config('cle_installation', '');
if (mb_strlen($cle) < 16) {
    introuvable();
}

$erreur = null;
$message = null;
$ouvert = !empty($_SESSION['installation_ok']);

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'cle') {
        if (hash_equals($cle, (string)($_POST['cle'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['installation_ok'] = true;
            rediriger('installation');
        }
        sleep(2);
        $erreur = 'Ce n\'est pas la bonne clé.';
    } elseif ($ouvert && $action === 'migrer') {
        $faites = faire_migrations();
        $message = $faites ? count($faites) . ' mise(s) à jour faite(s) : ' . implode(', ', $faites) . '.' : 'La base est déjà à jour.';
    } elseif ($ouvert && $action === 'gerant' && nb_comptes() === 0 && !migrations_a_faire()) {
        $erreur = creer_premier_gerant((string)($_POST['prenom'] ?? ''), (string)($_POST['nom'] ?? ''), (string)($_POST['identifiant'] ?? ''), (string)($_POST['mot_de_passe'] ?? ''));
        if (!$erreur) $message = 'Compte Gérant créé. Vous pouvez vous connecter.';
    }
}

$aFaire = $ouvert ? array_map('basename', migrations_a_faire()) : [];
page('installation', [
    'mise_en_page' => 'simple',
    'titre' => 'Installation',
    'ouvert' => $ouvert,
    'erreur' => $erreur,
    'message' => $message,
    'a_faire' => $aFaire,
    'nb_comptes' => $ouvert && !$aFaire ? nb_comptes() : 0,
]);
