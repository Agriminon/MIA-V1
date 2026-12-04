<?php
// Fiche 17 : réglages de facturation (échéance, suppléments mazout, coordonnées de l'entreprise).
require_once MIA_RACINE . '/app/lib/proforma.php';
exiger_manager();
exiger('parametres', 'consulter');
$enregistrer = function (string $cle, string $v, string $libelle): void {
    $av = (string)parametre($cle, '');
    if ($av === $v) return;
    requete('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)', [$cle, $v]);
    noter_historique('parametres', 0, 'modification', $libelle, $av, $v);
};
if (est_post()) {
    verifier_csrf();
    exiger('parametres', 'modifier');
    $j = (int)($_POST['echeance_jours'] ?? -1);
    if ($j < 0 || $j > 365) { flash('L\'échéance doit être entre 0 et 365 jours.', 'erreur'); rediriger('parametres-facturation'); }
    $sup = [];
    foreach ((array)($_POST['s_nom'] ?? []) as $i => $nom) {
        $nom = mb_substr(trim((string)$nom), 0, 100);
        if ($nom === '') continue;
        $prix = lire_nombre($_POST['s_prix'][$i] ?? '');
        if ($prix !== null && $prix < 0) { flash('Un prix de supplément ne peut pas être négatif.', 'erreur'); rediriger('parametres-facturation'); }
        $sup[] = ['nom' => $nom, 'prix' => $prix === null ? null : round($prix, 4)];
    }
    $enregistrer('echeance_jours', (string)$j, 'Échéance (jours)');
    $enregistrer('supplements_mazout', json_encode($sup, JSON_UNESCAPED_UNICODE), 'Suppléments mazout');
    foreach (['entreprise_nom' => 'Nom de l\'entreprise', 'entreprise_adresse' => 'Adresse de l\'entreprise', 'entreprise_tva' => 'N° TVA de l\'entreprise', 'entreprise_iban' => 'IBAN'] as $cle => $lib) {
        $enregistrer($cle, (string)post_texte($cle, $cle === 'entreprise_adresse' ? 300 : 100), $lib);
    }
    flash('Réglages enregistrés.');
    rediriger('parametres-facturation');
}
$e = entreprise();
page('manager/parametres_facturation', ['titre' => 'Facturation', 'menu_actif' => 'parametres', 'jours' => echeance_jours(), 'supplements' => supplements_mazout(),
    'entreprise' => ['nom' => (string)parametre('entreprise_nom', '')] + $e]);
