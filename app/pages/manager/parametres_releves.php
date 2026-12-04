<?php
// Fiche 10 : types de relevé d'heures (Paramètres).
require_once MIA_RACINE . '/app/lib/releves.php';
exiger_manager();
exiger('parametres', 'consulter');
if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    $tid = post_entier('id');
    if ($action === 'enregistrer') {
        exiger('parametres', $tid ? 'modifier' : 'ajouter');
        $nom = post_texte('nom', 60);
        $ordre = (int)($_POST['ordre'] ?? 0);
        if (!$nom) flash('Le nom est obligatoire.', 'erreur');
        elseif (valeur('SELECT COUNT(*) FROM releves_types WHERE nom = ? AND id <> ?', [$nom, $tid ?? 0])) flash('Ce type existe déjà.', 'erreur');
        elseif ($tid && $tid === type_travail_id() && $nom !== 'Travail') flash('Le type « Travail » sert au mobile : il garde son nom.', 'erreur');
        else {
            if ($tid) {
                $avant = ligne('SELECT nom, ordre FROM releves_types WHERE id = ?', [$tid]);
                mettre_a_jour('releves_types', $tid, ['nom' => $nom, 'ordre' => $ordre]);
                noter_changements('releve_type', $tid, $avant ?? [], ['nom' => $nom, 'ordre' => $ordre]);
            } else {
                $tid = inserer('releves_types', ['nom' => $nom, 'ordre' => $ordre ?: 99]);
                noter_historique('releve_type', $tid, 'creation', null, null, $nom);
            }
            flash('Type enregistré.');
        }
    } elseif (in_array($action, ['archiver', 'desarchiver'], true) && $tid) {
        exiger('parametres', 'supprimer');
        if ($action === 'archiver' && $tid === type_travail_id()) flash('Le type « Travail » ne peut pas être archivé.', 'erreur');
        else {
            requete('UPDATE releves_types SET archive_le = ' . ($action === 'archiver' ? 'NOW()' : 'NULL') . ' WHERE id = ?', [$tid]);
            noter_historique('releve_type', $tid, $action === 'archiver' ? 'archivage' : 'desarchivage');
            flash($action === 'archiver' ? 'Type archivé. Les anciens relevés le gardent.' : 'Type désarchivé.');
        }
    }
    rediriger('parametres-releves');
}
$modif = isset($_GET['id']) ? ligne('SELECT * FROM releves_types WHERE id = ?', [(int)$_GET['id']]) : null;
page('manager/parametres_releves', ['titre' => 'Types de relevé', 'menu_actif' => 'parametres', 'types' => types_releves(true), 'v' => $modif ?? []]);
