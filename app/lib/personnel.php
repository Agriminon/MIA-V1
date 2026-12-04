<?php
// Fiche 6 : personnel, comptes (accès à Mia) et droits.
declare(strict_types=1);

const INFOS_MIA = [
    'entretiens' => 'Entretiens et compteurs', 'planning' => 'Planning', 'parcelles' => 'Parcelles et assolements',
    'notes_outils' => 'Notes de réglage des outils', 'stocks' => 'Stocks', 'prix' => 'Prix', 'factures' => 'Factures',
];
const PLANNING_VISIBLE = ['siens' => 'Ses travaux seulement', 'tous' => 'Tout le planning'];

function personne(int $id): ?array
{
    return ligne('SELECT p.*, u.id AS utilisateur_id, u.identifiant, u.role, u.actif, u.derniere_connexion
                  FROM personnel p LEFT JOIN utilisateurs u ON u.personne_id = p.id WHERE p.id = ?', [$id]);
}

function utilisateur(int $id): ?array
{
    return ligne('SELECT u.*, p.prenom, p.nom, p.archive_le AS personne_archivee FROM utilisateurs u JOIN personnel p ON p.id = u.personne_id WHERE u.id = ?', [$id]);
}

function chercher_personnel(string $q, string $filtre = 'actifs'): array
{
    $where = [$filtre === 'archives' ? 'p.archive_le IS NOT NULL' : 'p.archive_le IS NULL'];
    $params = [];
    if (trim($q) !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($q)) . '%';
        $where[] = '(p.prenom LIKE ? OR p.nom LIKE ? OR p.initiales LIKE ? OR p.fonction LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    return lignes('SELECT p.*, u.id AS utilisateur_id, u.role, u.actif, u.derniere_connexion
                   FROM personnel p LEFT JOIN utilisateurs u ON u.personne_id = p.id
                   WHERE ' . implode(' AND ', $where) . ' ORDER BY p.prenom, p.nom', $params);
}

/** Initiales proposées : première lettre du prénom et du nom (« Jean Dupont » → « JD »). */
function initiales_auto(string $prenom, string $nom): string
{
    $l = fn($s) => mb_strtoupper(mb_substr(trim($s), 0, 1));
    return $l($prenom) . $l($nom);
}

function personne_depuis_post(): array
{
    $couleur = (string)($_POST['couleur'] ?? '');
    return [
        'prenom' => post_texte('prenom', 60),
        'nom' => post_texte('nom', 60),
        'initiales' => ($i = post_texte('initiales', 4)) ? mb_strtoupper($i) : null,
        'couleur' => preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur) ? strtoupper($couleur) : null,
        'telephone' => post_texte('telephone', 30),
        'fonction' => post_texte('fonction', 60),
        'commentaire' => post_texte('commentaire', 5000),
    ];
}

function valider_personne(array $d, ?int $id = null): array
{
    $e = [];
    if (!$d['prenom']) $e['prenom'] = 'Le prénom est obligatoire.';
    if (!$d['nom']) $e['nom'] = 'Le nom est obligatoire.';
    if ($d['initiales'] && valeur('SELECT COUNT(*) FROM personnel WHERE initiales = ? AND archive_le IS NULL AND id <> ?', [$d['initiales'], $id ?? 0])) {
        $e['initiales'] = 'Ces initiales sont déjà prises (ajoutez une lettre).';
    }
    if ($d['telephone'] && !preg_match('/^[0-9 +().\/-]{6,30}$/', $d['telephone'])) $e['telephone'] = 'Numéro incorrect.';
    return $e;
}

function enregistrer_personne(array $d, ?int $id = null): int
{
    if (!$d['initiales'] && $d['prenom'] && $d['nom']) {
        $base = initiales_auto($d['prenom'], $d['nom']);
        $ini = $base;
        $n = 2;
        while (valeur('SELECT COUNT(*) FROM personnel WHERE initiales = ? AND archive_le IS NULL AND id <> ?', [$ini, $id ?? 0])) {
            $ini = mb_substr($base, 0, 3) . $n++;
        }
        $d['initiales'] = $ini;
    }
    if ($id) {
        $avant = personne($id);
        mettre_a_jour('personnel', $id, $d);
        noter_changements('personne', $id, $avant, $d);
        return $id;
    }
    $id = inserer('personnel', $d + ['cree_le' => date('Y-m-d H:i:s')]);
    noter_historique('personne', $id, 'creation', null, null, $d['prenom'] . ' ' . $d['nom']);
    return $id;
}

/* ---------- Comptes ---------- */

function appareils_de(int $utilisateurId): array
{
    return lignes('SELECT * FROM appareils WHERE utilisateur_id = ? AND revoque_le IS NULL AND dernier_acces >= ? ORDER BY dernier_acces DESC',
        [$utilisateurId, date('Y-m-d H:i:s', time() - APPAREIL_JOURS * 86400)]);
}

/** Nom lisible d'un téléphone à partir de ce que le navigateur annonce. */
function nom_appareil(?string $ua): string
{
    $ua = (string)$ua;
    if (preg_match('/iPhone|iPad/', $ua)) return 'iPhone ou iPad';
    if (preg_match('/Android[^;]*;\s*([^;)]+?)(?:\sBuild|\))/', $ua, $m)) return 'Android · ' . trim($m[1]);
    if (str_contains($ua, 'Android')) return 'Android';
    if (str_contains($ua, 'Windows')) return 'Ordinateur Windows';
    if (str_contains($ua, 'Macintosh')) return 'Mac';
    return 'Appareil';
}

function nb_gerants_actifs(?int $sauf = null): int
{
    return (int)valeur("SELECT COUNT(*) FROM utilisateurs WHERE role = 'gerant' AND actif = 1 AND id <> ?", [$sauf ?? 0]);
}

/**
 * Qui peut gérer ce compte ?
 * Le gérant gère tous les comptes. Le bureau (droit Personnel / Modifier) gère seulement les comptes Chauffeur :
 * il peut créer l'accès, donner un nouveau mot de passe, déconnecter un téléphone, désactiver.
 */
function peut_gerer_compte(?array $u, string $role = 'chauffeur'): bool
{
    if (est_gerant()) return true;
    return peut('personnel', 'modifier') && $role === 'chauffeur' && (!$u || $u['role'] === 'chauffeur');
}

function valider_mdp(string $mdp): ?string
{
    if (mb_strlen($mdp) < 8) return 'Au moins 8 caractères.';
    if (mb_strlen($mdp) > 200) return 'Trop long.';
    return null;
}

function creer_acces(int $personneId, string $identifiant, string $mdp, string $role): int|array
{
    $e = [];
    $identifiant = trim($identifiant);
    if ($identifiant === '' || mb_strlen($identifiant) > 100) $e['identifiant'] = 'L\'identifiant est obligatoire (100 caractères maximum).';
    elseif (valeur('SELECT COUNT(*) FROM utilisateurs WHERE identifiant = ?', [$identifiant])) $e['identifiant'] = 'Cet identifiant est déjà pris.';
    if ($m = valider_mdp($mdp)) $e['mdp'] = $m;
    if (!isset(ROLES[$role])) $e['role'] = 'Choisissez un rôle.';
    if (valeur('SELECT COUNT(*) FROM utilisateurs WHERE personne_id = ?', [$personneId])) $e['identifiant'] = 'Cette personne a déjà un accès.';
    if ($e) return $e;
    return transaction(function () use ($personneId, $identifiant, $mdp, $role) {
        $uid = inserer('utilisateurs', [
            'personne_id' => $personneId, 'identifiant' => $identifiant, 'mot_de_passe_hash' => password_hash($mdp, PASSWORD_DEFAULT),
            'doit_changer_mdp' => 1, 'role' => $role, 'actif' => 1, 'cree_le' => date('Y-m-d H:i:s'),
        ]);
        if ($role === 'bureau') droits_par_defaut($uid);
        noter_historique('utilisateur', $uid, 'creation', 'role', null, $role);
        noter_historique('personne', $personneId, 'modification', 'acces', null, "$identifiant ($role)");
        return $uid;
    });
}

/** Compte Bureau : tout décoché sauf Consulter. */
function droits_par_defaut(int $uid): void
{
    foreach (array_keys(MODULES) as $m) {
        requete('INSERT IGNORE INTO droits (utilisateur_id, module, ajouter, consulter, modifier, supprimer) VALUES (?, ?, 0, 1, 0, 0)', [$uid, $m]);
    }
}

function droits_de(int $uid): array
{
    $res = [];
    foreach (array_keys(MODULES) as $m) $res[$m] = array_fill_keys(array_keys(ACTIONS), 0);
    foreach (lignes('SELECT * FROM droits WHERE utilisateur_id = ?', [$uid]) as $d) {
        if (!isset($res[$d['module']])) continue;
        foreach (array_keys(ACTIONS) as $a) $res[$d['module']][$a] = (int)$d[$a];
    }
    return $res;
}

/** Enregistre la grille ; chaque case changée est notée dans l'historique (règle 8). */
function enregistrer_droits(int $uid, array $grille): int
{
    $avant = droits_de($uid);
    $changes = 0;
    transaction(function () use ($uid, $grille, $avant, &$changes) {
        foreach (array_keys(MODULES) as $m) {
            $n = [];
            foreach (array_keys(ACTIONS) as $a) $n[$a] = empty($grille[$m][$a]) ? 0 : 1;
            requete('REPLACE INTO droits (utilisateur_id, module, ajouter, consulter, modifier, supprimer) VALUES (?, ?, ?, ?, ?, ?)',
                [$uid, $m, $n['ajouter'], $n['consulter'], $n['modifier'], $n['supprimer']]);
            foreach ($n as $a => $v) {
                if ($avant[$m][$a] !== $v) {
                    noter_historique('utilisateur', $uid, 'droits', MODULES[$m] . ' : ' . mb_strtolower(ACTIONS[$a]), $avant[$m][$a] ? 'oui' : 'non', $v ? 'oui' : 'non');
                    $changes++;
                }
            }
        }
    });
    return $changes;
}

/** Change le rôle et les réglages du chauffeur. Renvoie une erreur ou null. */
function modifier_compte(array $u, string $role, int $peutDevis, string $planning): ?string
{
    if (!isset(ROLES[$role])) return 'Rôle inconnu.';
    if (!isset(PLANNING_VISIBLE[$planning])) return 'Réglage du planning inconnu.';
    if ($u['role'] === 'gerant' && $role !== 'gerant' && nb_gerants_actifs((int)$u['id']) === 0) {
        return 'Impossible : c\'est le dernier gérant. Nommez d\'abord un autre gérant.';
    }
    $d = ['role' => $role, 'peut_devis' => $role === 'chauffeur' ? $peutDevis : 0, 'planning_visible' => $role === 'chauffeur' ? $planning : 'siens'];
    mettre_a_jour('utilisateurs', (int)$u['id'], $d);
    noter_changements('utilisateur', (int)$u['id'], $u, $d);
    if ($role === 'bureau') droits_par_defaut((int)$u['id']);
    return null;
}

function revoquer_appareil(int $appareilId, int $uid): bool
{
    $a = ligne('SELECT * FROM appareils WHERE id = ? AND utilisateur_id = ? AND revoque_le IS NULL', [$appareilId, $uid]);
    if (!$a) return false;
    requete('UPDATE appareils SET revoque_le = NOW() WHERE id = ?', [$appareilId]);
    noter_historique('utilisateur', $uid, 'deconnexion', 'appareil', nom_appareil($a['nom']), null);
    return true;
}

function utilisateurs_liste(): array
{
    return lignes('SELECT u.*, p.prenom, p.nom, p.archive_le AS personne_archivee,
                   (SELECT COUNT(*) FROM appareils a WHERE a.utilisateur_id = u.id AND a.revoque_le IS NULL) AS nb_appareils
                   FROM utilisateurs u JOIN personnel p ON p.id = u.personne_id
                   WHERE u.role <> \'client\' ORDER BY u.actif DESC, FIELD(u.role, \'gerant\', \'bureau\', \'chauffeur\'), p.prenom, p.nom');
}

function sous_menu_parametres(string $actif): string
{
    $html = '<nav class="filtres" aria-label="Paramètres">';
    $liens = ['parametres' => 'Listes', 'utilisateurs' => 'Utilisateurs et droits', 'droits-mia' => 'Droits de Mia'];
    if (!est_gerant()) unset($liens['utilisateurs']);
    foreach ($liens as $p => $t) {
        $html .= '<a class="filtre' . ($actif === $p ? ' actif' : '') . '" href="' . e(url($p)) . '">' . e($t) . '</a>';
    }
    return $html . '</nav>';
}
