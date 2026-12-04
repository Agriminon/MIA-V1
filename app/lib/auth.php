<?php
// Connexion, rôles et droits.
declare(strict_types=1);

const MODULES = [
    'clients'           => 'Clients',
    'parcelles'         => 'Parcelles et assolements',
    'tracteurs'         => 'Tracteurs',
    'outils'            => 'Outils',
    'prix'              => 'Prix (des outils et produits)',
    'produits'          => 'Produits et stocks',
    'travaux_planifies' => 'Travaux planifiés',
    'travaux_a_valider' => 'Travaux à valider',
    'travaux_realises'  => 'Travaux réalisés',
    'releves'           => "Relevés d'heures",
    'entretiens'        => 'Entretiens',
    'pleins'            => 'Pleins',
    'devis'             => 'Devis',
    'proforma'          => 'Pro forma et factures',
    'documents'         => 'Documents et fichiers',
    'notes'             => 'Notes',
    'personnel'         => 'Personnel',
    'parametres'        => 'Paramètres',
];

const ACTIONS = ['ajouter' => 'Ajouter', 'consulter' => 'Consulter', 'modifier' => 'Modifier', 'supprimer' => 'Supprimer'];

const ROLES = ['chauffeur' => 'Chauffeur', 'bureau' => 'Bureau', 'gerant' => 'Gérant'];

/** Fiche 18 : les seules pages qu'un client (agriculteur) connecté peut ouvrir. */
const PAGES_CLIENT = ['espace', 'espace-parcelle', 'espace-assolement', 'espace-document', 'fichier', 'deconnexion', 'mot-de-passe', 'connexion'];

function demarrer_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('mia');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** L'utilisateur connecté, ou null. */
function moi(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $id = $_SESSION['utilisateur_id'] ?? null;
    if (!$id) {
        $id = connexion_par_appareil();
    }
    if (!$id) return $cache = null;
    $u = ligne(
        "SELECT u.*, COALESCE(p.prenom, c.nom) AS prenom, COALESCE(p.nom, '') AS nom, COALESCE(p.initiales, 'Client') AS initiales, p.couleur
         FROM utilisateurs u LEFT JOIN personnel p ON p.id = u.personne_id LEFT JOIN clients c ON c.id = u.client_id
         WHERE u.id = ? AND u.actif = 1 AND (u.personne_id IS NOT NULL OR u.client_id IS NOT NULL)",
        [$id]
    );
    // Téléphone déconnecté par le bureau : la session en cours s'arrête aussi.
    if ($u && !empty($_SESSION['appareil_id']) && valeur('SELECT revoque_le FROM appareils WHERE id = ?', [$_SESSION['appareil_id']])) {
        $u = null;
    }
    if (!$u) {
        unset($_SESSION['utilisateur_id'], $_SESSION['appareil_id']);
        return $cache = null;
    }
    return $cache = $u;
}

function moi_id(): ?int
{
    return moi()['id'] ?? null;
}

function est_gerant(): bool
{
    return (moi()['role'] ?? '') === 'gerant';
}

/** Vrai si la personne connectée peut faire cette action sur ce module. */
function peut(string $module, string $action = 'consulter'): bool
{
    $u = moi();
    if (!$u) return false;
    if ($u['role'] === 'gerant') return true;
    if ($u['role'] !== 'bureau') return false;
    static $droits = [];
    if (!isset($droits[$u['id']])) {
        $droits[$u['id']] = [];
        foreach (lignes('SELECT * FROM droits WHERE utilisateur_id = ?', [$u['id']]) as $d) {
            $droits[$u['id']][$d['module']] = $d;
        }
    }
    return !empty($droits[$u['id']][$module][$action]);
}

/** Arrête la page si la personne n'a pas le droit. Le serveur vérifie toujours, pas seulement l'écran. */
function exiger(string $module, string $action = 'consulter'): void
{
    exiger_connexion();
    if (!peut($module, $action)) {
        http_response_code(403);
        page('erreur', ['titre' => 'Accès refusé', 'message' => "Vous n'avez pas le droit de faire ceci. Demandez au gérant."]);
        exit;
    }
}

function exiger_connexion(): void
{
    if (!moi()) {
        rediriger('connexion', ['retour' => $_SERVER['REQUEST_URI'] ?? '']);
    }
}

function exiger_manager(): void
{
    exiger_connexion();
    if (!in_array(moi()['role'], ['bureau', 'gerant'], true)) {
        rediriger(moi()['role'] === 'client' ? 'espace' : 'mobile');
    }
}

const ESSAIS_MAX = 5;
const BLOCAGE_MINUTES = 15;
const APPAREIL_JOURS = 90;

/**
 * Tente une connexion. Renvoie l'utilisateur ou un message d'erreur (string).
 */
function tenter_connexion(string $identifiant, string $mdp): array|string
{
    $u = ligne('SELECT * FROM utilisateurs WHERE identifiant = ?', [trim($identifiant)]);
    $erreur = 'Identifiant ou mot de passe incorrect.';
    if (!$u) return $erreur;
    if (!$u['actif']) return "Cet accès est désactivé. Appelez le bureau.";
    if ($u['bloque_jusqua'] && strtotime($u['bloque_jusqua']) > time()) {
        return 'Trop d\'essais. Réessayez dans ' . BLOCAGE_MINUTES . ' minutes.';
    }
    if (!password_verify($mdp, $u['mot_de_passe_hash'])) {
        $essais = (int)$u['essais_rates'] + 1;
        $bloque = $essais >= ESSAIS_MAX ? date('Y-m-d H:i:s', time() + BLOCAGE_MINUTES * 60) : null;
        requete('UPDATE utilisateurs SET essais_rates = ?, bloque_jusqua = ? WHERE id = ?', [$bloque ? 0 : $essais, $bloque, $u['id']]);
        return $bloque ? 'Trop d\'essais. Réessayez dans ' . BLOCAGE_MINUTES . ' minutes.' : $erreur;
    }
    requete('UPDATE utilisateurs SET essais_rates = 0, bloque_jusqua = NULL, derniere_connexion = NOW() WHERE id = ?', [$u['id']]);
    session_regenerate_id(true);
    $_SESSION['utilisateur_id'] = (int)$u['id'];
    return $u;
}

/** Garde le téléphone connecté (jeton dans un cookie, haché dans la base). */
function retenir_appareil(int $utilisateurId): void
{
    $jeton = bin2hex(random_bytes(32));
    $nom = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Appareil'), 0, 150);
    $id = inserer('appareils', [
        'utilisateur_id' => $utilisateurId,
        'nom' => $nom,
        'jeton_hash' => hash('sha256', $jeton),
        'cree_le' => date('Y-m-d H:i:s'),
        'dernier_acces' => date('Y-m-d H:i:s'),
    ]);
    $_SESSION['appareil_id'] = $id;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('mia_appareil', $id . ':' . $jeton, [
        'expires' => time() + APPAREIL_JOURS * 86400,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function connexion_par_appareil(): ?int
{
    $c = $_COOKIE['mia_appareil'] ?? '';
    if (!preg_match('/^(\d+):([a-f0-9]{64})$/', $c, $m)) return null;
    $a = ligne('SELECT * FROM appareils WHERE id = ? AND revoque_le IS NULL', [(int)$m[1]]);
    if (!$a || !hash_equals($a['jeton_hash'], hash('sha256', $m[2]))) return null;
    if (strtotime($a['dernier_acces']) < time() - APPAREIL_JOURS * 86400) return null;
    requete('UPDATE appareils SET dernier_acces = NOW() WHERE id = ?', [$a['id']]);
    session_regenerate_id(true);
    $_SESSION['utilisateur_id'] = (int)$a['utilisateur_id'];
    $_SESSION['appareil_id'] = (int)$a['id'];
    return (int)$a['utilisateur_id'];
}

function deconnecter(): void
{
    if (!empty($_SESSION['appareil_id'])) {
        requete('UPDATE appareils SET revoque_le = NOW() WHERE id = ?', [$_SESSION['appareil_id']]);
    }
    setcookie('mia_appareil', '', ['expires' => time() - 3600, 'path' => '/']);
    $_SESSION = [];
    session_destroy();
}

/* Protection des formulaires contre les envois venus d'un autre site. */
function jeton_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function champ_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(jeton_csrf()) . '">';
}

function verifier_csrf(): void
{
    $recu = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($recu) || !hash_equals(jeton_csrf(), $recu)) {
        http_response_code(400);
        exit('La page a expiré. Revenez en arrière et réessayez.');
    }
}
