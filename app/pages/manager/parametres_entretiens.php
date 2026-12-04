<?php
// Fiche 11 : types d'entretien et citernes (Paramètres).
require_once MIA_RACINE . '/app/lib/entretiens.php';
exiger_manager();
exiger('parametres', 'consulter');
if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    $quoi = ($_POST['quoi'] ?? '') === 'citerne' ? 'citerne' : 'type';
    $table = $quoi === 'citerne' ? 'citernes' : 'entretiens_types';
    $fid = post_entier('id');
    if ($action === 'enregistrer') {
        exiger('parametres', $fid ? 'modifier' : 'ajouter');
        $d = ['nom' => post_texte('nom', 60)];
        if ($quoi === 'citerne') {
            $cap = lire_nombre($_POST['capacite_l'] ?? '');
            $d['capacite_l'] = $cap !== null && $cap > 0 ? (int)round($cap) : null;
            $d['carburant'] = post_texte('carburant', 40) ?: 'Gasoil';
        }
        if (!$d['nom']) flash('Le nom est obligatoire.', 'erreur');
        elseif (valeur("SELECT COUNT(*) FROM $table WHERE nom = ? AND id <> ?", [$d['nom'], $fid ?? 0])) flash('Ce nom existe déjà.', 'erreur');
        else {
            if ($fid) {
                $avant = ligne("SELECT * FROM $table WHERE id = ?", [$fid]);
                mettre_a_jour($table, $fid, $d);
                noter_changements($quoi === 'citerne' ? 'citerne' : 'entretien_type', $fid, $avant ?? [], $d);
            } else {
                $fid = inserer($table, $d);
                noter_historique($quoi === 'citerne' ? 'citerne' : 'entretien_type', $fid, 'creation', null, null, $d['nom']);
            }
            flash($quoi === 'citerne' ? 'Citerne enregistrée.' : 'Type enregistré.');
        }
    } elseif (in_array($action, ['archiver', 'desarchiver'], true) && $fid) {
        exiger('parametres', 'supprimer');
        requete("UPDATE $table SET archive_le = " . ($action === 'archiver' ? 'NOW()' : 'NULL') . ' WHERE id = ?', [$fid]);
        noter_historique($quoi === 'citerne' ? 'citerne' : 'entretien_type', $fid, $action === 'archiver' ? 'archivage' : 'desarchivage');
        flash($action === 'archiver' ? 'Archivé. Il n\'est plus proposé, l\'historique reste.' : 'Désarchivé.');
    }
    rediriger('parametres-entretiens');
}
$modifType = isset($_GET['type']) ? ligne('SELECT * FROM entretiens_types WHERE id = ?', [(int)$_GET['type']]) : null;
$modifCiterne = isset($_GET['citerne']) ? ligne('SELECT * FROM citernes WHERE id = ?', [(int)$_GET['citerne']]) : null;
page('manager/parametres_entretiens', ['titre' => 'Entretiens et citernes', 'menu_actif' => 'parametres',
    'types' => types_entretien(true), 'citernes' => citernes(true), 'vt' => $modifType ?? [], 'vc' => $modifCiterne ?? []]);
