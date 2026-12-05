<?php
// Fiche 8 : travaux à valider et réalisés (bureau).
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux.php';

const STATUTS_FACTURATION = ['a_facturer' => 'À facturer', 'non_facturable' => 'Non facturable', 'sur_pro_forma' => 'Sur pro forma', 'facture' => 'Facturé'];
const OUVERT_MINUTES = 10;   // « Déjà ouvert par » pendant 10 minutes

function travail(int $id): ?array
{
    return ligne('SELECT t.*, c.nom AS client_nom, c.nouveau AS client_nouveau, cf.nom AS client_facture_nom,
                         o.nom AS outil_nom, tr.nom AS tracteur_nom, p.prenom AS ouvrier_prenom, p.nom AS ouvrier_nom, p.initiales AS ouvrier_initiales
                  FROM travaux t
                  LEFT JOIN clients c ON c.id = t.client_id
                  LEFT JOIN clients cf ON cf.id = t.client_facture_id
                  LEFT JOIN outils o ON o.id = t.outil_id
                  LEFT JOIN tracteurs tr ON tr.id = t.tracteur_id
                  LEFT JOIN personnel p ON p.id = t.ouvrier_id
                  WHERE t.id = ?', [$id]);
}

function quantites_travail(int $id): array
{
    return lignes('SELECT * FROM travaux_quantites WHERE travail_id = ? ORDER BY position', [$id]);
}

function options_travail(int $id): array
{
    return lignes('SELECT * FROM travaux_options WHERE travail_id = ? ORDER BY liste_libelle', [$id]);
}

function parcelles_travail(int $id): array
{
    return lignes('SELECT tp.*, pa.nom, pa.client_id, pa.nouveau FROM travaux_parcelles tp JOIN parcelles pa ON pa.id = tp.parcelle_id WHERE tp.travail_id = ? ORDER BY pa.nom', [$id]);
}

function produits_travail(int $id): array
{
    return lignes('SELECT tp.*, pr.nom, pr.unite_stock FROM travaux_produits tp JOIN produits pr ON pr.id = tp.produit_id WHERE tp.travail_id = ? ORDER BY pr.nom', [$id]);
}

function photos_travail(int $id): array
{
    return lignes('SELECT * FROM travaux_photos WHERE travail_id = ? ORDER BY id', [$id]);
}

/** Module de droits selon le statut du travail. */
function module_travail(?array $t): string
{
    return $t && $t['statut'] === 'valide' ? 'travaux_realises' : 'travaux_a_valider';
}

/** « Auj. 07:30 », « Hier 14:10 », sinon « 02/12 07:30 ». */
function debut_court(?string $dt): string
{
    if (!$dt) return '';
    $ts = strtotime($dt);
    $jour = date('Y-m-d', $ts);
    $heure = date('H:i', $ts);
    if ($jour === date('Y-m-d')) return "Auj. $heure";
    if ($jour === date('Y-m-d', strtotime('-1 day'))) return "Hier $heure";
    return date('d/m', $ts) . ($jour < date('Y') . '-01-01' ? '/' . date('y', $ts) : '') . " $heure";
}

function duree_fr(?int $min): string
{
    if ($min === null) return '';
    return intdiv($min, 60) . ' h ' . str_pad((string)($min % 60), 2, '0', STR_PAD_LEFT);
}

/**
 * Listes « À valider », « Réalisés » et « Archivés ».
 * $f : onglet, q, client_id, ouvrier_id, outil_id, tracteur_id, parcelle_id, produit_id, du, au, facturation, limite.
 */
function chercher_travaux(array $f): array
{
    $onglet = $f['onglet'] ?? 'a_valider';
    $where = [];
    $params = [];
    if ($onglet === 'archives') {
        $where[] = 't.archive_le IS NOT NULL';
    } else {
        $where[] = 't.archive_le IS NULL';
        if ($onglet === 'realises') $where[] = "t.statut = 'valide'";
        elseif ($onglet === 'a_valider') $where[] = "t.statut = 'a_valider'";
        else $where[] = "t.statut IN ('a_valider', 'valide')";   // « tous » : onglets Travaux des fiches
    }
    foreach (['client_id' => 't.client_id', 'ouvrier_id' => 't.ouvrier_id', 'outil_id' => 't.outil_id', 'tracteur_id' => 't.tracteur_id'] as $k => $col) {
        if (!empty($f[$k])) { $where[] = "$col = ?"; $params[] = (int)$f[$k]; }
    }
    if (!empty($f['parcelle_id'])) { $where[] = 'EXISTS (SELECT 1 FROM travaux_parcelles x WHERE x.travail_id = t.id AND x.parcelle_id = ?)'; $params[] = (int)$f['parcelle_id']; }
    if (!empty($f['produit_id'])) { $where[] = 'EXISTS (SELECT 1 FROM travaux_produits x WHERE x.travail_id = t.id AND x.produit_id = ?)'; $params[] = (int)$f['produit_id']; }
    if (!empty($f['du'])) { $where[] = 't.date_debut >= ?'; $params[] = $f['du'] . ' 00:00:00'; }
    if (!empty($f['au'])) { $where[] = 't.date_debut <= ?'; $params[] = $f['au'] . ' 23:59:59'; }
    if (!empty($f['facturation']) && isset(STATUTS_FACTURATION[$f['facturation']])) { $where[] = 't.statut_facturation = ?'; $params[] = $f['facturation']; }
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $where[] = '(c.nom LIKE ? OR t.remarque LIKE ? OR o.nom LIKE ? OR tr.nom LIKE ? OR p.prenom LIKE ? OR p.nom LIKE ? OR p.initiales LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }
    $ordre = $onglet === 'a_valider' ? 't.date_debut ASC, t.id ASC' : 't.date_debut DESC, t.id DESC';
    $limite = (int)($f['limite'] ?? 500);
    return lignes("SELECT t.id, t.statut, t.date_debut, t.date_fin, t.duree_min, t.remarque, t.valide_le, t.statut_facturation, t.archive_le, t.motif_archive, t.envoye_le, t.source,
                          t.client_id, c.nom AS client_nom, c.nouveau AS client_nouveau, t.outil_id, o.nom AS outil_nom, t.tracteur_id, tr.nom AS tracteur_nom,
                          t.ouvrier_id, p.initiales AS ouvrier_initiales, p.prenom AS ouvrier_prenom,
                          (SELECT CONCAT(REPLACE(FORMAT(q.valeur, 2), ',', ''), ' ', q.unite) FROM travaux_quantites q WHERE q.travail_id = t.id AND q.valeur IS NOT NULL ORDER BY q.position LIMIT 1) AS quantite1
                   FROM travaux t
                   LEFT JOIN clients c ON c.id = t.client_id
                   LEFT JOIN outils o ON o.id = t.outil_id
                   LEFT JOIN tracteurs tr ON tr.id = t.tracteur_id
                   LEFT JOIN personnel p ON p.id = t.ouvrier_id
                   WHERE " . implode(' AND ', $where) . " ORDER BY $ordre LIMIT $limite", $params);
}

/** « 8.20 ha » → « 8,20 ha ». */
function quantite_fr(?string $q): string
{
    if (!$q) return '';
    [$v, $u] = array_pad(explode(' ', $q, 2), 2, '');
    return nombre_fr((float)$v) . ' ' . $u;
}

function nb_a_valider(): int
{
    return (int)valeur("SELECT COUNT(*) FROM travaux WHERE statut = 'a_valider' AND archive_le IS NULL");
}

/** Travail précédent et suivant dans la liste « À valider ». */
function voisins_a_valider(array $t): array
{
    if ($t['statut'] !== 'a_valider' || $t['archive_le']) return [null, null];
    $d = $t['date_debut'] ?? '1000-01-01 00:00:00';
    $base = "FROM travaux WHERE statut = 'a_valider' AND archive_le IS NULL AND id <> ?";
    $prec = valeur("SELECT id $base AND (COALESCE(date_debut, '1000-01-01') < ? OR (COALESCE(date_debut, '1000-01-01') = ? AND id < ?)) ORDER BY COALESCE(date_debut, '1000-01-01') DESC, id DESC LIMIT 1", [$t['id'], $d, $d, $t['id']]);
    $suiv = valeur("SELECT id $base AND (COALESCE(date_debut, '1000-01-01') > ? OR (COALESCE(date_debut, '1000-01-01') = ? AND id > ?)) ORDER BY COALESCE(date_debut, '1000-01-01'), id LIMIT 1", [$t['id'], $d, $d, $t['id']]);
    return [$prec ? (int)$prec : null, $suiv ? (int)$suiv : null];
}

/** Qui a ouvert ce travail il y a moins de 10 minutes (autre que moi). Puis note que je l'ouvre. */
function ouvrir_travail(array $t): ?string
{
    $autre = null;
    if ($t['ouvert_par'] && (int)$t['ouvert_par'] !== moi_id() && $t['ouvert_le'] && strtotime($t['ouvert_le']) > time() - OUVERT_MINUTES * 60) {
        $autre = valeur('SELECT COALESCE(p.initiales, p.prenom) FROM utilisateurs u JOIN personnel p ON p.id = u.personne_id WHERE u.id = ?', [$t['ouvert_par']]) ?: '?';
    }
    requete('UPDATE travaux SET ouvert_par = ?, ouvert_le = NOW() WHERE id = ?', [moi_id(), $t['id']]);
    return $autre;
}

/** Résumé lisible d'un travail, champ par champ, pour l'historique (« Quantité ha : 8,20 → 8,40 »). */
function resume_travail(int $id): array
{
    $t = travail($id);
    if (!$t) return [];
    $r = [
        'Ouvrier' => trim(($t['ouvrier_prenom'] ?? '') . ' ' . ($t['ouvrier_nom'] ?? '')),
        'Client' => $t['client_nom'],
        'Client à facturer' => $t['client_facture_nom'],
        'Tracteur' => $t['tracteur_nom'],
        'Outil' => $t['outil_nom'],
        'Début' => $t['date_debut'] ? date_fr($t['date_debut'], true) : null,
        'Fin' => $t['date_fin'] ? date_fr($t['date_fin'], true) : null,
    ];
    foreach (ARRETS as $k => $l) $r[$l] = (int)$t[$k . '_min'] ? $t[$k . '_min'] . ' min' : null;
    $r['Compteur début'] = $t['compteur_debut'] !== null ? nombre_fr($t['compteur_debut'], 1) : null;
    $r['Compteur fin'] = $t['compteur_fin'] !== null ? nombre_fr($t['compteur_fin'], 1) : null;
    foreach (quantites_travail($id) as $q) $r['Quantité ' . $q['unite']] = $q['valeur'] !== null ? nombre_fr($q['valeur']) . ' ' . $q['unite'] : null;
    foreach (options_travail($id) as $o) $r[$o['liste_libelle'] ?: 'Option'] = $o['libelle'];
    $r['Parcelles'] = implode(', ', array_column(parcelles_travail($id), 'nom')) ?: null;
    $r['Produits'] = implode(', ', array_map(fn($p) => $p['nom'] . ($p['dose'] !== null ? ' ' . nombre_fr($p['dose'], 2) . ' ' . $p['unite_dosage'] : ''), produits_travail($id))) ?: null;
    $r['Remarque'] = $t['remarque'];
    return $r;
}

function noter_changements_travail(int $id, array $avant, array $apres): int
{
    $n = 0;
    foreach (array_unique(array_merge(array_keys($avant), array_keys($apres))) as $champ) {
        $a = $avant[$champ] ?? null;
        $b = $apres[$champ] ?? null;
        if ((string)$a !== (string)$b) { noter_historique('travail', $id, 'modification', $champ, $a, $b); $n++; }
    }
    return $n;
}

/** Lit le formulaire du travail ouvert. */
function travail_depuis_post(): array
{
    $d = [
        'ouvrier_id' => id_ou_null($_POST['ouvrier_id'] ?? null),
        'client_id' => id_ou_null($_POST['client_id'] ?? null),
        'client_facture_id' => id_ou_null($_POST['client_facture_id'] ?? null),
        'tracteur_id' => id_ou_null($_POST['tracteur_id'] ?? null),
        'outil_id' => id_ou_null($_POST['outil_id'] ?? null),
        'date_debut' => lire_date_heure($_POST['date_debut'] ?? null),
        'date_fin' => lire_date_heure($_POST['date_fin'] ?? null),
        'compteur_debut' => ($v = lire_nombre($_POST['compteur_debut'] ?? '')) !== null && $v >= 0 ? round($v, 1) : null,
        'compteur_fin' => ($v = lire_nombre($_POST['compteur_fin'] ?? '')) !== null && $v >= 0 ? round($v, 1) : null,
        'remarque' => post_texte('remarque', 5000),
        'quantites' => [], 'options' => [], 'parcelles' => [], 'produits' => [],
    ];
    foreach (array_keys(ARRETS) as $k) $d[$k . '_min'] = minutes_positives($_POST[$k . '_min'] ?? 0);
    foreach ((array)($_POST['quantites'] ?? []) as $qid => $v) {
        $n = lire_nombre($v);
        $d['quantites'][] = ['quantite_id' => (int)$qid, 'valeur' => $n !== null && $n >= 0 ? round($n, 2) : null];
    }
    foreach ((array)($_POST['options'] ?? []) as $lid => $vid) {
        if (id_ou_null($vid)) $d['options'][] = ['liste_id' => (int)$lid, 'valeur_id' => (int)$vid];
    }
    foreach ((array)($_POST['parcelles'] ?? []) as $pid) {
        if (id_ou_null($pid)) $d['parcelles'][(int)$pid] = true;
    }
    $d['parcelles'] = array_keys($d['parcelles']);
    foreach ((array)($_POST['produits'] ?? []) as $p) {
        $prid = id_ou_null($p['produit_id'] ?? null);
        if (!$prid) continue;
        $dose = lire_nombre($p['dose'] ?? '');
        $total = lire_nombre($p['total'] ?? '');
        $d['produits'][$prid] = ['produit_id' => $prid, 'dose' => $dose !== null && $dose >= 0 ? $dose : null, 'total' => $total !== null && $total >= 0 ? round($total, 2) : null];
    }
    $d['produits'] = array_values($d['produits']);
    return $d;
}

/** Erreurs qui empêchent même d'enregistrer (valeurs impossibles). */
function erreurs_travail(array $d): array
{
    $e = [];
    if ($d['date_debut'] && $d['date_fin'] && $d['date_fin'] <= $d['date_debut']) $e['date_fin'] = 'La fin doit être après le début.';
    if ($d['date_debut'] && $d['date_fin'] && strtotime($d['date_fin']) - strtotime($d['date_debut']) > 24 * 3600) $e['date_fin'] = 'Plus de 24 heures : vérifiez la date de fin.';
    if ($d['compteur_debut'] !== null && $d['compteur_fin'] !== null && $d['compteur_fin'] < $d['compteur_debut']) $e['compteur_fin'] = 'Le compteur de fin est plus petit que celui du début.';
    if ($d['ouvrier_id'] && !valeur('SELECT COUNT(*) FROM personnel WHERE id = ?', [$d['ouvrier_id']])) $e['ouvrier_id'] = 'Ouvrier inconnu.';
    if ($d['client_id'] && !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$d['client_id']])) $e['client_id'] = 'Client inconnu.';
    if ($d['tracteur_id'] && !valeur('SELECT COUNT(*) FROM tracteurs WHERE id = ?', [$d['tracteur_id']])) $e['tracteur_id'] = 'Tracteur inconnu.';
    if ($d['outil_id'] && !valeur('SELECT COUNT(*) FROM outils WHERE id = ?', [$d['outil_id']])) $e['outil_id'] = 'Outil inconnu.';
    return $e;
}

/**
 * Enregistre le travail (création si $id est null). Renvoie l'id et des messages (parcelles retirées…).
 * Règles du cas particulier : outil changé → quantités et options vidées ; client changé → parcelles d'un autre client retirées.
 */
function enregistrer_travail(array $d, ?int $id): array
{
    return transaction(function () use ($d, $id) {
        $messages = [];
        $avant = $id ? travail($id) : null;
        $resumeAvant = $id ? resume_travail($id) : [];
        $outilChange = $avant && (int)$avant['outil_id'] !== (int)$d['outil_id'];
        $clientChange = $avant && (int)$avant['client_id'] !== (int)$d['client_id'];

        // Client à facturer : repris de la fiche client si le client change (ou s'il est vide).
        if ($d['client_id'] && ($clientChange || !$avant || !$d['client_facture_id'])) {
            $cf = valeur('SELECT client_facture_id FROM clients WHERE id = ?', [$d['client_id']]);
            $d['client_facture_id'] = $cf ? (int)$cf : null;
        }
        if (!$d['client_id']) $d['client_facture_id'] = null;

        $duree = $d['date_debut'] && $d['date_fin'] ? max(0, (int)round((strtotime($d['date_fin']) - strtotime($d['date_debut'])) / 60) - $d['pause_min']) : null;
        $champs = [
            'ouvrier_id' => $d['ouvrier_id'], 'client_id' => $d['client_id'], 'client_facture_id' => $d['client_facture_id'],
            'tracteur_id' => $d['tracteur_id'], 'outil_id' => $d['outil_id'],
            'date_debut' => $d['date_debut'], 'date_fin' => $d['date_fin'], 'duree_min' => $duree,
            'compteur_debut' => $d['compteur_debut'], 'compteur_fin' => $d['compteur_fin'], 'remarque' => $d['remarque'],
        ];
        foreach (array_keys(ARRETS) as $k) $champs[$k . '_min'] = $d[$k . '_min'];

        if ($id) {
            mettre_a_jour('travaux', $id, $champs);
            requete('UPDATE travaux SET version = version + 1 WHERE id = ?', [$id]);
        } else {
            $id = inserer('travaux', $champs + ['statut' => 'a_valider', 'source' => 'bureau', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            noter_historique('travail', $id, 'creation', null, null, 'encodé au bureau');
        }

        // Quantités et options : celles de l'outil choisi uniquement (copie de l'unité et du libellé).
        $outil = $d['outil_id'] ? outil_pour_formulaire($d['outil_id']) : null;
        if ($outilChange && $avant['outil_id']) $messages[] = "L'outil a changé : les quantités et options ont été vidées.";
        $anciennesQ = $outilChange ? [] : array_column(quantites_travail($id), null, 'quantite_id');
        requete('DELETE FROM travaux_quantites WHERE travail_id = ?', [$id]);
        requete('DELETE FROM travaux_options WHERE travail_id = ?', [$id]);
        if ($outil && !$outilChange) {
            $qParId = array_column($outil['quantites'], null, 'id');
            foreach ($d['quantites'] as $q) {
                if (!isset($qParId[$q['quantite_id']])) continue;
                $def = $qParId[$q['quantite_id']];
                $pos = (int)valeur('SELECT position FROM outils_quantites WHERE id = ?', [$q['quantite_id']]);
                $unite = $anciennesQ[$q['quantite_id']]['unite'] ?? $def['unite'];
                inserer('travaux_quantites', ['travail_id' => $id, 'quantite_id' => $q['quantite_id'], 'position' => $pos, 'unite' => $unite, 'type' => $def['type'], 'valeur' => $q['valeur']]);
            }
            $lParId = array_column($outil['listes'], null, 'id');
            foreach ($d['options'] as $o) {
                if (!isset($lParId[$o['liste_id']])) continue;
                $lib = valeur('SELECT libelle FROM outils_valeurs WHERE id = ? AND liste_id = ?', [$o['valeur_id'], $o['liste_id']]);
                if (!$lib) continue;
                inserer('travaux_options', ['travail_id' => $id, 'liste_id' => $o['liste_id'], 'valeur_id' => $o['valeur_id'], 'libelle' => $lib, 'liste_libelle' => $lParId[$o['liste_id']]['libelle']]);
            }
        }

        // Parcelles : seulement celles du client ; on garde la surface et la culture déjà copiées.
        $anciennesP = array_column(lignes('SELECT * FROM travaux_parcelles WHERE travail_id = ?', [$id]), null, 'parcelle_id');
        requete('DELETE FROM travaux_parcelles WHERE travail_id = ?', [$id]);
        $retirees = 0;
        $haTotal = 0.0;
        foreach ($d['parcelles'] as $pid) {
            $pa = ligne('SELECT id, client_id, surface_ha FROM parcelles WHERE id = ?', [$pid]);
            if (!$pa) continue;
            if ((int)$pa['client_id'] !== (int)$d['client_id']) { $retirees++; continue; }
            if (isset($anciennesP[$pid])) {
                $surface = (float)$anciennesP[$pid]['surface_ha'];
                $culture = $anciennesP[$pid]['culture'];
            } else {
                $surface = (float)$pa['surface_ha'];
                $culture = valeur('SELECT tc.nom FROM assolements a JOIN types_cultures tc ON tc.id = a.type_culture_id WHERE a.id = ' . sql_culture_a_date('?', '?'),
                    [$pid, substr($d['date_debut'] ?? date('Y-m-d'), 0, 10)]) ?: null;
            }
            inserer('travaux_parcelles', ['travail_id' => $id, 'parcelle_id' => $pid, 'surface_ha' => $surface, 'culture' => $culture]);
            $haTotal += $surface;
        }
        if ($retirees) $messages[] = "Le client a changé : $retirees parcelle(s) d'un autre client retirée(s).";

        // Produits : total = dose × hectares si le total est vide.
        requete('DELETE FROM travaux_produits WHERE travail_id = ?', [$id]);
        foreach ($d['produits'] as $p) {
            $pr = ligne('SELECT id, unite_dosage FROM produits WHERE id = ?', [$p['produit_id']]);
            if (!$pr) continue;
            $total = $p['total'];
            if ($total === null && $p['dose'] !== null && $haTotal > 0 && !sans_dosage($pr['unite_dosage'])) $total = total_produit($p['dose'], $haTotal);
            inserer('travaux_produits', ['travail_id' => $id, 'produit_id' => $pr['id'], 'dose' => $p['dose'], 'unite_dosage' => $pr['unite_dosage'], 'total' => $total]);
        }

        calculer_lignes($id);   // fiche 9 : recalcul (les prix changés à la main sont gardés)
        if ($avant) noter_changements_travail($id, $resumeAvant, resume_travail($id));
        stock_travail($id);     // fiche 16 : un travail validé corrigé, le stock suit
        return ['id' => $id, 'messages' => $messages];
    });
}

/** Ce qui manque pour valider (cahier 4.5 + client et parcelles à vérifier). */
function manques_validation(int $id): array
{
    $t = travail($id);
    $outil = $t['outil_id'] ? outil_pour_formulaire((int)$t['outil_id']) : null;
    $m = manques_travail([
        'client_id' => $t['client_id'], 'outil_id' => $t['outil_id'], 'date_debut' => $t['date_debut'], 'date_fin' => $t['date_fin'],
        'quantites' => quantites_travail($id), 'options' => options_travail($id),
    ], $outil);
    if (!$t['ouvrier_id']) array_unshift($m, 'ouvrier');
    if ($t['client_id'] && $t['client_nouveau']) $m[] = 'vérifier le client « ' . $t['client_nom'] . ' »';
    foreach (parcelles_travail($id) as $p) {
        if ($p['nouveau']) $m[] = 'vérifier la parcelle « ' . $p['nom'] . ' »';
    }
    return $m;
}

function valider_travail(int $id): array
{
    $m = manques_validation($id);
    if ($m) return $m;
    // Fiche 9 : « À facturer » s'il y a au moins une ligne, sinon « Non facturable ».
    $statut = valeur('SELECT COUNT(*) FROM travaux_lignes WHERE travail_id = ?', [$id]) ? 'a_facturer' : 'non_facturable';
    requete("UPDATE travaux SET statut = 'valide', valide_par = ?, valide_le = NOW(), statut_facturation = ?, version = version + 1 WHERE id = ?", [moi_id(), $statut, $id]);
    noter_historique('travail', $id, 'validation', null, null, STATUTS_FACTURATION[$statut]);
    stock_travail($id);
    return [];
}

function devalider_travail(int $id): bool
{
    $t = travail($id);
    if (!$t || $t['statut'] !== 'valide' || in_array($t['statut_facturation'], ['facture', 'sur_pro_forma'], true)) return false;
    requete("UPDATE travaux SET statut = 'a_valider', valide_par = NULL, valide_le = NULL, statut_facturation = NULL, version = version + 1 WHERE id = ?", [$id]);
    noter_historique('travail', $id, 'devalidation');
    stock_travail($id);
    return true;
}

function archiver_travail(int $id, string $motif): void
{
    requete('UPDATE travaux SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
    noter_historique('travail', $id, 'archivage', 'motif', null, $motif);
    stock_travail($id);
}

function desarchiver_travail(int $id): void
{
    requete('UPDATE travaux SET archive_le = NULL, motif_archive = NULL, version = version + 1 WHERE id = ?', [$id]);
    noter_historique('travail', $id, 'desarchivage');
    stock_travail($id);
}

/** Fiche 16 : le stock suit le travail (validé, dévalidé, archivé, corrigé). */
function stock_travail(int $id): void
{
    if (!table_existe('stock_mouvements')) return;
    require_once MIA_RACINE . '/app/lib/stocks.php';
    stock_suivre_travail($id);
}

/** Copie un travail dans « À valider » (sans photos, sans numéro du téléphone). */
function dupliquer_travail(int $id): int
{
    return transaction(function () use ($id) {
        $t = ligne('SELECT * FROM travaux WHERE id = ?', [$id]);
        $copie = array_intersect_key($t, array_flip(['ouvrier_id', 'client_id', 'client_facture_id', 'tracteur_id', 'outil_id', 'date_debut', 'date_fin',
            'pause_min', 'panne_min', 'attente_min', 'deplacement_min', 'entretien_min', 'duree_min', 'remarque']));
        $nouveau = inserer('travaux', $copie + ['statut' => 'a_valider', 'source' => 'bureau', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
        foreach (['travaux_quantites', 'travaux_options', 'travaux_parcelles', 'travaux_produits', 'travaux_lignes'] as $table) {
            foreach (lignes("SELECT * FROM $table WHERE travail_id = ?", [$id]) as $l) { unset($l['id']); inserer($table, ['travail_id' => $nouveau] + $l); }
        }
        noter_historique('travail', $nouveau, 'creation', null, null, 'copie du travail n° ' . $id);
        return $nouveau;
    });
}

/** Historique du travail avec les initiales (« Mardi 14:32, AB a changé Quantité ha : 8,20 ha → 8,40 ha »). */
function historique_travail(int $id): array
{
    return lignes("SELECT h.*, COALESCE(p.initiales, p.prenom) AS qui FROM historique h
                   LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id LEFT JOIN personnel p ON p.id = u.personne_id
                   WHERE h.fiche = 'travail' AND h.fiche_id = ? ORDER BY h.le DESC, h.id DESC LIMIT 300", [$id]);
}

function phrase_historique(array $h): string
{
    $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
    $ts = strtotime($h['le']);
    $quand = (date('Y-m-d', $ts) >= date('Y-m-d', strtotime('-6 days')) ? $jours[(int)date('w', $ts)] : date('d/m/Y', $ts)) . ' ' . date('H:i', $ts);
    $qui = $h['qui'] ?: 'MIA';
    return match ($h['action']) {
        'creation' => "$quand, $qui a créé le travail" . ($h['nouvelle_valeur'] ? ' (' . $h['nouvelle_valeur'] . ')' : ''),
        'validation' => "$quand, $qui a validé" . ($h['nouvelle_valeur'] ? ' (' . $h['nouvelle_valeur'] . ')' : ''),
        'devalidation' => "$quand, $qui a dévalidé",
        'archivage' => "$quand, $qui a archivé : " . $h['nouvelle_valeur'],
        'desarchivage' => "$quand, $qui a désarchivé",
        'photo' => "$quand, $qui a ajouté une photo",
        default => "$quand, $qui a changé " . $h['champ'] . ' : ' . ($h['ancienne_valeur'] ?? '(vide)') . ' → ' . ($h['nouvelle_valeur'] ?? '(vide)'),
    };
}

/** Choix pour le formulaire du bureau. */
function choix_ouvriers(?int $garder): array
{
    return lignes('SELECT id, prenom, nom, initiales FROM personnel WHERE archive_le IS NULL OR id = ? ORDER BY prenom, nom', [$garder ?? 0]);
}

function choix_tracteurs(?int $garder): array
{
    return lignes('SELECT id, nom, etat FROM tracteurs WHERE archive_le IS NULL OR id = ? ORDER BY nom', [$garder ?? 0]);
}

function choix_outils(?int $garder): array
{
    return lignes('SELECT id, nom FROM outils WHERE archive_le IS NULL OR id = ? ORDER BY nom', [$garder ?? 0]);
}

function choix_produits(): array
{
    return lignes('SELECT p.id, p.nom, p.unite_dosage, c.nom AS categorie FROM produits p JOIN produits_categories c ON c.id = p.categorie_id WHERE p.archive_le IS NULL ORDER BY c.ordre, p.nom');
}

function sous_menu_travaux(string $actif, int $nb): string
{
    $html = '<nav class="filtres" aria-label="Travaux">';
    if (peut('travaux_planifies')) $html .= '<a class="filtre' . ($actif === 'planifies' ? ' actif' : '') . '" href="' . e(url('planifies')) . '">Planifiés</a>';
    foreach (['a_valider' => 'À valider', 'realises' => 'Réalisés', 'archives' => 'Archivés'] as $k => $t) {
        $html .= '<a class="filtre' . ($actif === $k ? ' actif' : '') . '" href="' . e(url('travaux', ['onglet' => $k])) . '">' . e($t)
               . ($k === 'a_valider' && $nb ? ' <span class="badge">' . $nb . '</span>' : '') . '</a>';
    }
    return $html . '</nav>';
}
