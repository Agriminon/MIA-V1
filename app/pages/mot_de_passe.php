<?php
// Choisir un nouveau mot de passe (obligatoire au premier passage).
exiger_connexion();
$erreurs = [];
if (est_post()) {
    verifier_csrf();
    $mdp = (string)($_POST['nouveau'] ?? '');
    $conf = (string)($_POST['confirmation'] ?? '');
    if (mb_strlen($mdp) < 8) {
        $erreurs['nouveau'] = 'Au moins 8 caractères.';
    } elseif ($mdp !== $conf) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas pareils.';
    }
    if (!$erreurs) {
        requete('UPDATE utilisateurs SET mot_de_passe_hash = ?, doit_changer_mdp = 0 WHERE id = ?', [password_hash($mdp, PASSWORD_DEFAULT), moi_id()]);
        noter_historique('utilisateur', moi_id(), 'modification', 'mot_de_passe', null, '(changé)');
        flash('Mot de passe enregistré.');
        rediriger(['chauffeur' => 'mobile', 'client' => 'espace'][moi()['role']] ?? 'accueil');
    }
}
page('mot_de_passe', ['mise_en_page' => 'simple', 'titre' => 'Nouveau mot de passe', 'erreurs' => $erreurs]);
