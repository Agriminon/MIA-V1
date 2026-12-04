<?php
// Écran de connexion (Manager et Mobile).
$erreur = null;
$identifiant = '';
if (est_post()) {
    verifier_csrf();
    $identifiant = (string)($_POST['identifiant'] ?? '');
    $r = tenter_connexion($identifiant, (string)($_POST['mot_de_passe'] ?? ''));
    if (is_string($r)) {
        $erreur = $r;
    } else {
        if ($r['role'] === 'chauffeur' || !empty($_POST['rester'])) {
            retenir_appareil((int)$r['id']);
        }
        if ($r['doit_changer_mdp']) {
            rediriger('mot-de-passe');
        }
        $retour = (string)($_GET['retour'] ?? '');
        if ($retour !== '' && str_starts_with($retour, '/') && !str_starts_with($retour, '//')) {
            header('Location: ' . $retour);
            exit;
        }
        rediriger($r['role'] === 'chauffeur' ? 'mobile' : ($r['role'] === 'client' ? 'espace' : 'accueil'));
    }
}
page('connexion', ['mise_en_page' => 'simple', 'titre' => 'Connexion', 'erreur' => $erreur, 'identifiant' => $identifiant]);
