<?php
// Crée le premier compte Gérant (à lancer une seule fois, sur le serveur).
// Utilisation : php outils/creer_gerant.php
// Le mot de passe est demandé à l'écran : il n'est jamais écrit dans un fichier.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';

function demander(string $question): string
{
    echo $question;
    return trim((string)fgets(STDIN));
}

$prenom = demander('Prénom : ');
$nom = demander('Nom : ');
$identifiant = demander('Identifiant (ex. prenom.nom) : ');
system('stty -echo 2>/dev/null');
$mdp = demander('Mot de passe provisoire (8 caractères minimum) : ');
system('stty echo 2>/dev/null');
echo "\n";
if ($prenom === '' || $nom === '' || $identifiant === '' || mb_strlen($mdp) < 8) {
    exit("Il manque une information, ou le mot de passe est trop court.\n");
}
if (valeur('SELECT COUNT(*) FROM utilisateurs WHERE identifiant = ?', [$identifiant])) {
    exit("Cet identifiant existe déjà.\n");
}
transaction(function () use ($prenom, $nom, $identifiant, $mdp) {
    $pid = inserer('personnel', [
        'prenom' => $prenom,
        'nom' => $nom,
        'initiales' => mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1)),
    ]);
    inserer('utilisateurs', [
        'personne_id' => $pid,
        'identifiant' => $identifiant,
        'mot_de_passe_hash' => password_hash($mdp, PASSWORD_DEFAULT),
        'doit_changer_mdp' => 1,
        'role' => 'gerant',
    ]);
});
echo "Compte Gérant créé. Connectez-vous : MIA vous demandera de choisir un nouveau mot de passe.\n";
