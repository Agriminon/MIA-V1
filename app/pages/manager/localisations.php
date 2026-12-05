<?php
// Fiche 19 (A) : Matériel > Localisations : les boîtiers Karnott, leur dernière position et activité, import d'un fichier d'activités.
require_once MIA_RACINE . '/app/lib/karnott.php';
exiger_manager();
exiger('tracteurs', 'consulter');
if (est_post()) {
    verifier_csrf();
    exiger('tracteurs', 'modifier');
    $f = $_FILES['fichier'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) { flash('Choisissez un fichier CSV (10 Mo maximum).', 'erreur'); rediriger('localisations'); }
    [$ajout, $ignore, $err] = importer_activites($f['tmp_name']);
    flash("$ajout activité(s) ajoutée(s)" . ($ignore ? ", $ignore déjà connue(s)" : '') . '.' . ($err ? ' ' . implode(' ', $err) : ''), $err && !$ajout ? 'erreur' : 'ok');
    rediriger('localisations');
}
synchroniser_boitiers();
page('manager/localisations', ['titre' => 'Localisations', 'menu_actif' => 'materiel', 'boitiers' => boitiers_liste()]);
