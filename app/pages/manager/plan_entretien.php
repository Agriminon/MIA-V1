<?php
// Fiche 11 : une ligne du plan d'entretien d'un tracteur ou d'un outil (ajouter, modifier, archiver).
require_once MIA_RACINE . '/app/lib/entretiens.php';
exiger_manager();
$id = (int)($_GET['id'] ?? 0);
$plan = $id ? plan_entretien($id) : null;
if ($id && !$plan) introuvable('Ligne de plan introuvable.');
$mat = $plan ? [$plan['materiel_type'], (int)$plan['materiel_id']] : lire_materiel((string)($_GET['materiel'] ?? ''));
if (!$mat) introuvable('Matériel introuvable.');
exiger('entretiens', $plan ? 'modifier' : 'ajouter');
$retour = materiel_url($mat[0], $mat[1]);

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? 'enregistrer');
    if ($plan && in_array($action, ['archiver', 'desarchiver'], true)) {
        exiger('entretiens', 'supprimer');
        requete('UPDATE plans_entretien SET archive_le = ' . ($action === 'archiver' ? 'NOW()' : 'NULL') . ' WHERE id = ?', [$id]);
        noter_historique($mat[0], $mat[1], 'modification', "Plan d'entretien", $plan['type_nom'], $action === 'archiver' ? 'retiré' : 'remis');
        flash($action === 'archiver' ? 'Ligne retirée du plan. Les entretiens faits restent.' : 'Ligne remise dans le plan.');
        header('Location: ' . $retour); exit;
    }
    $d = plan_depuis_post();
    $erreurs = erreurs_plan($d);
    if (!$erreurs && valeur('SELECT COUNT(*) FROM plans_entretien WHERE materiel_type = ? AND materiel_id = ? AND type_id = ? AND archive_le IS NULL AND id <> ?', [$mat[0], $mat[1], $d['type_id'], $id])) {
        $erreurs[] = 'Ce type est déjà dans le plan de ce matériel.';
    }
    if ($erreurs) {
        flash(implode(' ', $erreurs), 'erreur');
        $_SESSION['plan_saisie'] = $_POST;
        rediriger('plan-entretien', $plan ? ['id' => $id] : ['materiel' => $mat[0] . ':' . $mat[1]]);
    }
    enregistrer_plan($mat[0], $mat[1], $d, $plan ? $id : null);
    flash("Plan d'entretien enregistré.");
    header('Location: ' . $retour); exit;
}
$saisie = $_SESSION['plan_saisie'] ?? null;
unset($_SESSION['plan_saisie']);
$v = $saisie ?? ($plan ?? ['prevenir_h' => 50, 'prevenir_jours' => 7, 'depart_date' => date('Y-m-d'),
    'depart_compteur' => $mat[0] === 'tracteur' ? valeur('SELECT compteur_h FROM tracteurs WHERE id = ?', [$mat[1]]) : null, 'produits' => []]);
page('manager/plan_entretien', [
    'titre' => "Plan d'entretien", 'menu_actif' => 'materiel', 'plan' => $plan, 'v' => $v, 'mat' => $mat, 'retour' => $retour,
    'materiel_nom' => materiel_nom($mat[0], $mat[1]), 'types' => types_entretien(), 'tous_produits' => choix_produits(),
]);
