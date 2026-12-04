<?php
// Fiche 4 : Outils. Quantités (1 à 4), listes d'options (0 à 2), prix spéciaux.
declare(strict_types=1);

const TYPES_QUANTITE = ['surface' => 'Surface', 'duree' => 'Durée', 'autre' => 'Autre'];
const PAS_SAISIE = ['0.10' => 'par 0,1', '0.25' => 'par 0,25', '1.00' => 'par unité'];

function parametre(string $cle, ?string $defaut = null): ?string
{
    $v = valeur('SELECT valeur FROM parametres WHERE cle = ?', [$cle]);
    return $v === null ? $defaut : (string)$v;
}

function outil(int $id): ?array
{
    return ligne('SELECT o.*, m.nom AS marque_nom FROM outils o LEFT JOIN marques m ON m.id = o.marque_id WHERE o.id = ?', [$id]);
}

function unites(): array
{
    return array_column(lignes('SELECT id, nom FROM unites ORDER BY nom'), 'nom', 'id');
}

function unite_id(string $nom): int
{
    $nom = mb_substr(trim($nom), 0, 30);
    $id = valeur('SELECT id FROM unites WHERE nom = ?', [$nom]);
    return $id ? (int)$id : inserer('unites', ['nom' => $nom]);
}

/** Quantités actives d'un outil, par position. */
function quantites_outil(int $outilId, bool $avecArchivees = false): array
{
    return lignes(
        'SELECT q.*, u.nom AS unite FROM outils_quantites q JOIN unites u ON u.id = q.unite_id
         WHERE q.outil_id = ?' . ($avecArchivees ? '' : ' AND q.archive_le IS NULL') . ' ORDER BY q.position',
        [$outilId]
    );
}

/** Listes d'options d'un outil, avec leurs valeurs et les suppléments par quantité. */
function listes_outil(int $outilId, bool $avecArchivees = false): array
{
    $listes = lignes('SELECT * FROM outils_listes WHERE outil_id = ? AND archive_le IS NULL ORDER BY position', [$outilId]);
    foreach ($listes as &$l) {
        $l['valeurs'] = lignes(
            'SELECT * FROM outils_valeurs WHERE liste_id = ?' . ($avecArchivees ? '' : ' AND archive_le IS NULL') . ' ORDER BY ordre, id',
            [$l['id']]
        );
        foreach ($l['valeurs'] as &$v) {
            $v['prix'] = array_column(lignes('SELECT quantite_id, supplement FROM outils_valeurs_prix WHERE valeur_id = ?', [$v['id']]), 'supplement', 'quantite_id');
        }
    }
    return $listes;
}

/** Ce que le chauffeur verra sur le mobile avec cet outil (aperçu et formulaire Travail). */
function outil_pour_formulaire(int $outilId): ?array
{
    $o = outil($outilId);
    if (!$o) return null;
    return [
        'id' => (int)$o['id'],
        'nom' => $o['nom'],
        'type_travail' => $o['type_travail'],
        'stats_seulement' => (bool)$o['stats_seulement'],
        'quantites' => array_map(fn($q) => [
            'id' => (int)$q['id'], 'unite' => $q['unite'], 'type' => $q['type'],
            'obligatoire' => (bool)$q['obligatoire'], 'pas' => (float)$q['pas'],
        ], quantites_outil($outilId)),
        'listes' => array_map(fn($l) => [
            'id' => (int)$l['id'], 'libelle' => $l['libelle'], 'obligatoire' => (bool)$l['obligatoire'],
            'valeurs' => array_map(fn($v) => ['id' => (int)$v['id'], 'libelle' => $v['libelle']], $l['valeurs']),
        ], listes_outil($outilId)),
    ];
}

function outil_depuis_post(): array
{
    $tva = fn($n) => isset(TAUX_TVA[number_format((float)($_POST[$n] ?? -1), 1, '.', '')]) ? (float)$_POST[$n] : null;
    return [
        'nom' => post_texte('nom', 100),
        'type_travail' => post_texte('type_travail', 100),
        'marque_nom' => post_texte('marque', 60),
        'tva_reelle' => $tva('tva_reelle'),
        'tva_forfait' => $tva('tva_forfait'),
        'compte_compta' => post_texte('compte_compta', 20),
        'stats_seulement' => post_case('stats_seulement'),
    ] + (table_existe('commandes') ? ['visible_client' => post_case('visible_client')] : []) + [
        'surnoms' => post_texte('surnoms', 2000),
        'commentaire' => post_texte('commentaire', 5000),
    ];
}

function valider_outil(array $d, ?int $id = null): array
{
    $e = [];
    if (!$d['nom']) $e['nom'] = 'Le nom est obligatoire.';
    elseif (valeur('SELECT COUNT(*) FROM outils WHERE nom = ? AND archive_le IS NULL AND id <> ?', [$d['nom'], $id ?? 0])) $e['nom'] = 'Un outil actif porte déjà ce nom.';
    if (!$d['type_travail']) $e['type_travail'] = 'Le type de travail est obligatoire (il commence la ligne de facture).';
    if ($d['tva_reelle'] === null) $e['tva_reelle'] = 'Choisissez 0, 6, 12 ou 21 %.';
    if ($d['tva_forfait'] === null) $e['tva_forfait'] = 'Choisissez 0, 6, 12 ou 21 %.';
    return $e;
}

function enregistrer_outil(array $d, ?int $id = null): int
{
    require_once MIA_RACINE . '/app/lib/tracteurs.php';
    $d['marque_id'] = marque_id($d['marque_nom']);
    unset($d['marque_nom']);
    if ($id) {
        $avant = outil($id);
        mettre_a_jour('outils', $id, $d);
        noter_changements('outil', $id, $avant, $d);
        if ($d['stats_seulement']) {
            requete('UPDATE outils_quantites SET a_facturer = 0, prix_base = NULL WHERE outil_id = ?', [$id]);
        }
        return $id;
    }
    $d['cree_par'] = moi_id();
    $d['cree_le'] = date('Y-m-d H:i:s');
    $id = inserer('outils', $d);
    noter_historique('outil', $id, 'creation', null, null, $d['nom']);
    return $id;
}

/** Nombre de travaux qui utilisent une quantité (quand les travaux existent). */
function travaux_utilisant_quantite(int $quantiteId): int
{
    if (!table_existe('travaux_quantites')) return 0;
    return (int)valeur('SELECT COUNT(DISTINCT travail_id) FROM travaux_quantites WHERE quantite_id = ?', [$quantiteId]);
}

/**
 * Lit et vérifie les 4 lignes de quantités envoyées.
 * Renvoie [lignes, erreurs, avertissements].
 */
function quantites_depuis_post(int $outilId, bool $statsSeulement): array
{
    $existantes = array_column(quantites_outil($outilId, true), null, 'position');
    $lignes = [];
    $erreurs = [];
    $avert = [];
    $types = [];
    for ($pos = 1; $pos <= 4; $pos++) {
        $unite = trim((string)($_POST['q'][$pos]['unite'] ?? ''));
        $ex = $existantes[$pos] ?? null;
        if ($unite === '') {
            if ($ex && !$ex['archive_le']) {
                $n = travaux_utilisant_quantite((int)$ex['id']);
                if ($n) $avert[] = "$n travaux utilisent la quantité « {$ex['unite']} ». Ils la gardent.";
                $lignes[$pos] = ['retirer' => true];
            }
            continue;
        }
        $type = (string)($_POST['q'][$pos]['type'] ?? 'autre');
        $pas = (string)($_POST['q'][$pos]['pas'] ?? '0.10');
        $prix = lire_nombre($_POST['q'][$pos]['prix_base'] ?? '');
        if (!isset(TYPES_QUANTITE[$type])) $erreurs["q$pos"] = 'Type inconnu.';
        if (!isset(PAS_SAISIE[$pas])) $erreurs["q$pos"] = 'Pas de saisie inconnu.';
        if ($type !== 'autre') {
            if (isset($types[$type])) $erreurs["q$pos"] = 'Un outil a au plus une quantité ' . TYPES_QUANTITE[$type] . '.';
            $types[$type] = true;
        }
        if ($prix !== null && $prix < 0) $erreurs["q$pos"] = 'Le prix de base ne peut pas être négatif.';
        if ($ex && !$ex['archive_le'] && mb_strtolower($ex['unite']) !== mb_strtolower($unite)) {
            $n = travaux_utilisant_quantite((int)$ex['id']);
            if ($n) $avert[] = "$n travaux utilisent la quantité « {$ex['unite']} ». Ils gardent leur ancienne unité.";
        }
        $lignes[$pos] = [
            'unite' => $unite, 'type' => $type, 'pas' => (float)$pas,
            'obligatoire' => empty($_POST['q'][$pos]['obligatoire']) ? 0 : 1,
            'prix_base' => $statsSeulement ? null : $prix,
            'a_facturer' => $statsSeulement ? 0 : (empty($_POST['q'][$pos]['a_facturer']) ? 0 : 1),
        ];
    }
    $actives = count(array_filter($lignes, fn($l) => empty($l['retirer'])))
        + count(array_filter($existantes, fn($ex) => !$ex['archive_le'] && !isset($lignes[$ex['position']])));
    if ($actives === 0 && !$statsSeulement) {
        $erreurs['quantites'] = 'Il faut au moins une quantité (sauf si l\'outil sert aux statistiques seulement).';
    }
    return [$lignes, $erreurs, $avert];
}

function enregistrer_quantites(int $outilId, array $lignes): void
{
    transaction(function () use ($outilId, $lignes) {
        $existantes = array_column(quantites_outil($outilId, true), null, 'position');
        foreach ($lignes as $pos => $l) {
            $ex = $existantes[$pos] ?? null;
            if (!empty($l['retirer'])) {
                requete('UPDATE outils_quantites SET archive_le = NOW() WHERE id = ?', [$ex['id']]);
                noter_historique('outil', $outilId, 'archivage', "quantite_$pos", $ex['unite'], null);
                continue;
            }
            $d = ['unite_id' => unite_id($l['unite']), 'type' => $l['type'], 'pas' => $l['pas'], 'obligatoire' => $l['obligatoire'],
                  'prix_base' => $l['prix_base'], 'a_facturer' => $l['a_facturer'], 'archive_le' => null];
            if ($ex) {
                mettre_a_jour('outils_quantites', (int)$ex['id'], $d);
                $avant = ['unite' => $ex['unite'], 'type' => $ex['type'], 'pas' => (float)$ex['pas'], 'obligatoire' => $ex['obligatoire'], 'prix_base' => $ex['prix_base'] === null ? null : (float)$ex['prix_base'], 'a_facturer' => $ex['a_facturer']];
                $apres = ['unite' => $l['unite'], 'type' => $l['type'], 'pas' => $l['pas'], 'obligatoire' => $l['obligatoire'], 'prix_base' => $l['prix_base'], 'a_facturer' => $l['a_facturer']];
                foreach ($apres as $k => $v) {
                    if ((string)($avant[$k] ?? '') !== (string)$v) noter_historique('outil', $outilId, 'modification', "quantite_{$pos}_$k", $avant[$k], $v);
                }
            } else {
                inserer('outils_quantites', $d + ['outil_id' => $outilId, 'position' => $pos]);
                noter_historique('outil', $outilId, 'creation', "quantite_$pos", null, $l['unite']);
            }
        }
    });
}

/**
 * Enregistre une liste d'options (position 1 ou 2) et ses valeurs.
 * Une valeur retirée est archivée, jamais effacée.
 */
function enregistrer_liste(int $outilId, int $position, array $post): array
{
    $erreurs = [];
    $libelle = mb_substr(trim((string)($post['libelle'] ?? '')), 0, 60);
    $liste = ligne('SELECT * FROM outils_listes WHERE outil_id = ? AND position = ?', [$outilId, $position]);
    $valeurs = [];
    foreach ((array)($post['valeurs'] ?? []) as $cle => $v) {
        $lib = mb_substr(trim((string)($v['libelle'] ?? '')), 0, 60);
        if ($lib === '' && !ctype_digit((string)$cle)) continue;
        $valeurs[$cle] = [
            'libelle' => $lib,
            'surnoms' => trim((string)($v['surnoms'] ?? '')) ?: null,
            'ordre' => (int)($v['ordre'] ?? 0),
            'retirer' => !empty($v['retirer']) || $lib === '',
            'prix' => array_map(fn($p) => lire_nombre($p), (array)($v['prix'] ?? [])),
        ];
    }
    if ($libelle === '') {
        if ($liste && !$liste['archive_le']) {
            requete('UPDATE outils_listes SET archive_le = NOW() WHERE id = ?', [$liste['id']]);
            noter_historique('outil', $outilId, 'archivage', "liste_$position", $liste['libelle'], null);
        }
        return [];
    }
    $actives = array_filter($valeurs, fn($v) => !$v['retirer']);
    if (!$actives) $erreurs["liste$position"] = 'Une liste a au moins une valeur.';
    if ($erreurs) return $erreurs;

    transaction(function () use ($outilId, $position, $libelle, $post, $liste, $valeurs) {
        $obligatoire = empty($post['obligatoire']) ? 0 : 1;
        if ($liste) {
            $listeId = (int)$liste['id'];
            mettre_a_jour('outils_listes', $listeId, ['libelle' => $libelle, 'obligatoire' => $obligatoire, 'archive_le' => null]);
            noter_changements('outil', $outilId, ["liste_{$position}" => $liste['libelle'], "liste_{$position}_obligatoire" => $liste['obligatoire']], ["liste_{$position}" => $libelle, "liste_{$position}_obligatoire" => $obligatoire]);
        } else {
            $listeId = inserer('outils_listes', ['outil_id' => $outilId, 'position' => $position, 'libelle' => $libelle, 'obligatoire' => $obligatoire]);
            noter_historique('outil', $outilId, 'creation', "liste_$position", null, $libelle);
        }
        $ordre = 0;
        foreach ($valeurs as $cle => $v) {
            $ordre++;
            $valeurId = ctype_digit((string)$cle) ? (int)valeur('SELECT id FROM outils_valeurs WHERE id = ? AND liste_id = ?', [(int)$cle, $listeId]) : 0;
            if ($v['retirer']) {
                if ($valeurId) {
                    requete('UPDATE outils_valeurs SET archive_le = NOW() WHERE id = ? AND archive_le IS NULL', [$valeurId]);
                }
                continue;
            }
            $d = ['libelle' => $v['libelle'], 'surnoms' => $v['surnoms'], 'ordre' => $v['ordre'] ?: $ordre, 'archive_le' => null];
            if ($valeurId) {
                mettre_a_jour('outils_valeurs', $valeurId, $d);
            } else {
                $valeurId = inserer('outils_valeurs', $d + ['liste_id' => $listeId]);
            }
            requete('DELETE FROM outils_valeurs_prix WHERE valeur_id = ?', [$valeurId]);
            foreach ($v['prix'] as $qid => $sup) {
                if ($sup !== null && $sup != 0 && valeur('SELECT COUNT(*) FROM outils_quantites WHERE id = ? AND outil_id = ?', [(int)$qid, $outilId])) {
                    inserer('outils_valeurs_prix', ['valeur_id' => $valeurId, 'quantite_id' => (int)$qid, 'supplement' => $sup]);
                }
            }
        }
        noter_historique('outil', $outilId, 'modification', "liste_{$position}_valeurs", null, implode(' / ', array_column(array_filter($valeurs, fn($v) => !$v['retirer']), 'libelle')));
    });
    return [];
}

function prix_speciaux_clients(int $outilId): array
{
    return lignes(
        'SELECT pc.*, c.nom AS client_nom, u.nom AS unite FROM outils_prix_clients pc
         JOIN clients c ON c.id = pc.client_id JOIN outils_quantites q ON q.id = pc.quantite_id JOIN unites u ON u.id = q.unite_id
         WHERE pc.outil_id = ? ORDER BY c.nom, q.position', [$outilId]);
}

function prix_speciaux_tracteurs(int $outilId): array
{
    return lignes(
        'SELECT pt.*, t.nom AS tracteur_nom, u.nom AS unite FROM outils_prix_tracteurs pt
         JOIN tracteurs t ON t.id = pt.tracteur_id JOIN outils_quantites q ON q.id = pt.quantite_id JOIN unites u ON u.id = q.unite_id
         WHERE pt.outil_id = ? ORDER BY t.nom, q.position', [$outilId]);
}

/** Copie un outil avec tout ce qu'il contient ; ajoute « (copie) » au nom. */
function dupliquer_outil(int $id): int
{
    return transaction(function () use ($id) {
        $o = outil($id);
        $nom = mb_substr($o['nom'], 0, 90) . ' (copie)';
        $n = 2;
        while (valeur('SELECT COUNT(*) FROM outils WHERE nom = ? AND archive_le IS NULL', [$nom])) {
            $nom = mb_substr($o['nom'], 0, 86) . " (copie $n)";
            $n++;
        }
        $nouvel = inserer('outils', [
            'nom' => $nom, 'type_travail' => $o['type_travail'], 'marque_id' => $o['marque_id'], 'tva_reelle' => $o['tva_reelle'],
            'tva_forfait' => $o['tva_forfait'], 'compte_compta' => $o['compte_compta'], 'stats_seulement' => $o['stats_seulement'],
            'surnoms' => null, 'commentaire' => $o['commentaire'], 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s'),
        ]);
        $mapQ = [];
        foreach (quantites_outil($id) as $q) {
            $mapQ[$q['id']] = inserer('outils_quantites', [
                'outil_id' => $nouvel, 'position' => $q['position'], 'unite_id' => $q['unite_id'], 'type' => $q['type'],
                'obligatoire' => $q['obligatoire'], 'pas' => $q['pas'], 'prix_base' => $q['prix_base'], 'a_facturer' => $q['a_facturer'],
            ]);
        }
        foreach (listes_outil($id) as $l) {
            $lid = inserer('outils_listes', ['outil_id' => $nouvel, 'position' => $l['position'], 'libelle' => $l['libelle'], 'obligatoire' => $l['obligatoire']]);
            foreach ($l['valeurs'] as $v) {
                $vid = inserer('outils_valeurs', ['liste_id' => $lid, 'libelle' => $v['libelle'], 'ordre' => $v['ordre'], 'surnoms' => $v['surnoms']]);
                foreach ($v['prix'] as $qid => $sup) {
                    if (isset($mapQ[$qid])) inserer('outils_valeurs_prix', ['valeur_id' => $vid, 'quantite_id' => $mapQ[$qid], 'supplement' => $sup]);
                }
            }
        }
        foreach (prix_speciaux_clients($id) as $p) {
            if (isset($mapQ[$p['quantite_id']])) inserer('outils_prix_clients', ['outil_id' => $nouvel, 'client_id' => $p['client_id'], 'quantite_id' => $mapQ[$p['quantite_id']], 'supplement' => $p['supplement']]);
        }
        foreach (prix_speciaux_tracteurs($id) as $p) {
            if (isset($mapQ[$p['quantite_id']])) inserer('outils_prix_tracteurs', ['outil_id' => $nouvel, 'tracteur_id' => $p['tracteur_id'], 'quantite_id' => $mapQ[$p['quantite_id']], 'supplement' => $p['supplement']]);
        }
        noter_historique('outil', $nouvel, 'creation', null, null, 'copie de ' . $o['nom']);
        return $nouvel;
    });
}

function chercher_outils(string $q, string $filtre = 'actifs', string $tri = 'nom', string $sens = 'asc'): array
{
    $where = [$filtre === 'archives' ? 'o.archive_le IS NOT NULL' : 'o.archive_le IS NULL'];
    $params = [];
    if (trim($q) !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($q)) . '%';
        $where[] = '(o.nom LIKE ? OR o.type_travail LIKE ? OR o.surnoms LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $tris = ['nom' => 'o.nom', 'type' => 'o.type_travail', 'prix' => 'prix1'];
    $ordre = ($tris[$tri] ?? 'o.nom') . ($sens === 'desc' ? ' DESC' : ' ASC') . ', o.nom';
    return lignes(
        "SELECT o.*,
            (SELECT GROUP_CONCAT(u.nom ORDER BY q.position SEPARATOR ' · ') FROM outils_quantites q JOIN unites u ON u.id = q.unite_id WHERE q.outil_id = o.id AND q.archive_le IS NULL) AS unites,
            (SELECT q.prix_base FROM outils_quantites q WHERE q.outil_id = o.id AND q.archive_le IS NULL ORDER BY q.position LIMIT 1) AS prix1,
            (SELECT u.nom FROM outils_quantites q JOIN unites u ON u.id = q.unite_id WHERE q.outil_id = o.id AND q.archive_le IS NULL ORDER BY q.position LIMIT 1) AS unite1,
            (SELECT COUNT(*) FROM outils_listes l WHERE l.outil_id = o.id AND l.archive_le IS NULL) AS nb_listes
         FROM outils o WHERE " . implode(' AND ', $where) . " ORDER BY $ordre",
        $params
    );
}

function prix_fr(?float $p, ?string $unite = null): string
{
    if ($p === null) return '';
    return nombre_fr($p) . ' €' . ($unite ? '/' . $unite : '');
}
