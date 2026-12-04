<?php
// Installation et mises à jour de la base, utilisables en ligne de commande ou par la page « installation ».
declare(strict_types=1);

/** Fichiers de database/migrations pas encore faits. */
function migrations_a_faire(): array
{
    db()->exec("CREATE TABLE IF NOT EXISTS migrations (nom VARCHAR(190) PRIMARY KEY, faite_le DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $faites = array_column(lignes('SELECT nom FROM migrations'), 'nom');
    $fichiers = glob(MIA_RACINE . '/database/migrations/*.sql') ?: [];
    sort($fichiers);
    return array_values(array_filter($fichiers, fn($f) => !in_array(basename($f), $faites, true)));
}

/** Exécute une seule fois chaque migration. Renvoie les noms faits. */
function faire_migrations(): array
{
    $faites = [];
    foreach (migrations_a_faire() as $f) {
        $sql = (string)file_get_contents($f);
        // découpe simple sur les « ; » de fin de ligne (pas de procédures stockées dans MIA)
        foreach (preg_split('/;\s*$/m', $sql) as $instruction) {
            $instruction = trim(preg_replace('/^--.*$/m', '', $instruction));
            if ($instruction !== '') db()->exec($instruction);
        }
        requete('INSERT INTO migrations (nom, faite_le) VALUES (?, NOW())', [basename($f)]);
        $faites[] = basename($f);
    }
    return $faites;
}

function nb_comptes(): int
{
    try {
        return (int)valeur('SELECT COUNT(*) FROM utilisateurs');
    } catch (Throwable) {
        return 0;
    }
}

/** Crée le premier compte Gérant. Renvoie un message d'erreur, ou null si c'est fait. */
function creer_premier_gerant(string $prenom, string $nom, string $identifiant, string $mdp): ?string
{
    $prenom = trim($prenom); $nom = trim($nom); $identifiant = trim($identifiant);
    if ($prenom === '' || $nom === '' || $identifiant === '') return 'Remplissez le prénom, le nom et l\'identifiant.';
    if (mb_strlen($mdp) < 8) return 'Le mot de passe doit faire au moins 8 caractères.';
    if (valeur('SELECT COUNT(*) FROM utilisateurs WHERE identifiant = ?', [$identifiant])) return 'Cet identifiant existe déjà.';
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
    return null;
}
