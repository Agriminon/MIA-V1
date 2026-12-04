<?php
// Données de démo FICTIVES : outils (fiche 4).
require_once MIA_RACINE . '/app/lib/outils_lib.php';

$demo_outil = function (array $o, array $quantites, array $listes = []): int {
    $id = enregistrer_outil($o + ['marque_nom' => null, 'tva_reelle' => 6.0, 'tva_forfait' => 6.0, 'compte_compta' => null,
        'stats_seulement' => 0, 'surnoms' => null, 'commentaire' => null]);
    $qids = [];
    foreach ($quantites as $pos => [$unite, $type, $pas, $oblig, $prix]) {
        $qids[$pos] = inserer('outils_quantites', ['outil_id' => $id, 'position' => $pos, 'unite_id' => unite_id($unite),
            'type' => $type, 'pas' => $pas, 'obligatoire' => $oblig, 'prix_base' => $prix, 'a_facturer' => 1]);
    }
    foreach ($listes as $pos => [$libelle, $oblig, $valeurs]) {
        $lid = inserer('outils_listes', ['outil_id' => $id, 'position' => $pos, 'libelle' => $libelle, 'obligatoire' => $oblig]);
        foreach ($valeurs as $i => [$lib, $supplements]) {
            $vid = inserer('outils_valeurs', ['liste_id' => $lid, 'libelle' => $lib, 'ordre' => $i + 1]);
            foreach ($supplements as $qpos => $sup) {
                inserer('outils_valeurs_prix', ['valeur_id' => $vid, 'quantite_id' => $qids[$qpos], 'supplement' => $sup]);
            }
        }
    }
    return $id;
};

$demo_outil(['nom' => 'Herse rotative 4 m', 'type_travail' => 'Hersage', 'marque_nom' => 'Kuhn', 'surnoms' => "la herse\nhersage"],
    [1 => ['ha', 'surface', 0.10, 1, 55]],
    [1 => ['Profondeur', 0, [['Normale', []], ['Profonde', [1 => 8]]]]]);

$presse = $demo_outil(['nom' => 'Presse à balles rondes', 'type_travail' => 'Pressage', 'marque_nom' => 'Claas', 'surnoms' => "la presse\npressage"],
    [1 => ['ballots', 'autre', 1.00, 1, 6.5], 2 => ['ha', 'surface', 0.10, 0, null]],
    [1 => ['Filet', 1, [['Filet', [1 => 0.5]], ['Ficelle', []]]]]);

$chargeur = $demo_outil(['nom' => 'Chargement télescopique', 'type_travail' => 'Chargement', 'surnoms' => "chargement\ncharger"],
    [1 => ['heures', 'duree', 0.25, 1, 65]]);

// Prix spécial : le Manitou facture 5 € de plus par heure.
$manitou = valeur("SELECT id FROM tracteurs WHERE nom = 'Manitou'");
if ($manitou) {
    $q = valeur('SELECT id FROM outils_quantites WHERE outil_id = ? AND position = 1', [$chargeur]);
    inserer('outils_prix_tracteurs', ['outil_id' => $chargeur, 'tracteur_id' => $manitou, 'quantite_id' => $q, 'supplement' => 5]);
    requete('UPDATE tracteurs SET outil_habituel_id = ? WHERE id = ?', [$chargeur, $manitou]);
}
// Prix spécial client : le premier client de la démo paie 0,50 € de moins par ballot.
$client = valeur('SELECT id FROM clients WHERE archive_le IS NULL ORDER BY id LIMIT 1');
if ($client) {
    $q = valeur('SELECT id FROM outils_quantites WHERE outil_id = ? AND position = 1', [$presse]);
    inserer('outils_prix_clients', ['outil_id' => $presse, 'client_id' => $client, 'quantite_id' => $q, 'supplement' => -0.5]);
}

$demo_outil(['nom' => 'Semoir à maïs', 'type_travail' => 'Semis maïs', 'surnoms' => "le semoir\nsemis"],
    [1 => ['ha', 'surface', 0.10, 1, 70]]);
$demo_outil(['nom' => 'Pulvérisateur', 'type_travail' => 'Pulvérisation', 'surnoms' => "le pulvé\npulvé"],
    [1 => ['ha', 'surface', 0.10, 1, 28], 2 => ['litres', 'autre', 1.00, 0, null]]);
