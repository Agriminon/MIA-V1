<?php
// Remplit la base avec des données FICTIVES pour tester (version test uniquement).
// Utilisation : php outils/donnees_demo.php
// Les mots de passe des comptes de démo sont tirés au hasard et affichés une seule fois.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';

if (valeur("SELECT COUNT(*) FROM parametres WHERE cle = 'demo_installee'")) {
    exit("Les données de démo sont déjà installées.\n");
}

function mdp_hasard(): string
{
    return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(12))), 0, 10);
}

$comptes = [];
transaction(function () use (&$comptes) {
    $personnes = [
        ['Marc', 'Delvaux', 'MD', '#E30514', 'Chauffeur', 'chauffeur'],
        ['Julie', 'Lambotte', 'JL', '#1F77B4', 'Chauffeur', 'chauffeur'],
        ['Pierre', 'Vanhove', 'PV', '#2CA02C', 'Ouvrier', 'chauffeur'],
        ['Sophie', 'Renard', 'SR', '#9467BD', 'Secrétariat', 'bureau'],
        ['Demo', 'Gerant', 'DG', '#FF7F0E', 'Gérant', 'gerant'],
    ];
    foreach ($personnes as [$prenom, $nom, $ini, $coul, $fonction, $role]) {
        $pid = inserer('personnel', [
            'prenom' => $prenom, 'nom' => $nom, 'initiales' => $ini, 'couleur' => $coul,
            'telephone' => '0470 00 00 0' . count($comptes), 'fonction' => $fonction,
        ]);
        $ident = 'demo.' . strtolower($prenom);
        $mdp = mdp_hasard();
        $uid = inserer('utilisateurs', [
            'personne_id' => $pid, 'identifiant' => $ident,
            'mot_de_passe_hash' => password_hash($mdp, PASSWORD_DEFAULT),
            'doit_changer_mdp' => 0, 'role' => $role,
        ]);
        if ($role === 'bureau') {
            foreach (array_keys(MODULES) as $m) {
                inserer('droits', ['utilisateur_id' => $uid, 'module' => $m, 'ajouter' => 1, 'consulter' => 1, 'modifier' => 1, 'supprimer' => 0]);
            }
        }
        $comptes[] = [$ident, $mdp, $role];
    }
    // Les fiches suivantes ajoutent leurs données de démo ici (clients, parcelles…).
    foreach (glob(__DIR__ . '/demo/*.php') ?: [] as $f) {
        require $f;
    }
    inserer('parametres', ['cle' => 'demo_installee', 'valeur' => date('Y-m-d H:i:s')]);
});

echo "Données de démo installées. Comptes (à noter, ils ne seront plus affichés) :\n";
foreach ($comptes as [$i, $m, $r]) {
    printf("  %-16s %-12s %s\n", $i, $m, $r);
}
