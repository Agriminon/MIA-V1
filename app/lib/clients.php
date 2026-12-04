<?php
// Fiche 1 : Clients. Règles de gestion (validation, doublons, fusion).
declare(strict_types=1);

const CLIENT_CHAMPS = [
    'nom', 'nom_facturation', 'commentaire', 'rue', 'code_postal', 'localite', 'pays', 'telephone', 'gsm',
    'contact', 'email', 'type_tva', 'numero_tva', 'numero_entreprise', 'client_facture_id', 'compte_compta',
    'phytolicence', 'remise_defaut', 'surnoms',
];

function client(int $id): ?array
{
    return ligne('SELECT c.*, f.nom AS client_facture_nom FROM clients c LEFT JOIN clients f ON f.id = c.client_facture_id WHERE c.id = ?', [$id]);
}

function types_tva(): array
{
    return array_column(lignes('SELECT code, libelle FROM types_tva ORDER BY ordre'), 'libelle', 'code');
}

function types_tva_avec_numero(): array
{
    return array_column(lignes('SELECT code FROM types_tva WHERE numero_tva_obligatoire = 1'), 'code');
}

function liste_pays(): array
{
    return array_column(lignes('SELECT code, nom FROM pays ORDER BY ordre, nom'), 'nom', 'code');
}

/** Nettoie un n° TVA : « be 0123.456.789 » devient « BE0123456789 ». */
function nettoyer_tva(?string $tva): ?string
{
    if ($tva === null) return null;
    $t = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $tva));
    return $t === '' ? null : $t;
}

/** Le n° d'entreprise belge (BCE) se déduit du n° TVA : BE0123456789 → 0123.456.789 */
function numero_entreprise_depuis_tva(?string $tva): ?string
{
    if ($tva && preg_match('/^BE([01]\d{9})$/', $tva, $m)) {
        return substr($m[1], 0, 4) . '.' . substr($m[1], 4, 3) . '.' . substr($m[1], 7, 3);
    }
    return null;
}

/** Lit le formulaire client envoyé. */
function client_depuis_post(): array
{
    $d = [];
    $d['nom'] = post_texte('nom', 100);
    $d['nom_facturation'] = post_texte('nom_facturation', 150) ?? $d['nom'];
    $d['commentaire'] = post_texte('commentaire', 5000);
    $d['rue'] = post_texte('rue', 150);
    $d['code_postal'] = post_texte('code_postal', 10);
    $d['localite'] = post_texte('localite', 100);
    $d['pays'] = strtoupper((string)(post_texte('pays', 2) ?? 'BE'));
    $d['telephone'] = post_texte('telephone', 30);
    $d['gsm'] = post_texte('gsm', 30);
    $d['contact'] = post_texte('contact', 100);
    $d['email'] = post_texte('email', 150);
    $d['type_tva'] = post_texte('type_tva', 30) ?? 'reelle';
    $d['numero_tva'] = nettoyer_tva(post_texte('numero_tva', 30));
    $d['numero_entreprise'] = post_texte('numero_entreprise', 20) ?? numero_entreprise_depuis_tva($d['numero_tva']);
    $d['client_facture_id'] = post_entier('client_facture_id');
    $d['compte_compta'] = post_texte('compte_compta', 20);
    $d['phytolicence'] = post_texte('phytolicence', 30);
    $remise = lire_nombre($_POST['remise_defaut'] ?? '');
    $d['remise_defaut'] = $remise ?? 0;
    $surnoms = preg_split('/\R/', (string)($_POST['surnoms'] ?? ''));
    $surnoms = array_values(array_filter(array_map('trim', $surnoms), fn($s) => $s !== ''));
    $d['surnoms'] = $surnoms ? implode("\n", $surnoms) : null;
    return $d;
}

/** Vérifie les champs. Renvoie la liste des erreurs (champ => message). */
function valider_client(array $d, ?int $id = null): array
{
    $e = [];
    if (!$d['nom']) $e['nom'] = 'Le nom est obligatoire.';
    if (!$d['nom_facturation']) $e['nom_facturation'] = 'Le nom de facturation est obligatoire.';
    if (!array_key_exists($d['pays'], liste_pays())) $e['pays'] = 'Choisissez un pays.';
    if (!array_key_exists($d['type_tva'], types_tva())) $e['type_tva'] = 'Choisissez un type TVA.';
    if ($d['pays'] === 'BE' && $d['code_postal'] !== null && !preg_match('/^\d{4}$/', $d['code_postal'])) {
        $e['code_postal'] = 'En Belgique, le code postal a 4 chiffres.';
    }
    if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $e['email'] = "L'adresse e-mail n'est pas valable.";
    }
    if (in_array($d['type_tva'], types_tva_avec_numero(), true) && !$d['numero_tva']) {
        $e['numero_tva'] = 'Le n° TVA est obligatoire pour ce type TVA.';
    }
    if ($d['numero_tva'] && str_starts_with($d['numero_tva'], 'BE') && !preg_match('/^BE[01]\d{9}$/', $d['numero_tva'])) {
        $e['numero_tva'] = 'Un n° TVA belge, c\'est BE suivi de 10 chiffres.';
    }
    if ($d['client_facture_id'] !== null) {
        if ($id !== null && $d['client_facture_id'] === $id) {
            $e['client_facture_id'] = 'Le client à facturer ne peut pas être le client lui-même.';
        } elseif (!valeur('SELECT COUNT(*) FROM clients WHERE id = ? AND archive_le IS NULL', [$d['client_facture_id']])) {
            $e['client_facture_id'] = 'Ce client à facturer est introuvable ou archivé.';
        }
    }
    if ($d['remise_defaut'] < 0 || $d['remise_defaut'] > 100) $e['remise_defaut'] = 'Entre 0 et 100.';
    return $e;
}

/** Clients actifs qui ressemblent beaucoup (nom presque pareil ou même n° TVA). */
function doublons_possibles(array $d, ?int $saufId = null): array
{
    $norm = normaliser($d['nom']);
    $candidats = lignes(
        'SELECT id, nom, localite, numero_tva, nom_normalise FROM clients
         WHERE archive_le IS NULL AND id <> ? AND (nom_normalise LIKE ? OR (numero_tva IS NOT NULL AND numero_tva = ?))',
        [$saufId ?? 0, mb_substr($norm, 0, 3) . '%', $d['numero_tva'] ?? '']
    );
    $trouves = [];
    foreach ($candidats as $c) {
        $memeTva = $d['numero_tva'] && $c['numero_tva'] === $d['numero_tva'];
        $distance = levenshtein($norm, $c['nom_normalise']);
        $proche = $c['nom_normalise'] === $norm || ($distance <= max(1, intdiv(strlen($norm), 8)));
        if ($memeTva || $proche) $trouves[] = $c;
    }
    return $trouves;
}

function prochain_numero_client(): int
{
    return (int)valeur('SELECT COALESCE(MAX(numero_client), 0) + 1 FROM clients FOR UPDATE');
}

function creer_client(array $d, bool $nouveau = false): int
{
    return transaction(function () use ($d, $nouveau) {
        $d['numero_client'] = prochain_numero_client();
        $d['nom_normalise'] = normaliser($d['nom']);
        $d['nouveau'] = $nouveau ? 1 : 0;
        $d['cree_par'] = moi_id();
        $d['cree_le'] = date('Y-m-d H:i:s');
        $id = inserer('clients', $d);
        noter_historique('client', $id, 'creation', null, null, $d['nom']);
        return $id;
    });
}

function modifier_client(int $id, array $d): void
{
    $avant = client($id);
    $d['nom_normalise'] = normaliser($d['nom']);
    mettre_a_jour('clients', $id, $d);
    unset($d['nom_normalise']);
    noter_changements('client', $id, $avant, $d);
}

/** Nombre de travaux pas encore validés (quand la table travaux existe). */
function travaux_en_attente_client(int $id): int
{
    if (!table_existe('travaux')) return 0;
    return (int)valeur("SELECT COUNT(*) FROM travaux WHERE client_id = ? AND statut = 'a_valider' AND archive_le IS NULL", [$id]);
}

/**
 * Fusionne un client « nouveau » dans le bon client : déplace ses travaux et parcelles, puis l'archive.
 * Renvoie ce qui a été déplacé.
 */
function fusionner_client(int $doublonId, int $bonId): array
{
    return transaction(function () use ($doublonId, $bonId) {
        $deplace = ['travaux' => 0, 'parcelles' => 0, 'travaux_factures' => 0];
        if (table_existe('travaux')) {
            $deplace['travaux'] = requete('UPDATE travaux SET client_id = ? WHERE client_id = ?', [$bonId, $doublonId])->rowCount();
            $deplace['travaux_factures'] = requete('UPDATE travaux SET client_facture_id = ? WHERE client_facture_id = ?', [$bonId, $doublonId])->rowCount();
        }
        if (table_existe('parcelles')) {
            $deplace['parcelles'] = requete('UPDATE parcelles SET client_id = ? WHERE client_id = ?', [$bonId, $doublonId])->rowCount();
        }
        if (table_existe('assolements')) {
            requete('UPDATE assolements SET client_id = ? WHERE client_id = ?', [$bonId, $doublonId]);
        }
        requete('UPDATE clients SET client_facture_id = ? WHERE client_facture_id = ?', [$bonId, $doublonId]);
        requete("UPDATE notes SET fiche_id = ? WHERE fiche = 'client' AND fiche_id = ?", [$bonId, $doublonId]);
        requete("UPDATE fichiers SET fiche_id = ? WHERE fiche = 'client' AND fiche_id = ?", [$bonId, $doublonId]);
        requete('UPDATE clients SET archive_le = NOW(), fusionne_dans_id = ?, nouveau = 0 WHERE id = ?', [$bonId, $doublonId]);
        $resume = json_encode($deplace);
        noter_historique('client', $doublonId, 'fusion', 'fusionne_dans_id', null, (string)$bonId);
        noter_historique('client', $bonId, 'fusion', 'recu_de', null, $doublonId . ' ' . $resume);
        return $deplace;
    });
}

/** Ce qu'une fusion déplacerait (pour la confirmation). */
function apercu_fusion(int $doublonId): array
{
    return [
        'travaux' => table_existe('travaux') ? (int)valeur('SELECT COUNT(*) FROM travaux WHERE client_id = ?', [$doublonId]) : 0,
        'parcelles' => table_existe('parcelles') ? (int)valeur('SELECT COUNT(*) FROM parcelles WHERE client_id = ?', [$doublonId]) : 0,
    ];
}

/**
 * Recherche de clients. $filtre : actifs | nouveaux | archives.
 * La recherche ignore accents et majuscules (collation MySQL) et regarde aussi les surnoms.
 */
function chercher_clients(string $q, string $filtre = 'actifs', string $tri = 'nom', string $sens = 'asc', int $limite = 200): array
{
    $where = [];
    $params = [];
    if ($filtre === 'archives') {
        $where[] = 'c.archive_le IS NOT NULL AND c.fusionne_dans_id IS NULL';
    } else {
        $where[] = 'c.archive_le IS NULL';
        if ($filtre === 'nouveaux') $where[] = 'c.nouveau = 1';
    }
    $q = trim($q);
    if ($q !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $where[] = '(c.nom LIKE ? OR c.nom_facturation LIKE ? OR c.surnoms LIKE ? OR c.localite LIKE ? OR c.numero_tva LIKE ? OR c.nom_normalise LIKE ?)';
        array_push($params, $like, $like, $like, $like, '%' . nettoyer_tva($q) . '%', '%' . normaliser($q) . '%');
    }
    $avecParcelles = table_existe('parcelles');
    $avecTravaux = table_existe('travaux');
    $colParcelles = $avecParcelles
        ? '(SELECT COUNT(*) FROM parcelles pa WHERE pa.client_id = c.id AND pa.archive_le IS NULL) AS nb_parcelles,
           (SELECT COALESCE(SUM(pa.surface_ha), 0) FROM parcelles pa WHERE pa.client_id = c.id AND pa.archive_le IS NULL) AS ha_parcelles'
        : 'NULL AS nb_parcelles, NULL AS ha_parcelles';
    $colTravail = $avecTravaux
        ? '(SELECT MAX(t.date_debut) FROM travaux t WHERE t.client_id = c.id AND t.archive_le IS NULL) AS dernier_travail'
        : 'NULL AS dernier_travail';
    $tris = ['nom' => 'c.nom', 'localite' => 'c.localite', 'telephone' => 'c.telephone', 'type_tva' => 'tt.libelle', 'parcelles' => 'ha_parcelles', 'dernier_travail' => 'dernier_travail'];
    $ordre = ($tris[$tri] ?? 'c.nom') . ($sens === 'desc' ? ' DESC' : ' ASC') . ', c.nom ASC';
    $sql = "SELECT c.id, c.nom, c.localite, COALESCE(c.gsm, c.telephone) AS telephone, c.nouveau, c.archive_le,
                   tt.libelle AS type_tva_libelle, $colParcelles, $colTravail
            FROM clients c JOIN types_tva tt ON tt.code = c.type_tva
            WHERE " . implode(' AND ', $where) . "
            ORDER BY $ordre LIMIT " . (int)$limite;
    return lignes($sql, $params);
}
