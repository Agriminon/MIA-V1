<?php
// Fiche 2 : Parcelles, assolements et types de cultures.
declare(strict_types=1);

function parcelle(int $id): ?array
{
    return ligne(
        'SELECT pa.*, c.nom AS client_nom, c.archive_le AS client_archive_le
         FROM parcelles pa JOIN clients c ON c.id = pa.client_id WHERE pa.id = ?',
        [$id]
    );
}

function types_cultures(bool $avecArchives = false): array
{
    return lignes('SELECT * FROM types_cultures' . ($avecArchives ? '' : ' WHERE archive_le IS NULL') . ' ORDER BY nom');
}

/**
 * Sous-requête : la culture d'une parcelle à une date (assolement dont la période contient la date).
 * S'il y en a plusieurs (interculture), on prend celui qui a commencé le plus tard.
 */
function sql_culture_a_date(string $colParcelle, string $date = 'CURDATE()'): string
{
    return "(SELECT a.id FROM assolements a JOIN assolements_parcelles ap ON ap.assolement_id = a.id
             WHERE ap.parcelle_id = $colParcelle AND a.archive_le IS NULL AND $date BETWEEN a.debut AND a.fin
             ORDER BY a.debut DESC, a.id DESC LIMIT 1)";
}

/** Parcelles actives d'un client, de A à Z, avec la culture actuelle (ou à une date donnée). */
function parcelles_du_client(int $clientId, ?string $date = null): array
{
    $d = $date ? db()->quote($date) : 'CURDATE()';
    return lignes(
        'SELECT pa.*, tc.id AS culture_id, tc.nom AS culture_nom, tc.couleur AS culture_couleur
         FROM parcelles pa
         LEFT JOIN assolements a ON a.id = ' . sql_culture_a_date('pa.id', $d) . '
         LEFT JOIN types_cultures tc ON tc.id = a.type_culture_id
         WHERE pa.client_id = ? AND pa.archive_le IS NULL
         ORDER BY pa.nom',
        [$clientId]
    );
}

function chercher_parcelles(string $q, array $filtres, string $tri = 'client', string $sens = 'asc', int $limite = 300): array
{
    $where = [];
    $params = [];
    $statut = $filtres['statut'] ?? 'actives';
    if ($statut === 'archivees') {
        $where[] = 'pa.archive_le IS NOT NULL AND pa.fusionne_dans_id IS NULL';
    } else {
        $where[] = 'pa.archive_le IS NULL';
        if ($statut === 'nouvelles') $where[] = 'pa.nouveau = 1';
    }
    if (!empty($filtres['client_id'])) {
        $where[] = 'pa.client_id = ?';
        $params[] = (int)$filtres['client_id'];
    }
    if (!empty($filtres['culture_id'])) {
        $where[] = 'tc.id = ?';
        $params[] = (int)$filtres['culture_id'];
    }
    $q = trim($q);
    if ($q !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $where[] = '(pa.nom LIKE ? OR pa.numero LIKE ? OR c.nom LIKE ? OR c.surnoms LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    $tris = ['client' => 'c.nom', 'nom' => 'pa.nom', 'numero' => 'pa.numero', 'surface' => 'pa.surface_ha', 'culture' => 'tc.nom'];
    $ordre = ($tris[$tri] ?? 'c.nom') . ($sens === 'desc' ? ' DESC' : ' ASC') . ', pa.nom';
    return lignes(
        'SELECT pa.id, pa.nom, pa.numero, pa.surface_ha, pa.nouveau, (pa.contour IS NOT NULL) AS a_contour,
                c.id AS client_id, c.nom AS client_nom, tc.nom AS culture_nom, tc.couleur AS culture_couleur
         FROM parcelles pa JOIN clients c ON c.id = pa.client_id
         LEFT JOIN assolements a ON a.id = ' . sql_culture_a_date('pa.id') . '
         LEFT JOIN types_cultures tc ON tc.id = a.type_culture_id
         WHERE ' . implode(' AND ', $where) . " ORDER BY $ordre LIMIT " . (int)$limite,
        $params
    );
}

function parcelle_depuis_post(): array
{
    return [
        'client_id' => post_entier('client_id'),
        'nom' => post_texte('nom', 100),
        'surface_ha' => lire_nombre($_POST['surface_ha'] ?? ''),
        'numero' => post_texte('numero', 30),
        'commentaire' => post_texte('commentaire', 5000),
    ];
}

/** Un nom libre chez ce client : « Le Moulin » devient « Le Moulin 2 » si besoin. */
function nom_parcelle_libre(int $clientId, string $nom, ?int $saufId = null): string
{
    $base = preg_replace('/\s+\d+$/', '', $nom);
    for ($i = 2; $i < 100; $i++) {
        $essai = "$base $i";
        if (!nom_parcelle_pris($clientId, $essai, $saufId)) return $essai;
    }
    return $nom;
}

function nom_parcelle_pris(int $clientId, string $nom, ?int $saufId = null): bool
{
    return (bool)valeur(
        'SELECT COUNT(*) FROM parcelles WHERE client_id = ? AND nom = ? AND archive_le IS NULL AND id <> ?',
        [$clientId, $nom, $saufId ?? 0]
    );
}

function valider_parcelle(array $d, ?int $id = null): array
{
    $e = [];
    if (!$d['client_id'] || !valeur('SELECT COUNT(*) FROM clients WHERE id = ? AND archive_le IS NULL', [$d['client_id']])) {
        $e['client_id'] = 'Choisissez un client actif.';
    }
    if (!$d['nom']) {
        $e['nom'] = 'Le nom est obligatoire.';
    } elseif ($d['client_id'] && nom_parcelle_pris($d['client_id'], $d['nom'], $id)) {
        $e['nom'] = 'Ce client a déjà une parcelle « ' . $d['nom'] . ' ». Proposition : « ' . nom_parcelle_libre($d['client_id'], $d['nom'], $id) . ' ».';
    }
    if ($d['surface_ha'] === null || $d['surface_ha'] <= 0) {
        $e['surface_ha'] = 'La surface doit être plus grande que 0.';
    } elseif ($d['surface_ha'] > 99999) {
        $e['surface_ha'] = 'Surface trop grande.';
    }
    return $e;
}

function creer_parcelle(array $d, bool $nouveau = false): int
{
    $d['nouveau'] = $nouveau ? 1 : 0;
    $d['cree_par'] = moi_id();
    $d['cree_le'] = date('Y-m-d H:i:s');
    $id = inserer('parcelles', $d);
    noter_historique('parcelle', $id, 'creation', null, null, $d['nom']);
    return $id;
}

function modifier_parcelle(int $id, array $d): void
{
    $avant = parcelle($id);
    mettre_a_jour('parcelles', $id, $d);
    noter_changements('parcelle', $id, $avant, $d);
}

/** Fusionne une parcelle « nouvelle » dans la bonne (même client). */
function fusionner_parcelle(int $doublonId, int $bonId): void
{
    transaction(function () use ($doublonId, $bonId) {
        requete('INSERT IGNORE INTO assolements_parcelles (assolement_id, parcelle_id) SELECT assolement_id, ? FROM assolements_parcelles WHERE parcelle_id = ?', [$bonId, $doublonId]);
        requete('DELETE FROM assolements_parcelles WHERE parcelle_id = ?', [$doublonId]);
        if (table_existe('travaux_parcelles')) {
            requete('UPDATE IGNORE travaux_parcelles SET parcelle_id = ? WHERE parcelle_id = ?', [$bonId, $doublonId]);
        }
        requete("UPDATE notes SET fiche_id = ? WHERE fiche = 'parcelle' AND fiche_id = ?", [$bonId, $doublonId]);
        requete("UPDATE fichiers SET fiche_id = ? WHERE fiche = 'parcelle' AND fiche_id = ?", [$bonId, $doublonId]);
        requete('UPDATE parcelles SET archive_le = NOW(), fusionne_dans_id = ?, nouveau = 0 WHERE id = ?', [$bonId, $doublonId]);
        noter_historique('parcelle', $doublonId, 'fusion', 'fusionne_dans_id', null, (string)$bonId);
        noter_historique('parcelle', $bonId, 'fusion', 'recu_de', null, (string)$doublonId);
    });
}

/* ---------- Assolements ---------- */

function assolement(int $id): ?array
{
    $a = ligne(
        'SELECT a.*, c.nom AS client_nom, tc.nom AS culture_nom, tc.couleur AS culture_couleur
         FROM assolements a JOIN clients c ON c.id = a.client_id JOIN types_cultures tc ON tc.id = a.type_culture_id
         WHERE a.id = ?',
        [$id]
    );
    if ($a) {
        $a['parcelle_ids'] = array_map('intval', array_column(lignes('SELECT parcelle_id FROM assolements_parcelles WHERE assolement_id = ?', [$id]), 'parcelle_id'));
    }
    return $a;
}

function assolement_depuis_post(): array
{
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['parcelles'] ?? []))));
    return [
        'client_id' => post_entier('client_id'),
        'type_culture_id' => post_entier('type_culture_id'),
        'debut' => post_texte('debut', 10),
        'fin' => post_texte('fin', 10),
        'commentaire' => post_texte('commentaire', 5000),
        'parcelle_ids' => array_filter($ids),
    ];
}

function date_valide(?string $d): bool
{
    return $d !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4));
}

function valider_assolement(array $d): array
{
    $e = [];
    if (!$d['client_id'] || !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$d['client_id']])) $e['client_id'] = 'Choisissez un client.';
    if (!$d['type_culture_id'] || !valeur('SELECT COUNT(*) FROM types_cultures WHERE id = ? AND archive_le IS NULL', [$d['type_culture_id']])) $e['type_culture_id'] = 'Choisissez une culture.';
    if (!date_valide($d['debut'])) $e['debut'] = 'Date de début obligatoire.';
    if (!date_valide($d['fin'])) $e['fin'] = 'Date de fin obligatoire.';
    elseif (date_valide($d['debut']) && $d['fin'] < $d['debut']) $e['fin'] = 'La fin doit être le même jour ou après le début.';
    if (!$d['parcelle_ids']) {
        $e['parcelles'] = 'Cochez au moins une parcelle.';
    } elseif ($d['client_id']) {
        $ok = (int)valeur(
            'SELECT COUNT(*) FROM parcelles WHERE client_id = ? AND id IN (' . implode(',', array_fill(0, count($d['parcelle_ids']), '?')) . ')',
            array_merge([$d['client_id']], $d['parcelle_ids'])
        );
        if ($ok !== count($d['parcelle_ids'])) $e['parcelles'] = 'Seulement des parcelles de ce client.';
    }
    return $e;
}

/** Avertissements : parcelles qui ont déjà un assolement sur une partie de la période. */
function chevauchements(array $d, ?int $saufAssolementId = null): array
{
    if (!$d['parcelle_ids'] || !date_valide($d['debut']) || !date_valide($d['fin'])) return [];
    $in = implode(',', array_fill(0, count($d['parcelle_ids']), '?'));
    return lignes(
        "SELECT pa.nom AS parcelle_nom, tc.nom AS culture_nom, a.debut, a.fin
         FROM assolements a
         JOIN assolements_parcelles ap ON ap.assolement_id = a.id
         JOIN parcelles pa ON pa.id = ap.parcelle_id
         JOIN types_cultures tc ON tc.id = a.type_culture_id
         WHERE a.archive_le IS NULL AND a.id <> ? AND ap.parcelle_id IN ($in)
           AND a.debut <= ? AND a.fin >= ?
         ORDER BY pa.nom, a.debut",
        array_merge([$saufAssolementId ?? 0], $d['parcelle_ids'], [$d['fin'], $d['debut']])
    );
}

function enregistrer_assolement(array $d, ?int $id = null): int
{
    return transaction(function () use ($d, $id) {
        $parcelles = $d['parcelle_ids'];
        unset($d['parcelle_ids']);
        if ($id) {
            $avant = assolement($id);
            mettre_a_jour('assolements', $id, $d);
            noter_changements('assolement', $id, $avant, $d);
            $anciennes = $avant['parcelle_ids'];
            sort($anciennes);
            $nouvelles = $parcelles;
            sort($nouvelles);
            if ($anciennes !== $nouvelles) {
                noter_historique('assolement', $id, 'modification', 'parcelles', implode(',', $anciennes), implode(',', $nouvelles));
            }
            requete('DELETE FROM assolements_parcelles WHERE assolement_id = ?', [$id]);
        } else {
            $d['cree_par'] = moi_id();
            $d['cree_le'] = date('Y-m-d H:i:s');
            $id = inserer('assolements', $d);
            noter_historique('assolement', $id, 'creation');
        }
        foreach ($parcelles as $pid) {
            inserer('assolements_parcelles', ['assolement_id' => $id, 'parcelle_id' => $pid]);
        }
        return $id;
    });
}

/** Petite pastille de couleur + nom de culture. */
function pastille_culture(?string $nom, ?string $couleur): string
{
    if (!$nom) return '<span class="doux">—</span>';
    $c = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$couleur) ? $couleur : '#B9BAB3';
    return '<span class="pastille" style="background:' . e($c) . '" aria-hidden="true"></span> ' . e($nom);
}
