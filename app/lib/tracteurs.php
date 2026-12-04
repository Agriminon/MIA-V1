<?php
// Fiche 3 : Tracteurs (et machines automotrices).
declare(strict_types=1);

const GENRES_TRACTEUR = ['tracteur' => 'Tracteur', 'automotrice' => 'Automotrice', 'chargeur' => 'Chargeur', 'camion' => 'Camion', 'autre' => 'Autre'];
const ETATS_TRACTEUR = ['service' => 'En service', 'atelier' => "À l'atelier"];

function tracteur(int $id): ?array
{
    $avecOutils = table_existe('outils');
    return ligne(
        'SELECT t.*, m.nom AS marque_nom' . ($avecOutils ? ', o.nom AS outil_habituel_nom' : ', NULL AS outil_habituel_nom') . '
         FROM tracteurs t LEFT JOIN marques m ON m.id = t.marque_id' .
        ($avecOutils ? ' LEFT JOIN outils o ON o.id = t.outil_habituel_id' : '') . ' WHERE t.id = ?',
        [$id]
    );
}

function marques(): array
{
    return array_column(lignes('SELECT id, nom FROM marques ORDER BY nom'), 'nom', 'id');
}

/** Renvoie l'id de la marque, en la créant si on vient de la taper. */
function marque_id(?string $nom): ?int
{
    if ($nom === null) return null;
    $id = valeur('SELECT id FROM marques WHERE nom = ?', [$nom]);
    return $id ? (int)$id : inserer('marques', ['nom' => mb_substr($nom, 0, 60)]);
}

function tracteur_depuis_post(): array
{
    $annee = post_texte('annee', 4);
    $compteur = lire_nombre($_POST['compteur_h'] ?? '');
    $heures = lire_nombre($_POST['heures_dispo_jour'] ?? '');
    return [
        'nom' => post_texte('nom', 60),
        'marque_nom' => post_texte('marque', 60),
        'modele' => post_texte('modele', 60),
        'annee' => $annee,
        'genre' => post_texte('genre', 20) ?? 'tracteur',
        'compteur_h' => $compteur,
        'etat' => post_texte('etat', 10) ?? 'service',
        'heures_dispo_jour' => $heures,
        'outil_habituel_id' => post_entier('outil_habituel_id'),
        'surnoms' => post_texte('surnoms', 2000),
        'boitier_id' => post_texte('boitier_id', 60),
        'commentaire' => post_texte('commentaire', 5000),
    ];
}

function valider_tracteur(array $d, ?int $id = null): array
{
    $e = [];
    if (!$d['nom']) $e['nom'] = 'Le nom est obligatoire.';
    elseif (valeur('SELECT COUNT(*) FROM tracteurs WHERE nom = ? AND archive_le IS NULL AND id <> ?', [$d['nom'], $id ?? 0])) $e['nom'] = 'Un tracteur actif porte déjà ce nom.';
    if ($d['annee'] !== null && (!preg_match('/^\d{4}$/', $d['annee']) || (int)$d['annee'] < 1900 || (int)$d['annee'] > (int)date('Y') + 1)) $e['annee'] = 'Année sur 4 chiffres.';
    if (!isset(GENRES_TRACTEUR[$d['genre']])) $e['genre'] = 'Choisissez un genre.';
    if (!isset(ETATS_TRACTEUR[$d['etat']])) $e['etat'] = 'Choisissez un état.';
    if ($d['compteur_h'] !== null && ($d['compteur_h'] < 0 || $d['compteur_h'] > 9999999)) $e['compteur_h'] = 'Compteur incorrect.';
    if ($d['heures_dispo_jour'] !== null && ($d['heures_dispo_jour'] < 0 || $d['heures_dispo_jour'] > 24)) $e['heures_dispo_jour'] = 'Entre 0 et 24 heures.';
    if ($d['outil_habituel_id'] && (!table_existe('outils') || !valeur('SELECT COUNT(*) FROM outils WHERE id = ?', [$d['outil_habituel_id']]))) $e['outil_habituel_id'] = 'Outil introuvable.';
    return $e;
}

/** Avertit si le compteur recule (changement de compteur possible : on ne bloque pas). */
function avertissement_compteur(?array $avant, ?float $nouveau): ?string
{
    if ($avant && $nouveau !== null && $avant['compteur_h'] !== null && $nouveau < (float)$avant['compteur_h']) {
        return 'Le dernier compteur était ' . nombre_fr($avant['compteur_h'], 0) . ' h.';
    }
    return null;
}

function enregistrer_tracteur(array $d, ?int $id = null): int
{
    $d['marque_id'] = marque_id($d['marque_nom']);
    unset($d['marque_nom']);
    if ($id) {
        $avant = tracteur($id);
        mettre_a_jour('tracteurs', $id, $d);
        noter_changements('tracteur', $id, $avant, $d);
        return $id;
    }
    $d['cree_par'] = moi_id();
    $d['cree_le'] = date('Y-m-d H:i:s');
    $id = inserer('tracteurs', $d);
    noter_historique('tracteur', $id, 'creation', null, null, $d['nom']);
    return $id;
}

function chercher_tracteurs(string $q, string $filtre = 'service', string $tri = 'nom', string $sens = 'asc'): array
{
    $where = [];
    $params = [];
    if ($filtre === 'archives') $where[] = 't.archive_le IS NOT NULL';
    else {
        $where[] = 't.archive_le IS NULL';
        if ($filtre === 'service') $where[] = "t.etat = 'service'";
        if ($filtre === 'atelier') $where[] = "t.etat = 'atelier'";
    }
    if (trim($q) !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($q)) . '%';
        $where[] = '(t.nom LIKE ? OR m.nom LIKE ? OR t.modele LIKE ? OR t.surnoms LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    $avecTravaux = table_existe('travaux');
    $cols = $avecTravaux
        ? ", (SELECT MAX(tr.date_debut) FROM travaux tr WHERE tr.tracteur_id = t.id AND tr.archive_le IS NULL) AS dernier_travail,
           (SELECT CONCAT(p.prenom, ' ', p.nom) FROM travaux tr JOIN personnel p ON p.id = tr.ouvrier_id WHERE tr.tracteur_id = t.id AND tr.archive_le IS NULL ORDER BY tr.date_debut DESC LIMIT 1) AS dernier_chauffeur"
        : ', NULL AS dernier_travail, NULL AS dernier_chauffeur';
    $tris = ['nom' => 't.nom', 'marque' => 'm.nom', 'annee' => 't.annee', 'compteur' => 't.compteur_h', 'etat' => 't.etat', 'dernier_travail' => 'dernier_travail'];
    $ordre = ($tris[$tri] ?? 't.nom') . ($sens === 'desc' ? ' DESC' : ' ASC') . ', t.nom';
    return lignes(
        "SELECT t.*, m.nom AS marque_nom $cols FROM tracteurs t LEFT JOIN marques m ON m.id = t.marque_id
         WHERE " . implode(' AND ', $where) . " ORDER BY $ordre",
        $params
    );
}

/**
 * Liste pour le mobile : d'abord les 3 derniers tracteurs du chauffeur, puis ceux en service de A à Z,
 * puis ceux à l'atelier (grisés mais choisissables).
 */
function tracteurs_pour_chauffeur(?int $personneId): array
{
    $tous = lignes("SELECT id, nom, etat, outil_habituel_id FROM tracteurs WHERE archive_le IS NULL ORDER BY (etat = 'atelier'), nom");
    $derniers = [];
    if ($personneId && table_existe('travaux')) {
        $derniers = array_map('intval', array_column(lignes(
            'SELECT tracteur_id FROM travaux WHERE ouvrier_id = ? AND tracteur_id IS NOT NULL GROUP BY tracteur_id ORDER BY MAX(date_debut) DESC LIMIT 3',
            [$personneId]
        ), 'tracteur_id'));
    }
    $parId = array_column($tous, null, 'id');
    $res = [];
    foreach ($derniers as $tid) {
        if (isset($parId[$tid])) $res[] = $parId[$tid] + ['recent' => true];
    }
    foreach ($tous as $t) {
        if (!in_array((int)$t['id'], $derniers, true)) $res[] = $t + ['recent' => false];
    }
    return $res;
}

function pastille_etat(string $etat): string
{
    return $etat === 'atelier'
        ? '<span class="pastille" style="background:#FFB020" aria-hidden="true"></span> À l\'atelier'
        : '<span class="pastille" style="background:#6FCF73" aria-hidden="true"></span> En service';
}
