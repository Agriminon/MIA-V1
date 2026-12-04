<?php
// Fiche 6 : rôle, réglages et droits d'un compte (gérant seulement).
require_once MIA_RACINE . '/app/lib/personnel.php';
exiger_manager();
if (!est_gerant()) exiger('__gerant__');
$id = (int)($_GET['id'] ?? 0);
$u = utilisateur($id);
if (!$u || $u['role'] === 'client') introuvable('Compte introuvable.');

if (est_post()) {
    verifier_csrf();
    switch ((string)($_POST['action'] ?? '')) {
        case 'compte':
            $err = modifier_compte($u, (string)($_POST['role'] ?? ''), post_case('peut_devis'), (string)($_POST['planning_visible'] ?? 'siens'));
            flash($err ?? 'Rôle et réglages enregistrés.', $err ? 'erreur' : 'ok');
            break;
        case 'droits':
            if ($u['role'] === 'bureau') {
                $n = enregistrer_droits($id, (array)($_POST['droits'] ?? []));
                flash($n ? "Droits enregistrés ($n changement" . ($n > 1 ? 's' : '') . ').' : 'Aucun changement.');
            }
            break;
        case 'copier':
            $source = post_entier('source_id');
            if ($u['role'] === 'bureau' && $source && $source !== $id && valeur("SELECT COUNT(*) FROM utilisateurs WHERE id = ? AND role = 'bureau'", [$source])) {
                $n = enregistrer_droits($id, droits_de($source));
                $nomSource = valeur("SELECT CONCAT(p.prenom, ' ', p.nom) FROM utilisateurs u JOIN personnel p ON p.id = u.personne_id WHERE u.id = ?", [$source]);
                noter_historique('utilisateur', $id, 'droits', 'copie', null, 'copiés de ' . $nomSource);
                flash("Droits copiés de $nomSource ($n changement" . ($n > 1 ? 's' : '') . ').');
            } else {
                flash('Choisissez un autre compte Bureau.', 'erreur');
            }
            break;
    }
    rediriger('utilisateur', ['id' => $id]);
}

$autresBureau = array_column(lignes("SELECT u.id, CONCAT(p.prenom, ' ', p.nom) AS n FROM utilisateurs u JOIN personnel p ON p.id = u.personne_id WHERE u.role = 'bureau' AND u.id <> ? ORDER BY p.prenom", [$id]), 'n', 'id');
page('manager/utilisateur', [
    'titre' => $u['prenom'] . ' ' . $u['nom'], 'menu_actif' => 'parametres', 'u' => $u,
    'droits' => droits_de($id), 'autresBureau' => $autresBureau,
    'historique' => historique_de('utilisateur', $id, 100),
]);
