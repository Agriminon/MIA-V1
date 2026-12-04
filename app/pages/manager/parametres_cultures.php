<?php
// Paramètres : types de cultures (nom unique, couleur, surnoms).
require_once MIA_RACINE . '/app/lib/parcelles.php';
exiger_manager();
exiger('parametres', 'consulter');

$erreurs = [];
$valeurs = [];
if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    $cid = post_entier('id');
    if ($action === 'enregistrer') {
        exiger('parametres', $cid ? 'modifier' : 'ajouter');
        $d = [
            'nom' => post_texte('nom', 80),
            'couleur' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($_POST['couleur'] ?? '')) ? strtoupper($_POST['couleur']) : null,
            'surnoms' => post_texte('surnoms', 2000),
        ];
        if (!$d['nom']) $erreurs['nom'] = 'Le nom est obligatoire.';
        elseif (valeur('SELECT COUNT(*) FROM types_cultures WHERE nom = ? AND id <> ?', [$d['nom'], $cid ?? 0])) $erreurs['nom'] = 'Cette culture existe déjà.';
        if (!$d['couleur']) $erreurs['couleur'] = 'Choisissez une couleur.';
        if (!$erreurs) {
            if ($cid) {
                $avant = ligne('SELECT * FROM types_cultures WHERE id = ?', [$cid]);
                mettre_a_jour('types_cultures', $cid, $d);
                noter_changements('type_culture', $cid, $avant ?? [], $d);
            } else {
                $cid = inserer('types_cultures', $d);
                noter_historique('type_culture', $cid, 'creation', null, null, $d['nom']);
            }
            flash('Culture enregistrée.');
            rediriger('parametres-cultures');
        }
        $valeurs = $d + ['id' => $cid];
    } elseif ($action === 'archiver' && $cid) {
        exiger('parametres', 'supprimer');
        $enCours = (int)valeur('SELECT COUNT(*) FROM assolements WHERE type_culture_id = ? AND archive_le IS NULL AND fin >= CURDATE()', [$cid]);
        if ($enCours) {
            flash("Impossible : cette culture est utilisée par $enCours assolement(s) en cours ou à venir.", 'erreur');
        } else {
            requete('UPDATE types_cultures SET archive_le = NOW() WHERE id = ?', [$cid]);
            noter_historique('type_culture', $cid, 'archivage');
            flash('Culture archivée.');
        }
        rediriger('parametres-cultures');
    } elseif ($action === 'desarchiver' && $cid) {
        exiger('parametres', 'supprimer');
        requete('UPDATE types_cultures SET archive_le = NULL WHERE id = ?', [$cid]);
        noter_historique('type_culture', $cid, 'desarchivage');
        rediriger('parametres-cultures');
    }
}
$modifier = isset($_GET['id']) ? ligne('SELECT * FROM types_cultures WHERE id = ?', [(int)$_GET['id']]) : null;
page('manager/parametres_cultures', [
    'titre' => 'Types de cultures', 'menu_actif' => 'parametres',
    'cultures' => types_cultures(true), 'erreurs' => $erreurs,
    'valeurs' => $valeurs ?: ($modifier ?? ['couleur' => '#6FCF73']),
]);
