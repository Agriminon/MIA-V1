<?php
// Fiche 11 : entretiens (plan d'entretien, entretiens faits) et pleins de carburant.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
require_once MIA_RACINE . '/app/lib/releves.php';   // noter_changements_travail_generique, jour_court

const MATERIEL_TYPES = ['tracteur' => 'Tracteur', 'outil' => 'Outil'];

/* ================= Listes de base ================= */

function types_entretien(bool $avecArchives = false): array
{
    return lignes('SELECT * FROM entretiens_types' . ($avecArchives ? '' : ' WHERE archive_le IS NULL') . " ORDER BY archive_le IS NOT NULL, nom = 'Autre', nom");
}

function citernes(bool $avecArchives = false): array
{
    return lignes('SELECT * FROM citernes' . ($avecArchives ? '' : ' WHERE archive_le IS NULL') . ' ORDER BY archive_le IS NOT NULL, nom');
}

function materiel_nom(string $type, int $id): string
{
    $table = $type === 'outil' ? 'outils' : 'tracteurs';
    return (string)(valeur("SELECT nom FROM $table WHERE id = ?", [$id]) ?? '?');
}

function materiel_url(string $type, int $id, string $onglet = 'entretiens'): string
{
    return url($type === 'outil' ? 'outil' : 'tracteur', ['id' => $id, 'onglet' => $onglet]);
}

/** Tracteurs puis outils, pour une liste déroulante (valeur « tracteur:3 »). */
function choix_materiel(?string $garder = null): array
{
    [$gt, $gi] = lire_materiel($garder) ?? [null, 0];
    $res = [];
    foreach (lignes('SELECT id, nom FROM tracteurs WHERE archive_le IS NULL OR id = ? ORDER BY nom', [$gt === 'tracteur' ? $gi : 0]) as $t) $res['Tracteurs']['tracteur:' . $t['id']] = $t['nom'];
    foreach (lignes('SELECT id, nom FROM outils WHERE archive_le IS NULL OR id = ? ORDER BY nom', [$gt === 'outil' ? $gi : 0]) as $o) $res['Outils']['outil:' . $o['id']] = $o['nom'];
    return $res;
}

/** « tracteur:3 » → ['tracteur', 3] si ce matériel existe. */
function lire_materiel(?string $v): ?array
{
    if (!$v || !preg_match('/^(tracteur|outil):(\d+)$/', $v, $m)) return null;
    $table = $m[1] === 'outil' ? 'outils' : 'tracteurs';
    return valeur("SELECT COUNT(*) FROM $table WHERE id = ?", [(int)$m[2]]) ? [$m[1], (int)$m[2]] : null;
}

/* ================= Plan d'entretien et échéances ================= */

function plan_entretien(int $id): ?array
{
    $p = ligne('SELECT p.*, t.nom AS type_nom FROM plans_entretien p JOIN entretiens_types t ON t.id = p.type_id WHERE p.id = ?', [$id]);
    if ($p) $p['produits'] = array_map('intval', array_column(lignes('SELECT produit_id FROM plans_entretien_produits WHERE plan_id = ?', [$id]), 'produit_id'));
    return $p;
}

/** Lignes du plan d'un matériel, chacune avec son échéance calculée. */
function plans_de(string $type, int $id, bool $avecArchives = false): array
{
    $plans = lignes('SELECT p.*, t.nom AS type_nom FROM plans_entretien p JOIN entretiens_types t ON t.id = p.type_id
                     WHERE p.materiel_type = ? AND p.materiel_id = ?' . ($avecArchives ? '' : ' AND p.archive_le IS NULL') . ' ORDER BY p.archive_le IS NOT NULL, t.nom', [$type, $id]);
    foreach ($plans as &$p) {
        $p['produits'] = lignes('SELECT pr.id, pr.nom FROM plans_entretien_produits x JOIN produits pr ON pr.id = x.produit_id WHERE x.plan_id = ? ORDER BY pr.nom', [$p['id']]);
        $p['etat'] = echeance_plan($p);
    }
    return $plans;
}

/** Heures de travail d'un outil depuis une date (outil sans compteur : on additionne ses travaux). */
function heures_outil_depuis(int $outilId, string $date): float
{
    return round((float)valeur("SELECT COALESCE(SUM(duree_min), 0) FROM travaux WHERE outil_id = ? AND archive_le IS NULL AND statut <> 'planifie' AND date_debut >= ?", [$outilId, $date]) / 60, 1);
}

/**
 * Échéance d'une ligne du plan. Le point de départ est le dernier entretien validé de ce type sur ce matériel,
 * sinon la date et le compteur notés dans le plan.
 * Renvoie couleur (rouge, orange, vert, gris), texte (« dans 58 h »), reste_h, reste_j, dernier_date, dernier_compteur, prochain_h, prochain_date.
 */
function echeance_plan(array $p): array
{
    $dernier = ligne("SELECT date, compteur FROM entretiens WHERE materiel_type = ? AND materiel_id = ? AND type_id = ? AND statut = 'valide' AND archive_le IS NULL
                      ORDER BY date DESC, id DESC LIMIT 1", [$p['materiel_type'], $p['materiel_id'], $p['type_id']]);
    $depDate = $p['depart_date'];
    $depCompteur = $p['depart_compteur'] !== null ? (float)$p['depart_compteur'] : null;
    if ($dernier && $dernier['date'] >= $depDate) {
        $depDate = $dernier['date'];
        $depCompteur = $dernier['compteur'] !== null ? (float)$dernier['compteur'] : null;
    }
    $r = ['dernier_date' => $depDate, 'dernier_compteur' => $depCompteur, 'reste_h' => null, 'reste_j' => null, 'prochain_h' => null, 'prochain_date' => null, 'courant' => null];

    if ($p['tous_les_h']) {
        if ($p['materiel_type'] === 'outil') {
            $fait = heures_outil_depuis((int)$p['materiel_id'], $depDate);
            $r['courant'] = $fait;
            $r['reste_h'] = round((int)$p['tous_les_h'] - $fait, 1);
        } else {
            $courant = valeur('SELECT compteur_h FROM tracteurs WHERE id = ?', [$p['materiel_id']]);
            $r['courant'] = $courant !== null ? (float)$courant : null;
            if ($depCompteur !== null) $r['prochain_h'] = $depCompteur + (int)$p['tous_les_h'];
            if ($r['prochain_h'] !== null && $r['courant'] !== null) $r['reste_h'] = round($r['prochain_h'] - $r['courant'], 1);
        }
    }
    if ($p['tous_les_jours']) {
        $r['prochain_date'] = date('Y-m-d', strtotime($depDate . ' +' . (int)$p['tous_les_jours'] . ' days'));
        $r['reste_j'] = (int)round((strtotime($r['prochain_date']) - strtotime(date('Y-m-d'))) / 86400);
    }

    $rouge = ($r['reste_h'] !== null && $r['reste_h'] <= 0) || ($r['reste_j'] !== null && $r['reste_j'] <= 0);
    $orange = ($r['reste_h'] !== null && $r['reste_h'] <= (int)$p['prevenir_h']) || ($r['reste_j'] !== null && $r['reste_j'] <= (int)$p['prevenir_jours']);
    $r['couleur'] = $rouge ? 'rouge' : ($orange ? 'orange' : ($r['reste_h'] === null && $r['reste_j'] === null ? 'gris' : 'vert'));

    // Texte : on garde l'échéance la plus proche (« le premier atteint »).
    $morceaux = [];
    if ($r['reste_h'] !== null) $morceaux[] = $r['reste_h'] > 0 ? 'dans ' . nombre_fr($r['reste_h'], 0) . ' h' : 'dépassé de ' . nombre_fr(-$r['reste_h'], 0) . ' h';
    if ($r['reste_j'] !== null) $morceaux[] = $r['reste_j'] > 0 ? 'dans ' . $r['reste_j'] . ' jour' . ($r['reste_j'] > 1 ? 's' : '') : ($r['reste_j'] === 0 ? "aujourd'hui" : 'dépassé de ' . -$r['reste_j'] . ' jour' . (-$r['reste_j'] > 1 ? 's' : ''));
    if (!$morceaux) $morceaux[] = $p['tous_les_h'] && $p['materiel_type'] === 'tracteur' ? 'compteur inconnu' : '—';
    $r['texte'] = implode(' ou ', $morceaux);
    // Pour trier par urgence : une heure de tracteur vaut environ une demi-journée.
    $r['urgence'] = min($r['reste_h'] !== null ? $r['reste_h'] / 2 : 99999, $r['reste_j'] ?? 99999);
    return $r;
}

/** Toutes les lignes de plan dues ou bientôt dues (bloc « À surveiller », onglet « À faire »). */
function entretiens_a_faire(bool $seulementUrgents = true): array
{
    if (!table_existe('plans_entretien')) return [];
    $plans = lignes("SELECT p.*, t.nom AS type_nom, COALESCE(tr.nom, o.nom) AS materiel_nom FROM plans_entretien p
                     JOIN entretiens_types t ON t.id = p.type_id
                     LEFT JOIN tracteurs tr ON p.materiel_type = 'tracteur' AND tr.id = p.materiel_id
                     LEFT JOIN outils o ON p.materiel_type = 'outil' AND o.id = p.materiel_id
                     WHERE p.archive_le IS NULL AND COALESCE(tr.archive_le, o.archive_le) IS NULL AND COALESCE(tr.id, o.id) IS NOT NULL");
    $res = [];
    foreach ($plans as $p) {
        $p['etat'] = echeance_plan($p);
        if ($seulementUrgents && !in_array($p['etat']['couleur'], ['rouge', 'orange'], true)) continue;
        $res[] = $p;
    }
    usort($res, fn($a, $b) => [$a['etat']['couleur'] !== 'rouge', $a['etat']['urgence']] <=> [$b['etat']['couleur'] !== 'rouge', $b['etat']['urgence']]);
    return $res;
}

function pastille_echeance(string $couleur): string
{
    $c = ['rouge' => '#E5484D', 'orange' => '#FFB020', 'vert' => '#30A46C', 'gris' => '#B0B0B0'][$couleur] ?? '#B0B0B0';
    $l = ['rouge' => 'dépassé', 'orange' => 'bientôt', 'vert' => 'à jour', 'gris' => 'inconnu'][$couleur] ?? '';
    return '<span class="pastille" style="background:' . $c . '" title="' . e($l) . '"></span><span class="cache">' . e($l) . '</span>';
}

function plan_depuis_post(): array
{
    $int = fn($k) => ($v = lire_nombre($_POST[$k] ?? '')) !== null && $v > 0 ? (int)round($v) : null;
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['depart_date'] ?? '')) ? $_POST['depart_date'] : date('Y-m-d');
    return [
        'type_id' => post_entier('type_id'),
        'tous_les_h' => $int('tous_les_h'), 'tous_les_jours' => $int('tous_les_jours'),
        'prevenir_h' => $int('prevenir_h') ?? 50, 'prevenir_jours' => $int('prevenir_jours') ?? 7,
        'depart_compteur' => ($v = lire_nombre($_POST['depart_compteur'] ?? '')) !== null && $v >= 0 ? round($v, 1) : null,
        'depart_date' => $date,
        'produits' => array_values(array_unique(array_filter(array_map('intval', (array)($_POST['produits'] ?? []))))),
    ];
}

function erreurs_plan(array $d): array
{
    $e = [];
    if (!$d['type_id'] || !valeur('SELECT COUNT(*) FROM entretiens_types WHERE id = ?', [$d['type_id']])) $e[] = "Choisissez le type d'entretien.";
    if (!$d['tous_les_h'] && !$d['tous_les_jours']) $e[] = 'Donnez « tous les … heures », « tous les … jours », ou les deux.';
    if ($d['depart_date'] > date('Y-m-d')) $e[] = 'La date du dernier entretien est dans le futur.';
    return $e;
}

function enregistrer_plan(string $type, int $materielId, array $d, ?int $id): int
{
    return transaction(function () use ($type, $materielId, $d, $id) {
        $produits = $d['produits'];
        unset($d['produits']);
        if ($id) {
            mettre_a_jour('plans_entretien', $id, $d);
            requete('DELETE FROM plans_entretien_produits WHERE plan_id = ?', [$id]);
        } else {
            $id = inserer('plans_entretien', $d + ['materiel_type' => $type, 'materiel_id' => $materielId, 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
        }
        foreach ($produits as $pid) {
            if (valeur('SELECT COUNT(*) FROM produits WHERE id = ?', [$pid])) inserer('plans_entretien_produits', ['plan_id' => $id, 'produit_id' => $pid]);
        }
        $nomType = valeur('SELECT nom FROM entretiens_types WHERE id = ?', [$d['type_id']]);
        noter_historique($type, $materielId, 'modification', "Plan d'entretien", null, $nomType . ' : ' . texte_frequence($d));
        return $id;
    });
}

function texte_frequence(array $p): string
{
    $m = [];
    if (!empty($p['tous_les_h'])) $m[] = 'toutes les ' . $p['tous_les_h'] . ' h';
    if (!empty($p['tous_les_jours'])) $m[] = 'tous les ' . $p['tous_les_jours'] . ' jours';
    return implode(' ou ', $m);
}

/** Un compteur validé plus grand que celui du tracteur devient son compteur (fiche 11, règle 2). */
function avancer_compteur_tracteur(int $tracteurId, ?float $compteur, string $pourquoi): void
{
    if ($compteur === null) return;
    $avant = valeur('SELECT compteur_h FROM tracteurs WHERE id = ?', [$tracteurId]);
    if ($avant !== null && $compteur <= (float)$avant) return;
    requete('UPDATE tracteurs SET compteur_h = ? WHERE id = ?', [$compteur, $tracteurId]);
    noter_historique('tracteur', $tracteurId, 'modification', 'compteur_h', $avant, nombre_fr($compteur, 1) . ' (' . $pourquoi . ')');
}

/* ================= Entretiens faits ================= */

function entretien(int $id): ?array
{
    return ligne('SELECT e.*, t.nom AS type_nom, p.prenom, p.nom AS ouvrier_nom, p.initiales,
                         COALESCE(tr.nom, o.nom) AS materiel_nom
                  FROM entretiens e JOIN entretiens_types t ON t.id = e.type_id LEFT JOIN personnel p ON p.id = e.ouvrier_id
                  LEFT JOIN tracteurs tr ON e.materiel_type = \'tracteur\' AND tr.id = e.materiel_id
                  LEFT JOIN outils o ON e.materiel_type = \'outil\' AND o.id = e.materiel_id
                  WHERE e.id = ?', [$id]);
}

function produits_entretien(int $id): array
{
    return lignes('SELECT ep.*, p.nom, p.unite_stock FROM entretiens_produits ep JOIN produits p ON p.id = ep.produit_id WHERE ep.entretien_id = ? ORDER BY ep.id', [$id]);
}

function plan_correspondant(string $type, int $materielId, int $typeId): ?int
{
    $id = valeur('SELECT id FROM plans_entretien WHERE materiel_type = ? AND materiel_id = ? AND type_id = ? AND archive_le IS NULL ORDER BY id LIMIT 1', [$type, $materielId, $typeId]);
    return $id ? (int)$id : null;
}

/** Reçoit un entretien envoyé par le téléphone. */
function recevoir_entretien(array $e, array $u): array
{
    if (!uuid_valide($e['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    $deja = valeur('SELECT id FROM entretiens WHERE uuid = ?', [$e['uuid']]);
    if ($deja) return ['ok' => true, 'id' => (int)$deja, 'deja' => true];
    $mat = lire_materiel(($e['materiel_type'] ?? '') . ':' . (int)($e['materiel_id'] ?? 0));
    $typeId = (int)($e['type_id'] ?? 0);
    $debut = lire_date_heure($e['date_debut'] ?? null);
    $fin = lire_date_heure($e['date_fin'] ?? null);
    $m = [];
    if (!$mat) $m[] = 'matériel';
    if (!$typeId || !valeur('SELECT COUNT(*) FROM entretiens_types WHERE id = ?', [$typeId])) $m[] = 'type';
    if (!$debut) $m[] = 'début';
    if (!$fin) $m[] = 'fin';
    if ($debut && $fin && $fin <= $debut) $m[] = 'la fin est avant le début';
    if ($m) return ['ok' => false, 'manque' => $m];
    $compteur = is_numeric($e['compteur'] ?? null) && (float)$e['compteur'] >= 0 ? round((float)$e['compteur'], 1) : null;
    return transaction(function () use ($e, $u, $mat, $typeId, $debut, $fin, $compteur) {
        $id = inserer('entretiens', [
            'uuid' => strtolower($e['uuid']), 'materiel_type' => $mat[0], 'materiel_id' => $mat[1], 'type_id' => $typeId,
            'plan_id' => plan_correspondant($mat[0], $mat[1], $typeId), 'ouvrier_id' => (int)$u['personne_id'],
            'date' => substr($debut, 0, 10), 'debut' => $debut, 'fin' => $fin, 'duree_min' => duree_releve($debut, $fin, 0),
            'compteur' => $compteur, 'remarque' => mb_substr(trim((string)($e['remarque'] ?? '')), 0, 5000) ?: null,
            'statut' => 'a_valider', 'source' => 'mobile', 'envoye_le' => date('Y-m-d H:i:s'), 'cree_par' => (int)$u['id'], 'cree_le' => date('Y-m-d H:i:s'),
        ]);
        foreach (array_slice((array)($e['produits'] ?? []), 0, 30) as $p) {
            $pid = (int)($p['produit_id'] ?? 0);
            if (!$pid || !valeur('SELECT COUNT(*) FROM produits WHERE id = ?', [$pid])) continue;
            $q = is_numeric($p['quantite'] ?? null) && (float)$p['quantite'] >= 0 ? round((float)$p['quantite'], 2) : null;
            inserer('entretiens_produits', ['entretien_id' => $id, 'produit_id' => $pid, 'quantite' => $q]);
        }
        noter_historique('entretien', $id, 'creation', null, null, 'envoyé du mobile');
        return ['ok' => true, 'id' => $id, 'deja' => false];
    });
}

function chercher_entretiens(array $f): array
{
    $onglet = $f['onglet'] ?? 'a_valider';
    $where = [$onglet === 'archives' ? 'e.archive_le IS NOT NULL' : 'e.archive_le IS NULL'];
    if ($onglet === 'a_valider') $where[] = "e.statut = 'a_valider'";
    if ($onglet === 'realises') $where[] = "e.statut = 'valide'";
    $params = [];
    if (!empty($f['materiel'])) { $where[] = 'e.materiel_type = ? AND e.materiel_id = ?'; $params[] = $f['materiel'][0]; $params[] = $f['materiel'][1]; }
    if (!empty($f['type_id'])) { $where[] = 'e.type_id = ?'; $params[] = (int)$f['type_id']; }
    if (!empty($f['du'])) { $where[] = 'e.date >= ?'; $params[] = $f['du']; }
    if (!empty($f['au'])) { $where[] = 'e.date <= ?'; $params[] = $f['au']; }
    $ordre = $onglet === 'a_valider' ? 'e.date ASC, e.id' : 'e.date DESC, e.id DESC';
    return lignes("SELECT e.*, t.nom AS type_nom, p.prenom, p.initiales, COALESCE(tr.nom, o.nom) AS materiel_nom,
                          (SELECT GROUP_CONCAT(pr.nom ORDER BY ep.id SEPARATOR ', ') FROM entretiens_produits ep JOIN produits pr ON pr.id = ep.produit_id WHERE ep.entretien_id = e.id) AS produits_noms
                   FROM entretiens e JOIN entretiens_types t ON t.id = e.type_id LEFT JOIN personnel p ON p.id = e.ouvrier_id
                   LEFT JOIN tracteurs tr ON e.materiel_type = 'tracteur' AND tr.id = e.materiel_id
                   LEFT JOIN outils o ON e.materiel_type = 'outil' AND o.id = e.materiel_id
                   WHERE " . implode(' AND ', $where) . " ORDER BY $ordre LIMIT " . (int)($f['limite'] ?? 1000), $params);
}

function nb_entretiens_a_valider(): int
{
    return table_existe('entretiens') ? (int)valeur("SELECT COUNT(*) FROM entretiens WHERE statut = 'a_valider' AND archive_le IS NULL") : 0;
}

function entretien_depuis_post(): array
{
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['date'] ?? '')) ? $_POST['date'] : null;
    $heure = fn($k) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($_POST[$k] ?? '')) ? $_POST[$k] : null;
    $debut = $date && $heure('debut') ? $date . ' ' . $heure('debut') . ':00' : null;
    $fin = $date && $heure('fin') ? $date . ' ' . $heure('fin') . ':00' : null;
    if ($debut && $fin && $fin <= $debut) $fin = date('Y-m-d H:i:s', strtotime($fin . ' +1 day'));
    $mat = lire_materiel((string)($_POST['materiel'] ?? ''));
    $produits = [];
    foreach ((array)($_POST['produit_id'] ?? []) as $i => $pid) {
        $pid = (int)$pid;
        if (!$pid) continue;
        $q = lire_nombre($_POST['quantite'][$i] ?? '');
        $produits[] = ['produit_id' => $pid, 'quantite' => $q !== null && $q >= 0 ? round($q, 2) : null];
    }
    return [
        'materiel_type' => $mat[0] ?? null, 'materiel_id' => $mat[1] ?? null,
        'type_id' => post_entier('type_id'), 'ouvrier_id' => post_entier('ouvrier_id'),
        'date' => $date, 'debut' => $debut, 'fin' => $fin, 'duree_min' => duree_releve($debut, $fin, 0),
        'compteur' => ($v = lire_nombre($_POST['compteur'] ?? '')) !== null && $v >= 0 ? round($v, 1) : null,
        'remarque' => post_texte('remarque', 5000), 'pieces' => post_texte('pieces', 2000),
        'cout' => ($v = lire_nombre($_POST['cout'] ?? '')) !== null && $v >= 0 ? round($v, 2) : null,
        'produits' => $produits,
    ];
}

function erreurs_entretien(array $d): array
{
    $e = [];
    if (!$d['materiel_type']) $e['materiel'] = 'Choisissez le tracteur ou l\'outil.';
    if (!$d['type_id'] || !valeur('SELECT COUNT(*) FROM entretiens_types WHERE id = ?', [$d['type_id']])) $e['type_id'] = 'Choisissez le type.';
    if (!$d['date']) $e['date'] = 'La date est obligatoire.';
    if ($d['debut'] && $d['fin'] && strtotime($d['fin']) - strtotime($d['debut']) > 24 * 3600) $e['fin'] = 'Plus de 24 heures.';
    return $e;
}

function resume_entretien(int $id): array
{
    $x = entretien($id);
    if (!$x) return [];
    return [
        'Matériel' => $x['materiel_nom'], 'Type' => $x['type_nom'], 'Ouvrier' => trim(($x['prenom'] ?? '') . ' ' . ($x['ouvrier_nom'] ?? '')) ?: null,
        'Date' => date_fr($x['date']), 'Début' => $x['debut'] ? date('H:i', strtotime($x['debut'])) : null, 'Fin' => $x['fin'] ? date('H:i', strtotime($x['fin'])) : null,
        'Compteur' => $x['compteur'] !== null ? nombre_fr($x['compteur'], 1) : null,
        'Produits' => implode(', ', array_map(fn($p) => $p['nom'] . ($p['quantite'] !== null ? ' ' . nombre_fr($p['quantite'], 2) : ''), produits_entretien($id))) ?: null,
        'Pièces' => $x['pieces'], 'Coût' => $x['cout'] !== null ? nombre_fr($x['cout'], 2) . ' €' : null, 'Remarque' => $x['remarque'],
    ];
}

function enregistrer_entretien(array $d, ?int $id): int
{
    return transaction(function () use ($d, $id) {
        $produits = $d['produits'];
        unset($d['produits']);
        $d['plan_id'] = plan_correspondant($d['materiel_type'], (int)$d['materiel_id'], (int)$d['type_id']);
        $avant = $id ? resume_entretien($id) : [];
        if ($id) {
            mettre_a_jour('entretiens', $id, $d);
            requete('UPDATE entretiens SET version = version + 1 WHERE id = ?', [$id]);
            requete('DELETE FROM entretiens_produits WHERE entretien_id = ?', [$id]);
        } else {
            $id = inserer('entretiens', $d + ['statut' => 'a_valider', 'source' => 'bureau', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
        }
        foreach ($produits as $p) {
            if (valeur('SELECT COUNT(*) FROM produits WHERE id = ?', [$p['produit_id']])) inserer('entretiens_produits', ['entretien_id' => $id] + $p);
        }
        if ($avant) noter_changements_travail_generique('entretien', $id, $avant, resume_entretien($id));
        else noter_historique('entretien', $id, 'creation', null, null, 'encodé au bureau');
        return $id;
    });
}

function valider_entretien(int $id): void
{
    transaction(function () use ($id) {
        requete("UPDATE entretiens SET statut = 'valide', valide_par = ?, valide_le = NOW(), version = version + 1 WHERE id = ?", [moi_id(), $id]);
        noter_historique('entretien', $id, 'validation');
        $x = entretien($id);
        if ($x['materiel_type'] === 'tracteur') avancer_compteur_tracteur((int)$x['materiel_id'], $x['compteur'] !== null ? (float)$x['compteur'] : null, 'entretien validé');
    });
}

/** Entretiens et pleins envoyés ces 7 derniers jours par ce chauffeur (liste « Envoyés » du mobile). */
function entretiens_pleins_envoyes(int $personneId): array
{
    $depuis = date('Y-m-d H:i:s', strtotime('-7 days'));
    $res = [];
    foreach (lignes("SELECT e.uuid, e.debut, e.fin, e.statut, e.envoye_le, t.nom AS type_nom, COALESCE(tr.nom, o.nom) AS materiel_nom FROM entretiens e
                     JOIN entretiens_types t ON t.id = e.type_id
                     LEFT JOIN tracteurs tr ON e.materiel_type = 'tracteur' AND tr.id = e.materiel_id
                     LEFT JOIN outils o ON e.materiel_type = 'outil' AND o.id = e.materiel_id
                     WHERE e.ouvrier_id = ? AND e.source = 'mobile' AND e.envoye_le >= ? AND e.archive_le IS NULL ORDER BY e.envoye_le DESC LIMIT 50", [$personneId, $depuis]) as $x) {
        $res[] = ['type' => 'entretien', 'uuid' => $x['uuid'], 'client' => 'Entretien ' . $x['materiel_nom'], 'outil' => $x['type_nom'],
            'date_debut' => $x['debut'], 'date_fin' => $x['fin'], 'statut' => $x['statut'], 'envoye_le' => $x['envoye_le']];
    }
    foreach (lignes("SELECT p.uuid, p.date, p.litres, p.statut, p.envoye_le, t.nom AS tracteur_nom FROM pleins p JOIN tracteurs t ON t.id = p.tracteur_id
                     WHERE p.ouvrier_id = ? AND p.source = 'mobile' AND p.envoye_le >= ? AND p.archive_le IS NULL ORDER BY p.envoye_le DESC LIMIT 50", [$personneId, $depuis]) as $x) {
        $res[] = ['type' => 'plein', 'uuid' => $x['uuid'], 'client' => 'Plein ' . $x['tracteur_nom'], 'outil' => nombre_fr($x['litres'], 0) . ' L',
            'date_debut' => $x['date'] . ' ' . substr($x['envoye_le'], 11, 5), 'date_fin' => null, 'statut' => $x['statut'], 'envoye_le' => $x['envoye_le']];
    }
    return $res;
}

/** Ce que le téléphone doit connaître pour les formulaires Entretien et Plein. */
function listes_mobile_entretiens(int $personneId): array
{
    $plans = [];
    foreach (entretiens_a_faire(false) as $p) {
        $plans[] = ['materiel' => $p['materiel_type'] . ':' . $p['materiel_id'], 'type_id' => (int)$p['type_id'], 'du' => $p['etat']['couleur'] === 'rouge', 'bientot' => $p['etat']['couleur'] === 'orange',
            'produits' => array_map('intval', array_column(lignes('SELECT produit_id FROM plans_entretien_produits WHERE plan_id = ?', [$p['id']]), 'produit_id'))];
    }
    $compteurs = [];
    foreach (lignes('SELECT id, compteur_h FROM tracteurs WHERE archive_le IS NULL AND compteur_h IS NOT NULL') as $t) $compteurs[(string)$t['id']] = (float)$t['compteur_h'];
    $derniere = valeur('SELECT citerne_id FROM pleins WHERE ouvrier_id = ? AND citerne_id IS NOT NULL ORDER BY date DESC, id DESC LIMIT 1', [$personneId]);
    return [
        'entretiens_types' => array_map(fn($t) => ['id' => (int)$t['id'], 'nom' => $t['nom']], types_entretien()),
        'plans' => $plans,
        'compteurs' => (object)$compteurs,
        'citernes' => array_map(fn($c) => ['id' => (int)$c['id'], 'nom' => $c['nom'], 'carburant' => $c['carburant']], citernes()),
        'derniere_citerne' => $derniere ? (int)$derniere : null,
    ];
}

/* ================= Pleins de carburant ================= */

function plein(int $id): ?array
{
    return ligne('SELECT p.*, t.nom AS tracteur_nom, c.nom AS citerne_nom, o.prenom, o.nom AS ouvrier_nom, o.initiales
                  FROM pleins p JOIN tracteurs t ON t.id = p.tracteur_id LEFT JOIN citernes c ON c.id = p.citerne_id LEFT JOIN personnel o ON o.id = p.ouvrier_id
                  WHERE p.id = ?', [$id]);
}

/** Consommation de chaque plein d'un tracteur = litres ÷ (compteur − compteur du plein précédent). */
function recalculer_conso(int $tracteurId): void
{
    $prec = null;
    foreach (lignes('SELECT id, litres, compteur FROM pleins WHERE tracteur_id = ? AND archive_le IS NULL ORDER BY compteur IS NULL, compteur, date, id', [$tracteurId]) as $p) {
        $conso = null;
        if ($p['compteur'] !== null && $prec !== null && (float)$p['compteur'] > (float)$prec) {
            $conso = round((float)$p['litres'] / ((float)$p['compteur'] - (float)$prec), 2);
            if ($conso > 9999) $conso = null;
        }
        requete('UPDATE pleins SET conso_l_h = ? WHERE id = ?', [$conso, $p['id']]);
        if ($p['compteur'] !== null) $prec = $p['compteur'];
    }
    requete('UPDATE pleins SET conso_l_h = NULL WHERE tracteur_id = ? AND archive_le IS NOT NULL', [$tracteurId]);
}

function recevoir_plein(array $e, array $u): array
{
    if (!uuid_valide($e['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    $deja = valeur('SELECT id FROM pleins WHERE uuid = ?', [$e['uuid']]);
    if ($deja) return ['ok' => true, 'id' => (int)$deja, 'deja' => true];
    $date = is_string($e['date'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $e['date']) ? $e['date'] : null;
    $tid = (int)($e['tracteur_id'] ?? 0);
    $cid = (int)($e['citerne_id'] ?? 0);
    $litres = is_numeric($e['litres'] ?? null) ? round((float)$e['litres'], 1) : null;
    $m = [];
    if (!$date) $m[] = 'date';
    if (!$tid || !valeur('SELECT COUNT(*) FROM tracteurs WHERE id = ?', [$tid])) $m[] = 'tracteur';
    if (!$litres || $litres <= 0 || $litres > 99999) $m[] = 'litres';
    if (!$cid || !valeur('SELECT COUNT(*) FROM citernes WHERE id = ?', [$cid])) $m[] = 'citerne';
    if ($m) return ['ok' => false, 'manque' => $m];
    $compteur = is_numeric($e['compteur'] ?? null) && (float)$e['compteur'] >= 0 ? round((float)$e['compteur'], 1) : null;
    return transaction(function () use ($e, $u, $date, $tid, $cid, $litres, $compteur) {
        $id = inserer('pleins', [
            'uuid' => strtolower($e['uuid']), 'tracteur_id' => $tid, 'citerne_id' => $cid, 'ouvrier_id' => (int)$u['personne_id'],
            'date' => $date, 'litres' => $litres, 'compteur' => $compteur, 'remarque' => mb_substr(trim((string)($e['remarque'] ?? '')), 0, 2000) ?: null,
            'statut' => 'a_valider', 'source' => 'mobile', 'envoye_le' => date('Y-m-d H:i:s'), 'cree_par' => (int)$u['id'], 'cree_le' => date('Y-m-d H:i:s'),
        ]);
        recalculer_conso($tid);
        noter_historique('plein', $id, 'creation', null, null, 'envoyé du mobile');
        return ['ok' => true, 'id' => $id, 'deja' => false];
    });
}

function chercher_pleins(array $f): array
{
    $onglet = $f['onglet'] ?? 'tous';
    $where = [$onglet === 'archives' ? 'p.archive_le IS NOT NULL' : 'p.archive_le IS NULL'];
    if ($onglet === 'a_valider') $where[] = "p.statut = 'a_valider'";
    $params = [];
    if (!empty($f['tracteur_id'])) { $where[] = 'p.tracteur_id = ?'; $params[] = (int)$f['tracteur_id']; }
    if (!empty($f['citerne_id'])) { $where[] = 'p.citerne_id = ?'; $params[] = (int)$f['citerne_id']; }
    if (!empty($f['du'])) { $where[] = 'p.date >= ?'; $params[] = $f['du']; }
    if (!empty($f['au'])) { $where[] = 'p.date <= ?'; $params[] = $f['au']; }
    return lignes('SELECT p.*, t.nom AS tracteur_nom, c.nom AS citerne_nom, o.prenom, o.initiales FROM pleins p JOIN tracteurs t ON t.id = p.tracteur_id
                   LEFT JOIN citernes c ON c.id = p.citerne_id LEFT JOIN personnel o ON o.id = p.ouvrier_id
                   WHERE ' . implode(' AND ', $where) . ' ORDER BY p.date DESC, p.id DESC LIMIT ' . (int)($f['limite'] ?? 1000), $params);
}

/** Litres par citerne et par mois (« 2026-12 »). */
function totaux_pleins(array $pleins): array
{
    $t = [];
    foreach ($pleins as $p) {
        $c = $p['citerne_nom'] ?? 'Sans citerne';
        $mois = substr($p['date'], 0, 7);
        $t[$mois][$c] = ($t[$mois][$c] ?? 0) + (float)$p['litres'];
    }
    krsort($t);
    return $t;
}

function nb_pleins_a_valider(): int
{
    return table_existe('pleins') ? (int)valeur("SELECT COUNT(*) FROM pleins WHERE statut = 'a_valider' AND archive_le IS NULL") : 0;
}

function plein_depuis_post(): array
{
    return [
        'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['date'] ?? '')) ? $_POST['date'] : null,
        'tracteur_id' => post_entier('tracteur_id'), 'citerne_id' => post_entier('citerne_id'), 'ouvrier_id' => post_entier('ouvrier_id'),
        'litres' => ($v = lire_nombre($_POST['litres'] ?? '')) !== null ? round($v, 1) : null,
        'compteur' => ($v = lire_nombre($_POST['compteur'] ?? '')) !== null && $v >= 0 ? round($v, 1) : null,
        'remarque' => post_texte('remarque', 2000),
    ];
}

function erreurs_plein(array $d): array
{
    $e = [];
    if (!$d['date']) $e['date'] = 'La date est obligatoire.';
    if (!$d['tracteur_id'] || !valeur('SELECT COUNT(*) FROM tracteurs WHERE id = ?', [$d['tracteur_id']])) $e['tracteur_id'] = 'Choisissez le tracteur.';
    if (!$d['litres'] || $d['litres'] <= 0 || $d['litres'] > 99999) $e['litres'] = 'Donnez les litres.';
    if (!$d['citerne_id'] || !valeur('SELECT COUNT(*) FROM citernes WHERE id = ?', [$d['citerne_id']])) $e['citerne_id'] = 'Choisissez la citerne.';
    return $e;
}

function resume_plein(int $id): array
{
    $p = plein($id);
    if (!$p) return [];
    return ['Date' => date_fr($p['date']), 'Tracteur' => $p['tracteur_nom'], 'Citerne' => $p['citerne_nom'], 'Litres' => nombre_fr($p['litres'], 1),
        'Compteur' => $p['compteur'] !== null ? nombre_fr($p['compteur'], 1) : null, 'Ouvrier' => $p['prenom'] ? trim($p['prenom'] . ' ' . $p['ouvrier_nom']) : null, 'Remarque' => $p['remarque']];
}

function enregistrer_plein(array $d, ?int $id): int
{
    return transaction(function () use ($d, $id) {
        $avantTracteur = $id ? (int)valeur('SELECT tracteur_id FROM pleins WHERE id = ?', [$id]) : null;
        if ($id) {
            $avant = resume_plein($id);
            mettre_a_jour('pleins', $id, $d);
            requete('UPDATE pleins SET version = version + 1 WHERE id = ?', [$id]);
            noter_changements_travail_generique('plein', $id, $avant, resume_plein($id));
        } else {
            $id = inserer('pleins', $d + ['statut' => 'a_valider', 'source' => 'bureau', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            noter_historique('plein', $id, 'creation', null, null, 'encodé au bureau');
        }
        recalculer_conso((int)$d['tracteur_id']);
        if ($avantTracteur && $avantTracteur !== (int)$d['tracteur_id']) recalculer_conso($avantTracteur);
        return $id;
    });
}

function valider_plein(int $id): void
{
    transaction(function () use ($id) {
        requete("UPDATE pleins SET statut = 'valide', valide_par = ?, valide_le = NOW(), version = version + 1 WHERE id = ?", [moi_id(), $id]);
        noter_historique('plein', $id, 'validation');
        $p = plein($id);
        avancer_compteur_tracteur((int)$p['tracteur_id'], $p['compteur'] !== null ? (float)$p['compteur'] : null, 'plein validé');
    });
}

/** Compteur le plus récent connu : celui du tracteur. Avertit s'il recule (fiche 3, règle 2). */
function avertissement_compteur_materiel(?string $type, ?int $id, ?float $compteur): ?string
{
    if ($type !== 'tracteur' || !$id || $compteur === null) return null;
    $c = valeur('SELECT compteur_h FROM tracteurs WHERE id = ?', [$id]);
    return $c !== null && $compteur < (float)$c ? 'Le compteur (' . nombre_fr($compteur, 1) . ' h) est plus petit que le dernier connu (' . nombre_fr($c, 1) . ' h). Changement de compteur ?' : null;
}

function historique_fiche(string $fiche, int $id): array
{
    return lignes("SELECT h.*, COALESCE(p.initiales, p.prenom) AS qui FROM historique h
                   LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id LEFT JOIN personnel p ON p.id = u.personne_id
                   WHERE h.fiche = ? AND h.fiche_id = ? ORDER BY h.le DESC, h.id DESC LIMIT 200", [$fiche, $id]);
}
