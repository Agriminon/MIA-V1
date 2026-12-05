<?php
// Fiche 15 : planning manuel. Le bureau planifie les chantiers, le chauffeur les voit sur son téléphone.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
require_once MIA_RACINE . '/app/lib/parcelles.php';
require_once MIA_RACINE . '/app/lib/accueil.php';

const PLANNING_CHAMPS = ['client_id' => 'Client', 'outil_id' => 'Outil', 'ouvrier_id' => 'Ouvrier', 'tracteur_id' => 'Tracteur',
    'date' => 'Date', 'debut_prevu' => 'Début', 'fin_prevue' => 'Fin', 'duree_prevue_min' => 'Durée prévue', 'consignes' => 'Consignes'];

/** Heures proposées pour un nouveau chantier (Paramètres, 08:00 et 18:00 par défaut). */
function heures_planning_defaut(): array
{
    $h = fn($k, $d) => preg_match('/^\d{2}:\d{2}$/', (string)parametre($k, $d)) ? (string)parametre($k, $d) : $d;
    return [$h('planning_debut', '08:00'), $h('planning_fin', '18:00')];
}

function chantier(int $id): ?array
{
    return ligne("SELECT p.*, c.nom AS client_nom, c.localite AS client_localite, o.nom AS outil_nom, t.nom AS tracteur_nom, t.etat AS tracteur_etat,
                         pe.prenom AS ouvrier_prenom, pe.nom AS ouvrier_nom, pe.initiales AS ouvrier_initiales, pe.couleur AS ouvrier_couleur
                  FROM planning p JOIN clients c ON c.id = p.client_id JOIN outils o ON o.id = p.outil_id JOIN personnel pe ON pe.id = p.ouvrier_id
                  LEFT JOIN tracteurs t ON t.id = p.tracteur_id WHERE p.id = ?", [$id]);
}

function parcelles_chantier(int $id): array
{
    return lignes('SELECT pa.id, pa.nom, pa.surface_ha FROM planning_parcelles pp JOIN parcelles pa ON pa.id = pp.parcelle_id WHERE pp.planning_id = ? ORDER BY pa.nom', [$id]);
}

function options_chantier(int $id): array
{
    return array_column(lignes('SELECT liste_id, valeur_id FROM planning_options WHERE planning_id = ?', [$id]), 'valeur_id', 'liste_id');
}

/** Chantiers (non archivés) entre deux dates, triés par jour et heure. */
function chantiers_periode(string $du, string $au, ?int $ouvrierId = null): array
{
    $sql = "SELECT p.*, c.nom AS client_nom, c.nouveau AS client_nouveau, o.nom AS outil_nom, t.nom AS tracteur_nom, t.etat AS tracteur_etat,
                   pe.prenom AS ouvrier_prenom, pe.nom AS ouvrier_nom, pe.initiales AS ouvrier_initiales, pe.couleur AS ouvrier_couleur
            FROM planning p JOIN clients c ON c.id = p.client_id JOIN outils o ON o.id = p.outil_id JOIN personnel pe ON pe.id = p.ouvrier_id
            LEFT JOIN tracteurs t ON t.id = p.tracteur_id
            WHERE p.archive_le IS NULL AND p.date BETWEEN ? AND ?" . ($ouvrierId ? ' AND p.ouvrier_id = ?' : '') . '
            ORDER BY p.date, p.debut_prevu, p.id';
    return lignes($sql, $ouvrierId ? [$du, $au, $ouvrierId] : [$du, $au]);
}

/** Règle 4 : un ouvrier ou un tracteur sur deux chantiers aux mêmes heures. Renvoie [id => texte]. */
function conflits_planning(array $chantiers): array
{
    $res = [];
    $n = count($chantiers);
    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            $a = $chantiers[$i]; $b = $chantiers[$j];
            if ($a['date'] !== $b['date'] || $a['debut_prevu'] >= $b['fin_prevue'] || $b['debut_prevu'] >= $a['fin_prevue']) continue;
            $quoi = [];
            if ((int)$a['ouvrier_id'] === (int)$b['ouvrier_id']) $quoi[] = $a['ouvrier_prenom'] . ' est sur deux chantiers aux mêmes heures';
            if ($a['tracteur_id'] && (int)$a['tracteur_id'] === (int)$b['tracteur_id']) $quoi[] = 'le ' . $a['tracteur_nom'] . ' est sur deux chantiers aux mêmes heures';
            foreach ($quoi as $q) { $res[(int)$a['id']][] = $q; $res[(int)$b['id']][] = $q; }
        }
    }
    return array_map(fn($l) => implode(' ; ', array_unique($l)), $res);
}

/** Lignes du planning : les chauffeurs (actifs) ou les tracteurs (non archivés). */
function lignes_planning(string $par): array
{
    if ($par === 'tracteur') {
        return array_map(fn($t) => ['id' => (int)$t['id'], 'nom' => $t['nom'], 'couleur' => null, 'atelier' => $t['etat'] === 'atelier'],
            lignes('SELECT id, nom, etat FROM tracteurs WHERE archive_le IS NULL ORDER BY nom'));
    }
    return array_map(fn($p) => ['id' => (int)$p['id'], 'nom' => trim($p['prenom'] . ' ' . $p['nom']), 'couleur' => $p['couleur'], 'atelier' => false],
        lignes("SELECT DISTINCT p.id, p.prenom, p.nom, p.couleur FROM personnel p JOIN utilisateurs u ON u.personne_id = p.id
                WHERE p.archive_le IS NULL AND u.actif = 1 AND u.role = 'chauffeur' ORDER BY p.prenom, p.nom"));
}

function heure_valide(?string $h): ?string
{
    return $h !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) ? $h : null;
}

function chantier_depuis_post(): array
{
    $debut = heure_valide(trim((string)($_POST['debut_prevu'] ?? '')));
    $fin = heure_valide(trim((string)($_POST['fin_prevue'] ?? '')));
    $duree = post_entier('duree_prevue_min');
    if ($duree === null && trim((string)($_POST['duree_h'] ?? '')) !== '') {
        $duree = (int)round((float)str_replace(',', '.', (string)$_POST['duree_h']) * 60);
    }
    if (($duree === null || $duree <= 0) && $debut && $fin) $duree = (int)((strtotime("2000-01-01 $fin") - strtotime("2000-01-01 $debut")) / 60);
    $date = (string)($_POST['date'] ?? '');
    return [
        'client_id' => post_entier('client_id'), 'outil_id' => post_entier('outil_id'), 'ouvrier_id' => post_entier('ouvrier_id'),
        'tracteur_id' => post_entier('tracteur_id') ?: null, 'date' => date_valide($date) ? $date : null,
        'debut_prevu' => $debut ? $debut . ':00' : null, 'fin_prevue' => $fin ? $fin . ':00' : null, 'duree_prevue_min' => $duree,
        'consignes' => post_texte('consignes', 2000),
        'parcelles' => array_values(array_unique(array_filter(array_map('intval', (array)($_POST['parcelles'] ?? []))))),
        'options' => array_filter(array_map('intval', (array)($_POST['options'] ?? []))),
    ];
}

function erreurs_chantier(array $d): array
{
    $e = [];
    if (!$d['client_id'] || !valeur('SELECT COUNT(*) FROM clients WHERE id = ? AND archive_le IS NULL', [$d['client_id']])) $e[] = 'Choisissez le client.';
    if (!$d['outil_id'] || !valeur('SELECT COUNT(*) FROM outils WHERE id = ?', [$d['outil_id']])) $e[] = 'Choisissez l\'outil.';
    if (!$d['ouvrier_id'] || !valeur('SELECT COUNT(*) FROM personnel WHERE id = ?', [$d['ouvrier_id']])) $e[] = 'Choisissez l\'ouvrier.';
    if ($d['tracteur_id'] && !valeur('SELECT COUNT(*) FROM tracteurs WHERE id = ?', [$d['tracteur_id']])) $e[] = 'Tracteur inconnu.';
    if (!$d['date']) $e[] = 'Donnez la date.';
    if (!$d['debut_prevu'] || !$d['fin_prevue']) $e[] = 'Donnez le début et la fin prévus (HH:MM).';
    elseif ($d['fin_prevue'] <= $d['debut_prevu']) $e[] = 'La fin prévue est avant le début.';
    if ($d['duree_prevue_min'] === null || $d['duree_prevue_min'] <= 0 || $d['duree_prevue_min'] > 24 * 60) $e[] = 'Durée prévue entre 1 minute et 24 heures.';
    return $e;
}

/** Les champs d'un chantier en mots (noms au lieu des numéros), pour l'historique. */
function chantier_lisible(array $c): array
{
    $r = [];
    foreach (array_intersect_key($c, PLANNING_CHAMPS) as $k => $v) {
        $r[PLANNING_CHAMPS[$k]] = match ($k) {
            'client_id' => $v ? (string)valeur('SELECT nom FROM clients WHERE id = ?', [$v]) : '',
            'outil_id' => $v ? (string)valeur('SELECT nom FROM outils WHERE id = ?', [$v]) : '',
            'tracteur_id' => $v ? (string)valeur('SELECT nom FROM tracteurs WHERE id = ?', [$v]) : '',
            'ouvrier_id' => $v ? (string)valeur("SELECT CONCAT(prenom, ' ', nom) FROM personnel WHERE id = ?", [$v]) : '',
            'date' => $v ? date_fr((string)$v) : '',
            'debut_prevu', 'fin_prevue' => substr((string)$v, 0, 5),
            'duree_prevue_min' => $v ? duree_fr((int)$v) : '',
            default => (string)$v,
        };
    }
    return $r;
}

/** Crée ou modifie un chantier, avec ses parcelles et options. Renvoie l'id. */
function enregistrer_chantier(array $d, ?int $id): int
{
    return transaction(function () use ($d, $id) {
        $champs = array_intersect_key($d, PLANNING_CHAMPS);
        $avant = $id ? chantier($id) : null;
        if ($id) {
            mettre_a_jour('planning', $id, $champs + ['modifie_le' => date('Y-m-d H:i:s')]);
            requete('UPDATE planning SET version = version + 1 WHERE id = ?', [$id]);
            noter_changements('chantier', $id, chantier_lisible($avant), chantier_lisible($champs));
        } else {
            $id = inserer('planning', $champs + ['cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s'), 'modifie_le' => date('Y-m-d H:i:s'),
                'devis_id' => $d['devis_id'] ?? null]);
            noter_historique('chantier', $id, 'creation');
        }
        // Parcelles : seulement celles du client.
        requete('DELETE FROM planning_parcelles WHERE planning_id = ?', [$id]);
        foreach ($d['parcelles'] as $pid) {
            if (valeur('SELECT COUNT(*) FROM parcelles WHERE id = ? AND client_id = ?', [$pid, $d['client_id']])) {
                inserer('planning_parcelles', ['planning_id' => $id, 'parcelle_id' => $pid]);
            }
        }
        // Options : seulement les listes de cet outil.
        requete('DELETE FROM planning_options WHERE planning_id = ?', [$id]);
        foreach ($d['options'] as $lid => $vid) {
            if (valeur('SELECT COUNT(*) FROM outils_valeurs v JOIN outils_listes l ON l.id = v.liste_id WHERE v.id = ? AND l.id = ? AND l.outil_id = ?', [$vid, (int)$lid, $d['outil_id']])) {
                inserer('planning_options', ['planning_id' => $id, 'liste_id' => (int)$lid, 'valeur_id' => $vid]);
            }
        }
        return $id;
    });
}

/** Glisser-déposer : autre jour, et autre ouvrier (vue par ouvrier) ou autre tracteur (vue par tracteur). */
function deplacer_chantier(int $id, string $date, ?int $ouvrierId, ?int $tracteurId): ?string
{
    $c = chantier($id);
    if (!$c || $c['archive_le']) return 'Chantier introuvable.';
    if ($c['statut'] !== 'prevu') return 'Ce chantier est déjà fait : il ne se déplace plus.';
    if (!date_valide($date)) return 'Date incorrecte.';
    $d = ['date' => $date];
    if ($ouvrierId) {
        if (!valeur('SELECT COUNT(*) FROM personnel WHERE id = ? AND archive_le IS NULL', [$ouvrierId])) return 'Ouvrier inconnu.';
        $d['ouvrier_id'] = $ouvrierId;
    }
    if ($tracteurId) {
        if (!valeur('SELECT COUNT(*) FROM tracteurs WHERE id = ? AND archive_le IS NULL', [$tracteurId])) return 'Tracteur inconnu.';
        $d['tracteur_id'] = $tracteurId;
    }
    mettre_a_jour('planning', $id, $d + ['modifie_le' => date('Y-m-d H:i:s')]);
    requete('UPDATE planning SET version = version + 1 WHERE id = ?', [$id]);
    noter_changements('chantier', $id, chantier_lisible(array_intersect_key($c, $d)), chantier_lisible($d));
    return null;
}

/** Règle 8 : « Dupliquer sur le jour suivant » (le dimanche est sauté). */
function dupliquer_chantier_jour_suivant(int $id): int
{
    $c = chantier($id);
    $j = strtotime($c['date'] . ' +1 day');
    if ((int)date('N', $j) === 7) $j = strtotime('+1 day', $j);
    $d = array_intersect_key($c, PLANNING_CHAMPS);
    $d['date'] = date('Y-m-d', $j);
    $d['parcelles'] = array_map('intval', array_column(parcelles_chantier($id), 'id'));
    $d['options'] = options_chantier($id);
    $nouveau = enregistrer_chantier($d, null);
    noter_historique('chantier', $nouveau, 'duplication', null, null, 'copie du chantier du ' . date_fr($c['date']));
    return $nouveau;
}

/** Règle 7 : annuler = archiver avec un motif. Le chantier disparaît du téléphone. */
function annuler_chantier(int $id, string $motif): void
{
    requete("UPDATE planning SET archive_le = NOW(), motif_archive = ?, modifie_le = NOW(), version = version + 1 WHERE id = ?", [$motif, $id]);
    noter_historique('chantier', $id, 'archivage', 'motif', null, $motif);
}

function retablir_chantier(int $id): void
{
    requete('UPDATE planning SET archive_le = NULL, motif_archive = NULL, modifie_le = NOW(), version = version + 1 WHERE id = ?', [$id]);
    noter_historique('chantier', $id, 'desarchivage');
}

/** Règle 2 : un travail envoyé depuis « Commencer » fait passer son chantier à « fait ». */
function lier_travail_chantier(int $travailId, ?int $planningId, int $ouvrierId): void
{
    if (!$planningId || !table_existe('planning')) return;
    $p = ligne('SELECT id, statut, ouvrier_id FROM planning WHERE id = ?', [$planningId]);
    if (!$p) return;
    requete('UPDATE travaux SET planning_id = ? WHERE id = ?', [$planningId, $travailId]);
    if ($p['statut'] === 'prevu') {
        requete("UPDATE planning SET statut = 'fait', modifie_le = NOW() WHERE id = ?", [$planningId]);
        noter_historique('chantier', $planningId, 'modification', 'statut', 'prévu', 'fait (bon ' . $travailId . ')');
    }
}

/** Les chantiers des 7 prochains jours pour le téléphone (règle 1 : les siens, ou tout le planning si son réglage le permet). */
function planning_mobile(array $u): array
{
    if (!table_existe('planning')) return [];
    $tous = ($u['planning_visible'] ?? 'siens') === 'tous';
    $liste = chantiers_periode(date('Y-m-d'), date('Y-m-d', strtotime('+6 days')), $tous ? null : (int)$u['personne_id']);
    $ids = array_column($liste, 'id');
    $parcelles = []; $options = [];
    if ($ids) {
        $in = implode(',', array_map('intval', $ids));
        foreach (lignes("SELECT planning_id, parcelle_id FROM planning_parcelles WHERE planning_id IN ($in)") as $x) $parcelles[(int)$x['planning_id']][] = (int)$x['parcelle_id'];
        foreach (lignes("SELECT planning_id, liste_id, valeur_id FROM planning_options WHERE planning_id IN ($in)") as $x) $options[(int)$x['planning_id']][(string)$x['liste_id']] = (int)$x['valeur_id'];
    }
    $res = [];
    foreach ($liste as $c) {
        if ($c['statut'] !== 'prevu') continue;
        $id = (int)$c['id'];
        $res[] = [
            'id' => $id, 'date' => $c['date'], 'debut' => substr($c['debut_prevu'], 0, 5), 'fin' => substr($c['fin_prevue'], 0, 5),
            'client_id' => (int)$c['client_id'], 'client' => $c['client_nom'], 'outil_id' => (int)$c['outil_id'], 'outil' => $c['outil_nom'],
            'tracteur_id' => $c['tracteur_id'] ? (int)$c['tracteur_id'] : null, 'tracteur' => $c['tracteur_nom'],
            'parcelles' => $parcelles[$id] ?? [], 'options' => (object)($options[$id] ?? []), 'consignes' => $c['consignes'],
            'modifie_le' => $c['modifie_le'], 'mien' => (int)$c['ouvrier_id'] === (int)$u['personne_id'], 'ouvrier' => $c['ouvrier_prenom'],
        ];
    }
    return $res;
}

/** Lundi de la semaine d'une date. */
function lundi_de(string $date): string
{
    return date('Y-m-d', strtotime($date . ' -' . ((int)date('N', strtotime($date)) - 1) . ' days'));
}
