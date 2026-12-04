<?php
// Fiche 6 : fiche d'une personne et son bloc « Accès à Mia ».
require_once MIA_RACINE . '/app/lib/personnel.php';
exiger_manager();
exiger('personnel', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$p = personne($id);
if (!$p) introuvable('Personne introuvable.');
$u = $p['utilisateur_id'] ? utilisateur((int)$p['utilisateur_id']) : null;
$erreursAcces = [];

if (est_post()) {
    verifier_csrf();
    if (traiter_actions_communes('personne', $id, 'personnel')) rediriger('personne', ['id' => $id, 'onglet' => $_POST['onglet'] ?? 'infos']);
    $action = (string)($_POST['action'] ?? '');
    $refuser = function () { http_response_code(403); page('erreur', ['titre' => 'Accès refusé', 'message' => "Seul le gérant peut gérer ce compte."]); exit; };
    switch ($action) {
        case 'creer_acces':
            $role = (string)($_POST['role'] ?? 'chauffeur');
            if ($u || !peut_gerer_compte(null, $role)) $refuser();
            $r = creer_acces($id, (string)($_POST['identifiant'] ?? ''), (string)($_POST['mdp'] ?? ''), $role);
            if (is_array($r)) { $erreursAcces = $r; break; }
            flash('Accès créé. Donnez l\'identifiant et le mot de passe provisoire à la personne : Mia lui demandera d\'en choisir un nouveau.');
            rediriger('personne', ['id' => $id]);
        case 'nouveau_mdp':
            if (!$u || !peut_gerer_compte($u)) $refuser();
            $mdp = (string)($_POST['mdp'] ?? '');
            if ($m = valider_mdp($mdp)) { $erreursAcces['nouveau_mdp'] = $m; break; }
            requete('UPDATE utilisateurs SET mot_de_passe_hash = ?, doit_changer_mdp = 1, essais_rates = 0, bloque_jusqua = NULL WHERE id = ?', [password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
            noter_historique('utilisateur', (int)$u['id'], 'modification', 'mot_de_passe', null, 'provisoire');
            flash('Nouveau mot de passe provisoire enregistré. Dictez-le à la personne.');
            rediriger('personne', ['id' => $id]);
        case 'desactiver':
        case 'activer':
            if (!$u || !peut_gerer_compte($u)) $refuser();
            if ($action === 'desactiver' && $u['role'] === 'gerant' && nb_gerants_actifs((int)$u['id']) === 0) {
                flash('Impossible : c\'est le dernier gérant actif.', 'erreur');
                rediriger('personne', ['id' => $id]);
            }
            if ($action === 'desactiver' && (int)$u['id'] === moi_id()) {
                flash('Vous ne pouvez pas désactiver votre propre accès.', 'erreur');
                rediriger('personne', ['id' => $id]);
            }
            requete('UPDATE utilisateurs SET actif = ? WHERE id = ?', [$action === 'activer' ? 1 : 0, $u['id']]);
            if ($action === 'desactiver') requete('UPDATE appareils SET revoque_le = NOW() WHERE utilisateur_id = ? AND revoque_le IS NULL', [$u['id']]);
            noter_historique('utilisateur', (int)$u['id'], 'modification', 'actif', (string)$u['actif'], $action === 'activer' ? '1' : '0');
            flash($action === 'activer' ? 'Accès réactivé.' : 'Accès désactivé. Ses téléphones sont déconnectés ; ses travaux restent à son nom.');
            rediriger('personne', ['id' => $id]);
        case 'deconnecter':
            if (!$u || !peut_gerer_compte($u)) $refuser();
            if (revoquer_appareil(post_entier('appareil_id') ?? 0, (int)$u['id'])) flash('Téléphone déconnecté.');
            rediriger('personne', ['id' => $id]);
        case 'compte':
            if (!$u || !est_gerant()) $refuser();
            $err = modifier_compte($u, (string)($_POST['role'] ?? ''), post_case('peut_devis'), (string)($_POST['planning_visible'] ?? 'siens'));
            flash($err ?? 'Réglages du compte enregistrés.', $err ? 'erreur' : 'ok');
            rediriger('personne', ['id' => $id]);
        case 'archiver':
            exiger('personnel', 'supprimer');
            if ($u && $u['actif'] && $u['role'] === 'gerant' && nb_gerants_actifs((int)$u['id']) === 0) {
                flash('Impossible : c\'est le dernier gérant actif.', 'erreur');
                rediriger('personne', ['id' => $id]);
            }
            transaction(function () use ($id, $u) {
                requete('UPDATE personnel SET archive_le = NOW() WHERE id = ?', [$id]);
                noter_historique('personne', $id, 'archivage');
                if ($u && $u['actif']) {
                    requete('UPDATE utilisateurs SET actif = 0 WHERE id = ?', [$u['id']]);
                    requete('UPDATE appareils SET revoque_le = NOW() WHERE utilisateur_id = ? AND revoque_le IS NULL', [$u['id']]);
                    noter_historique('utilisateur', (int)$u['id'], 'modification', 'actif', '1', '0');
                }
            });
            flash('Personne archivée. Son accès à Mia est désactivé ; ses travaux restent à son nom.');
            rediriger('personne', ['id' => $id]);
        case 'desarchiver':
            exiger('personnel', 'supprimer');
            requete('UPDATE personnel SET archive_le = NULL WHERE id = ?', [$id]);
            noter_historique('personne', $id, 'desarchivage');
            flash('Personne désarchivée. Réactivez son accès si besoin.');
            rediriger('personne', ['id' => $id]);
    }
}

$onglets = ['infos' => 'Infos', 'travaux' => 'Travaux', 'heures' => 'Heures', 'statistiques' => 'Statistiques', 'notes' => 'Notes', 'fichiers' => 'Fichiers', 'historique' => 'Historique'];
$onglet = array_key_exists($_GET['onglet'] ?? '', $onglets) ? $_GET['onglet'] : 'infos';
$donnees = ['titre' => $p['prenom'] . ' ' . $p['nom'], 'menu_actif' => 'personnel', 'p' => $p, 'u' => $u, 'onglets' => $onglets, 'onglet' => $onglet, 'erreursAcces' => $erreursAcces];
if ($onglet === 'infos' && $u) $donnees['appareils'] = appareils_de((int)$u['id']);
if ($onglet === 'travaux') { require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $donnees['travaux'] = peut('travaux_realises') || peut('travaux_a_valider') ? chercher_travaux(['onglet' => 'tous', 'ouvrier_id' => $id, 'limite' => 200]) : []; }
if ($onglet === 'notes') $donnees['notes'] = notes_de('personne', $id);
if ($onglet === 'fichiers') $donnees['fichiers'] = fichiers_de('personne', $id);
if ($onglet === 'historique') {
    $h = historique_de('personne', $id, 200);
    if ($u) { $h = array_merge($h, historique_de('utilisateur', (int)$u['id'], 200)); usort($h, fn($a, $b) => strcmp($b['le'], $a['le'])); }
    $donnees['historique'] = $h;
}
page('manager/personne', $donnees);
