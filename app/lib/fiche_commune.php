<?php
// Ce que toutes les fiches partagent : onglets Notes, Fichiers et Historique, archivage.
declare(strict_types=1);

const FICHIERS_TAILLE_MAX = 20 * 1024 * 1024; // 20 Mo
const FICHIERS_TYPES = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic',
    'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'csv' => 'text/csv', 'txt' => 'text/plain', 'kml' => 'application/vnd.google-earth.kml+xml',
];

/**
 * Traite les actions communes envoyées depuis une fiche (note, fichier).
 * Renvoie true si une action a été faite (la page doit alors rediriger).
 */
function traiter_actions_communes(string $fiche, int $ficheId, string $module): bool
{
    $action = (string)($_POST['action'] ?? '');
    switch ($action) {
        case 'ajouter_note':
            exiger($module, 'modifier');
            $texte = post_texte('texte', 5000);
            if ($texte === null) {
                flash('La note est vide.', 'erreur');
                return true;
            }
            $id = inserer('notes', ['fiche' => $fiche, 'fiche_id' => $ficheId, 'texte' => $texte, 'auteur_id' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            noter_historique($fiche, $ficheId, 'note', null, null, mb_substr($texte, 0, 200));
            flash('Note ajoutée.');
            return true;

        case 'archiver_note':
            exiger($module, 'supprimer');
            requete('UPDATE notes SET archive_le = NOW() WHERE id = ? AND fiche = ? AND fiche_id = ?', [post_entier('note_id'), $fiche, $ficheId]);
            noter_historique($fiche, $ficheId, 'archivage', 'note', null, (string)post_entier('note_id'));
            flash('Note archivée.');
            return true;

        case 'envoyer_fichier':
            exiger($module, 'modifier');
            $r = enregistrer_fichier_envoye($fiche, $ficheId, $_FILES['fichier'] ?? null);
            flash($r === true ? 'Fichier ajouté.' : $r, $r === true ? 'ok' : 'erreur');
            return true;

        case 'archiver_fichier':
            exiger($module, 'supprimer');
            requete('UPDATE fichiers SET archive_le = NOW() WHERE id = ? AND fiche = ? AND fiche_id = ?', [post_entier('fichier_id'), $fiche, $ficheId]);
            noter_historique($fiche, $ficheId, 'archivage', 'fichier', null, (string)post_entier('fichier_id'));
            flash('Fichier archivé.');
            return true;
    }
    return false;
}

/** Enregistre un fichier envoyé. Renvoie true ou un message d'erreur. */
function enregistrer_fichier_envoye(string $fiche, int $ficheId, ?array $f): bool|string
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Choisissez un fichier.';
    if ($f['error'] !== UPLOAD_ERR_OK) return "Le fichier n'a pas pu être envoyé.";
    if ($f['size'] > FICHIERS_TAILLE_MAX) return 'Fichier trop lourd (20 Mo maximum).';
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if (!isset(FICHIERS_TYPES[$ext])) return 'Type de fichier non accepté.';
    $dossier = sprintf('%s/%s', $fiche, date('Y/m'));
    $chemin = $dossier . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
    $complet = MIA_RACINE . '/fichiers/' . $chemin;
    if (!is_dir(dirname($complet)) && !mkdir(dirname($complet), 0750, true)) return "Impossible d'enregistrer le fichier.";
    if (!move_uploaded_file($f['tmp_name'], $complet)) return "Impossible d'enregistrer le fichier.";
    $id = inserer('fichiers', [
        'fiche' => $fiche, 'fiche_id' => $ficheId,
        'nom_origine' => mb_substr(basename((string)$f['name']), 0, 255),
        'chemin' => $chemin, 'type_mime' => FICHIERS_TYPES[$ext], 'taille' => (int)$f['size'],
        'auteur_id' => moi_id(), 'cree_le' => date('Y-m-d H:i:s'),
    ]);
    noter_historique($fiche, $ficheId, 'fichier', null, null, $f['name']);
    return true;
}

function notes_de(string $fiche, int $ficheId): array
{
    return lignes(
        "SELECT n.*, CONCAT(p.prenom, ' ', p.nom) AS auteur
         FROM notes n LEFT JOIN utilisateurs u ON u.id = n.auteur_id LEFT JOIN personnel p ON p.id = u.personne_id
         WHERE n.fiche = ? AND n.fiche_id = ? AND n.archive_le IS NULL ORDER BY n.cree_le DESC",
        [$fiche, $ficheId]
    );
}

function fichiers_de(string $fiche, int $ficheId): array
{
    return lignes(
        "SELECT f.*, CONCAT(p.prenom, ' ', p.nom) AS auteur
         FROM fichiers f LEFT JOIN utilisateurs u ON u.id = f.auteur_id LEFT JOIN personnel p ON p.id = u.personne_id
         WHERE f.fiche = ? AND f.fiche_id = ? AND f.archive_le IS NULL ORDER BY f.cree_le DESC",
        [$fiche, $ficheId]
    );
}

/** Vrai si la table existe (pour les colonnes qui arrivent avec une fiche plus tard). */
function table_existe(string $table): bool
{
    static $cache = [];
    return $cache[$table] ??= (bool)valeur(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
        [$table]
    );
}

/** Libellés lisibles des champs, pour l'onglet Historique. */
function libelle_champ(string $champ): string
{
    return str_replace('_', ' ', $champ);
}
