<?php
// Fiche 10 : relevés d'heures (prestation du chauffeur, absences encodées au bureau).
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux_bureau.php';

const ARRETS_RELEVE = ['pause' => 'Pause', 'panne' => 'Panne', 'entretien' => 'Entretien', 'attente' => 'Attente', 'deplacement' => 'Déplacement'];

function types_releves(bool $avecArchives = false): array
{
    return lignes('SELECT * FROM releves_types' . ($avecArchives ? '' : ' WHERE archive_le IS NULL') . ' ORDER BY archive_le IS NOT NULL, ordre, nom');
}

function type_travail_id(): int
{
    $id = valeur("SELECT id FROM releves_types WHERE nom = 'Travail'");
    return $id ? (int)$id : (int)valeur('SELECT id FROM releves_types ORDER BY ordre LIMIT 1');
}

function releve(int $id): ?array
{
    return ligne('SELECT r.*, t.nom AS type_nom, p.prenom, p.nom AS ouvrier_nom, p.initiales FROM releves r
                  JOIN releves_types t ON t.id = r.type_id JOIN personnel p ON p.id = r.ouvrier_id WHERE r.id = ?', [$id]);
}

/** Durée = fin − début − pause (la panne et l'entretien ne sont pas déduits, comme dans LÉA, à confirmer). */
function duree_releve(?string $debut, ?string $fin, int $pause): ?int
{
    if (!$debut || !$fin) return null;
    return max(0, (int)round((strtotime($fin) - strtotime($debut)) / 60) - $pause);
}

/** Reçoit une prestation envoyée par le téléphone (même adresse que les travaux, type = prestation). */
function recevoir_releve(array $e, array $u): array
{
    if (!uuid_valide($e['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    $deja = valeur('SELECT id FROM releves WHERE uuid = ?', [$e['uuid']]);
    if ($deja) return ['ok' => true, 'id' => (int)$deja, 'deja' => true];
    $debut = lire_date_heure($e['date_debut'] ?? null);
    $fin = lire_date_heure($e['date_fin'] ?? null);
    $m = [];
    if (!$debut) $m[] = 'début';
    if (!$fin) $m[] = 'fin';
    if ($debut && $fin && $fin <= $debut) $m[] = 'la fin est avant le début';
    if ($debut && $fin && strtotime($fin) - strtotime($debut) > 24 * 3600) $m[] = 'heures : plus de 24 heures';
    if ($m) return ['ok' => false, 'manque' => $m];
    $arrets = [];
    foreach (['pause', 'panne', 'entretien'] as $k) $arrets[$k . '_min'] = minutes_positives($e[$k . '_min'] ?? 0);
    $id = inserer('releves', [
        'uuid' => strtolower($e['uuid']), 'ouvrier_id' => (int)$u['personne_id'], 'type_id' => type_travail_id(),
        'date' => substr($debut, 0, 10), 'debut' => $debut, 'fin' => $fin, 'duree_min' => duree_releve($debut, $fin, $arrets['pause_min']),
        'commentaire' => mb_substr(trim((string)($e['commentaire'] ?? '')), 0, 2000) ?: null,
        'statut' => 'a_valider', 'source' => 'mobile', 'envoye_le' => date('Y-m-d H:i:s'), 'cree_par' => (int)$u['id'], 'cree_le' => date('Y-m-d H:i:s'),
    ] + $arrets);
    noter_historique('releve', $id, 'creation', null, null, 'envoyé du mobile');
    return ['ok' => true, 'id' => $id, 'deja' => false];
}

/** Relevés envoyés ces 7 derniers jours par ce chauffeur (liste « Envoyés » du mobile). */
function releves_envoyes(int $personneId): array
{
    return array_map(fn($r) => ['type' => 'prestation', 'uuid' => $r['uuid'], 'client' => 'Prestation', 'outil' => duree_fr($r['duree_min'] !== null ? (int)$r['duree_min'] : null),
        'date_debut' => $r['debut'], 'date_fin' => $r['fin'], 'statut' => $r['statut'], 'envoye_le' => $r['envoye_le']],
        lignes("SELECT * FROM releves WHERE ouvrier_id = ? AND source = 'mobile' AND envoye_le >= ? AND archive_le IS NULL ORDER BY envoye_le DESC LIMIT 50",
            [$personneId, date('Y-m-d H:i:s', strtotime('-7 days'))]));
}

function chercher_releves(array $f): array
{
    $onglet = $f['onglet'] ?? 'a_valider';
    $where = [$onglet === 'archives' ? 'r.archive_le IS NOT NULL' : 'r.archive_le IS NULL'];
    if ($onglet === 'a_valider') $where[] = "r.statut = 'a_valider'";
    if ($onglet === 'valides') $where[] = "r.statut = 'valide'";
    $params = [];
    if (!empty($f['ouvrier_id'])) { $where[] = 'r.ouvrier_id = ?'; $params[] = (int)$f['ouvrier_id']; }
    if (!empty($f['type_id'])) { $where[] = 'r.type_id = ?'; $params[] = (int)$f['type_id']; }
    if (!empty($f['du'])) { $where[] = 'r.date >= ?'; $params[] = $f['du']; }
    if (!empty($f['au'])) { $where[] = 'r.date <= ?'; $params[] = $f['au']; }
    $ordre = $onglet === 'a_valider' ? 'r.date ASC, p.prenom, r.debut' : 'r.date DESC, p.prenom, r.debut';
    return lignes("SELECT r.*, t.nom AS type_nom, p.prenom, p.nom AS ouvrier_nom, p.initiales,
                          (SELECT SUM(x.duree_min) FROM travaux x WHERE x.ouvrier_id = r.ouvrier_id AND x.archive_le IS NULL AND x.statut <> 'planifie' AND DATE(x.date_debut) = r.date) AS travaux_min
                   FROM releves r JOIN releves_types t ON t.id = r.type_id JOIN personnel p ON p.id = r.ouvrier_id
                   WHERE " . implode(' AND ', $where) . " ORDER BY $ordre LIMIT 1000", $params);
}

/** Totaux des relevés listés, par ouvrier et par type. */
function totaux_releves(array $releves): array
{
    $t = [];
    foreach ($releves as $r) {
        $nom = trim($r['prenom'] . ' ' . $r['ouvrier_nom']);
        $t[$nom][$r['type_nom']] = ($t[$nom][$r['type_nom']] ?? 0) + (int)$r['duree_min'];
    }
    ksort($t);
    return $t;
}

function nb_releves_a_valider(): int
{
    return table_existe('releves') ? (int)valeur("SELECT COUNT(*) FROM releves WHERE statut = 'a_valider' AND archive_le IS NULL") : 0;
}

/** Relevés du même ouvrier qui se chevauchent (avertissement sans blocage). */
function releves_chevauches(array $r): array
{
    if (!$r['debut'] || !$r['fin']) return [];
    return lignes('SELECT r.id, r.debut, r.fin, t.nom AS type_nom FROM releves r JOIN releves_types t ON t.id = r.type_id
                   WHERE r.ouvrier_id = ? AND r.id <> ? AND r.archive_le IS NULL AND r.debut < ? AND r.fin > ?', [$r['ouvrier_id'], $r['id'], $r['fin'], $r['debut']]);
}

/** Lit le formulaire du bureau. Début et fin sont des heures ; une fin plus petite que le début tombe le lendemain. */
function releve_depuis_post(): array
{
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['date'] ?? '')) ? $_POST['date'] : null;
    $heure = fn($k) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($_POST[$k] ?? '')) ? $_POST[$k] : null;
    $hd = $heure('debut');
    $hf = $heure('fin');
    $debut = $date && $hd ? "$date $hd:00" : null;
    $fin = $date && $hf ? "$date $hf:00" : null;
    if ($debut && $fin && $fin <= $debut) $fin = date('Y-m-d H:i:s', strtotime($fin . ' +1 day'));   // nuit
    $d = [
        'ouvrier_id' => post_entier('ouvrier_id'),
        'type_id' => post_entier('type_id'),
        'date' => $date, 'debut' => $debut, 'fin' => $fin,
        'km' => ($k = lire_nombre($_POST['km'] ?? '')) !== null && $k >= 0 ? round($k, 1) : null,
        'commentaire' => post_texte('commentaire', 2000),
    ];
    foreach (array_keys(ARRETS_RELEVE) as $k) $d[$k . '_min'] = minutes_positives($_POST[$k . '_min'] ?? 0);
    $heures = lire_nombre($_POST['duree_h'] ?? '');
    $d['duree_min'] = $debut && $fin ? duree_releve($debut, $fin, $d['pause_min']) : ($heures !== null && $heures >= 0 ? (int)round($heures * 60) : null);
    return $d;
}

function valider_releve_form(array $d): array
{
    $e = [];
    if (!$d['ouvrier_id'] || !valeur('SELECT COUNT(*) FROM personnel WHERE id = ?', [$d['ouvrier_id']])) $e['ouvrier_id'] = "Choisissez l'ouvrier.";
    if (!$d['type_id'] || !valeur('SELECT COUNT(*) FROM releves_types WHERE id = ?', [$d['type_id']])) $e['type_id'] = 'Choisissez le type.';
    if (!$d['date']) $e['date'] = 'La date est obligatoire.';
    $travail = $d['type_id'] && (int)$d['type_id'] === type_travail_id();
    if ($travail && (!$d['debut'] || !$d['fin'])) $e['debut'] = 'Début et fin sont obligatoires pour le type Travail.';
    if (!$travail && !$d['debut'] && $d['duree_min'] === null) $e['duree_h'] = 'Donnez le début et la fin, ou seulement une durée (ex. 8).';
    if ($d['debut'] && $d['fin'] && strtotime($d['fin']) - strtotime($d['debut']) > 24 * 3600) $e['fin'] = 'Plus de 24 heures.';
    return $e;
}

function resume_releve(int $id): array
{
    $r = releve($id);
    if (!$r) return [];
    $res = ['Ouvrier' => trim($r['prenom'] . ' ' . $r['ouvrier_nom']), 'Type' => $r['type_nom'], 'Date' => date_fr($r['date']),
        'Début' => $r['debut'] ? date('H:i', strtotime($r['debut'])) : null, 'Fin' => $r['fin'] ? date_fr($r['fin'], true) : null,
        'Durée' => duree_fr($r['duree_min'] !== null ? (int)$r['duree_min'] : null)];
    foreach (ARRETS_RELEVE as $k => $l) $res[$l] = (int)$r[$k . '_min'] ? $r[$k . '_min'] . ' min' : null;
    $res['Kilomètres'] = $r['km'] !== null ? nombre_fr($r['km'], 1) : null;
    $res['Commentaire'] = $r['commentaire'];
    return $res;
}

function enregistrer_releve(array $d, ?int $id): int
{
    return transaction(function () use ($d, $id) {
        if ($id) {
            $avant = resume_releve($id);
            mettre_a_jour('releves', $id, $d);
            requete('UPDATE releves SET version = version + 1 WHERE id = ?', [$id]);
            noter_changements_travail_generique('releve', $id, $avant, resume_releve($id));
            return $id;
        }
        $id = inserer('releves', $d + ['statut' => 'a_valider', 'source' => 'bureau', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
        noter_historique('releve', $id, 'creation', null, null, 'encodé au bureau');
        return $id;
    });
}

function noter_changements_travail_generique(string $fiche, int $id, array $avant, array $apres): void
{
    foreach (array_unique(array_merge(array_keys($avant), array_keys($apres))) as $champ) {
        $a = $avant[$champ] ?? null;
        $b = $apres[$champ] ?? null;
        if ((string)$a !== (string)$b) noter_historique($fiche, $id, 'modification', $champ, $a, $b);
    }
}

/** Congé de plusieurs jours : un relevé par jour (week-ends sautés si demandé). Renvoie le nombre créé. */
function creer_absences(array $d, string $du, string $au, bool $sansWeekend): int
{
    $n = 0;
    for ($j = strtotime($du); $j <= strtotime($au) && $n < 366; $j = strtotime('+1 day', $j)) {
        if ($sansWeekend && (int)date('N', $j) >= 6) continue;
        $jour = date('Y-m-d', $j);
        $x = $d;
        $x['date'] = $jour;
        if ($d['debut']) { $x['debut'] = $jour . substr($d['debut'], 10); $x['fin'] = date('Y-m-d H:i:s', strtotime($x['debut']) + (strtotime($d['fin']) - strtotime($d['debut']))); }
        enregistrer_releve($x, null);
        $n++;
    }
    return $n;
}

function historique_releve(int $id): array
{
    return lignes("SELECT h.*, COALESCE(p.initiales, p.prenom) AS qui FROM historique h
                   LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id LEFT JOIN personnel p ON p.id = u.personne_id
                   WHERE h.fiche = 'releve' AND h.fiche_id = ? ORDER BY h.le DESC, h.id DESC LIMIT 200", [$id]);
}

function sous_menu_personnel(string $actif): string
{
    $nb = nb_releves_a_valider();
    $html = '<nav class="filtres" aria-label="Personnel et heures">';
    $html .= '<a class="filtre' . ($actif === 'personnel' ? ' actif' : '') . '" href="' . e(url('personnel')) . '">Personnel</a>';
    if (peut('releves')) $html .= '<a class="filtre' . ($actif === 'releves' ? ' actif' : '') . '" href="' . e(url('releves')) . '">Relevés d\'heures' . ($nb ? ' <span class="badge">' . $nb . '</span>' : '') . '</a>';
    return $html . '</nav>';
}

/** « Auj. », « Hier », sinon « Mar 02/12 ». */
function jour_court(string $date): string
{
    if ($date === date('Y-m-d')) return 'Auj.';
    if ($date === date('Y-m-d', strtotime('-1 day'))) return 'Hier';
    $j = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'][(int)date('w', strtotime($date))];
    return $j . ' ' . date('d/m', strtotime($date));
}
