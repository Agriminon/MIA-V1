<?php
// Fiche 17 (partie A) : travaux à facturer et pro forma.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
require_once MIA_RACINE . '/app/lib/facturation.php';
require_once MIA_RACINE . '/app/lib/releves.php';   // noter_changements_travail_generique

const STATUTS_PRO_FORMA = ['a_envoyer' => 'À envoyer', 'envoyee' => 'Envoyée'];

function echeance_jours(): int
{
    $j = (int)parametre('echeance_jours', '30');
    return $j >= 0 && $j <= 365 ? $j : 30;
}

/** Suppléments mazout réglés dans Paramètres : [['nom' => …, 'prix' => €/ha ou null], …]. */
function supplements_mazout(): array
{
    $l = json_decode((string)parametre('supplements_mazout', '[]'), true);
    return is_array($l) ? array_values(array_filter($l, fn($s) => is_array($s) && trim((string)($s['nom'] ?? '')) !== '')) : [];
}

/** Règle 5 : on facture le client facturé (client_facture_id), pas forcément celui chez qui on a travaillé. */
const SQL_CLIENT_FACTURE = 'COALESCE(t.client_facture_id, t.client_id)';

/** Clients facturés qui ont des travaux validés à facturer (le plus ancien d'abord). */
function clients_a_facturer(string $tri = 'ancien'): array
{
    $ordre = $tri === 'montant' ? 'total DESC' : ($tri === 'nom' ? 'c.nom' : 'plus_ancien');
    return lignes('SELECT c.id, c.nom, c.localite, COUNT(DISTINCT t.id) AS nb, MIN(t.date_debut) AS plus_ancien,
                          (SELECT COALESCE(SUM(l.total_ht), 0) FROM travaux_lignes l JOIN travaux t2 ON t2.id = l.travail_id
                           WHERE ' . str_replace('t.', 't2.', SQL_CLIENT_FACTURE) . " = c.id AND t2.statut = 'valide' AND t2.statut_facturation = 'a_facturer' AND t2.archive_le IS NULL) AS total
                   FROM travaux t JOIN clients c ON c.id = " . SQL_CLIENT_FACTURE . "
                   WHERE t.statut = 'valide' AND t.statut_facturation = 'a_facturer' AND t.archive_le IS NULL
                   GROUP BY c.id, c.nom, c.localite ORDER BY $ordre");
}

/** Travaux à facturer d'un client facturé, avec leurs lignes. */
function travaux_a_facturer(int $clientId): array
{
    $l = lignes('SELECT t.id, t.date_debut, t.duree_min, o.nom AS outil_nom, c.nom AS client_nom, tr.nom AS tracteur_nom,
                        (SELECT GROUP_CONCAT(pa.nom ORDER BY pa.nom SEPARATOR \', \') FROM travaux_parcelles tp JOIN parcelles pa ON pa.id = tp.parcelle_id WHERE tp.travail_id = t.id) AS parcelles
                 FROM travaux t LEFT JOIN outils o ON o.id = t.outil_id LEFT JOIN clients c ON c.id = t.client_id LEFT JOIN tracteurs tr ON tr.id = t.tracteur_id
                 WHERE ' . SQL_CLIENT_FACTURE . " = ? AND t.statut = 'valide' AND t.statut_facturation = 'a_facturer' AND t.archive_le IS NULL
                 ORDER BY t.date_debut, t.id", [$clientId]);
    foreach ($l as &$t) {
        $t['lignes'] = lignes_travail((int)$t['id']);
        $t['total'] = array_sum(array_map(fn($x) => (float)$x['total_ht'], $t['lignes']));
    }
    return $l;
}

function pro_forma(int $id): ?array
{
    return ligne("SELECT f.*, c.nom AS client_nom, c.nom_facturation, c.rue, c.code_postal, c.localite, c.pays, c.numero_tva, c.email
                  FROM factures f JOIN clients c ON c.id = f.client_id WHERE f.id = ? AND f.type = 'pro_forma'", [$id]);
}

function lignes_pro_forma(int $id): array
{
    return lignes('SELECT * FROM factures_lignes WHERE facture_id = ? ORDER BY ordre, id', [$id]);
}

function travaux_pro_forma(int $id): array
{
    return lignes('SELECT t.id, t.date_debut, t.duree_min, o.nom AS outil_nom, c.nom AS client_nom FROM factures_travaux ft JOIN travaux t ON t.id = ft.travail_id
                   LEFT JOIN outils o ON o.id = t.outil_id LEFT JOIN clients c ON c.id = t.client_id WHERE ft.facture_id = ? ORDER BY t.date_debut, t.id', [$id]);
}

function recalculer_totaux_facture(int $id): array
{
    $t = totaux_lignes(lignes_pro_forma($id));
    requete('UPDATE factures SET total_ht = ?, total_tva = ?, total_ttc = ? WHERE id = ?', [$t['ht'], $t['tva'], $t['tvac'], $id]);
    return $t;
}

/** Hectares des travaux (quantités en ha, sinon surface des parcelles cochées) et durée totale. */
function hectares_et_heures(array $travailIds): array
{
    $ha = 0.0; $min = 0;
    foreach ($travailIds as $tid) {
        $q = (float)valeur("SELECT COALESCE(SUM(valeur), 0) FROM travaux_quantites WHERE travail_id = ? AND unite = 'ha' AND valeur IS NOT NULL", [$tid]);
        if ($q <= 0) $q = (float)valeur('SELECT COALESCE(SUM(surface_ha), 0) FROM travaux_parcelles WHERE travail_id = ?', [$tid]);
        $ha += $q;
        $min += (int)valeur('SELECT COALESCE(duree_min, 0) FROM travaux WHERE id = ?', [$tid]);
    }
    return [round($ha, 2), $min];
}

/** Note interne préparée par Mia (« 14,70 ha en 8,25 h = 34 min/ha. ») : jamais imprimée. */
function note_interne_auto(array $travailIds): string
{
    [$ha, $min] = hectares_et_heures($travailIds);
    $n = count($travailIds) . (count($travailIds) > 1 ? ' travaux' : ' travail');
    if ($ha > 0 && $min > 0) return $n . ' : ' . nombre_fr($ha) . ' ha en ' . nombre_fr($min / 60) . ' h = ' . round($min / $ha) . ' min/ha.';
    if ($min > 0) return $n . ' : ' . nombre_fr($min / 60) . ' h.';
    return $n . '.';
}

/**
 * Crée la pro forma : copie les lignes des travaux cochés (dans l'ordre des dates, chaque ligne garde sa date).
 * Règle 1 : un travail ne peut être que sur une seule pro forma. Renvoie l'id ou un message d'erreur.
 */
function creer_pro_forma(int $clientId, array $travailIds): int|string
{
    $travailIds = array_values(array_unique(array_map('intval', $travailIds)));
    if (!$travailIds) return 'Cochez au moins un travail.';
    return transaction(function () use ($clientId, $travailIds) {
        $in = implode(',', $travailIds);
        $ok = lignes('SELECT t.id, t.date_debut FROM travaux t WHERE t.id IN (' . $in . ') AND ' . SQL_CLIENT_FACTURE . " = ?
                      AND t.statut = 'valide' AND t.statut_facturation = 'a_facturer' AND t.archive_le IS NULL ORDER BY t.date_debut, t.id FOR UPDATE", [$clientId]);
        if (count($ok) !== count($travailIds)) return 'Un des travaux n\'est plus à facturer (pris sur une autre pro forma, dévalidé ou archivé). La liste a été rechargée.';
        $id = inserer('factures', ['type' => 'pro_forma', 'client_id' => $clientId, 'date' => date('Y-m-d'),
            'echeance' => date('Y-m-d', strtotime('+' . echeance_jours() . ' days')), 'note_interne' => note_interne_auto($travailIds),
            'statut' => 'a_envoyer', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
        $ordre = 0;
        foreach ($ok as $t) {
            inserer('factures_travaux', ['facture_id' => $id, 'travail_id' => (int)$t['id']]);
            foreach (lignes_travail((int)$t['id']) as $l) {
                inserer('factures_lignes', ['facture_id' => $id, 'ordre' => ++$ordre, 'origine' => 'travail', 'travail_id' => (int)$t['id'],
                    'date_travail' => substr((string)$t['date_debut'], 0, 10), 'description' => $l['description'], 'quantite' => $l['quantite'], 'unite' => $l['unite'],
                    'prix_unitaire' => $l['prix_unitaire'], 'remise' => $l['remise'], 'total_ht' => $l['total_ht'], 'tva_code' => $l['tva_code']]);
            }
            requete("UPDATE travaux SET statut_facturation = 'sur_pro_forma', version = version + 1 WHERE id = ?", [$t['id']]);
            noter_historique('travail', (int)$t['id'], 'modification', 'Facturation', 'À facturer', 'Sur pro forma n° ' . $id);
        }
        recalculer_totaux_facture($id);
        noter_historique('pro_forma', $id, 'creation', null, null, count($ok) . ' travail(s)');
        return $id;
    });
}

/** Lignes tapées sur la pro forma (règle 2 : le travail garde ses lignes d'origine). */
function lignes_pro_forma_depuis_post(): array
{
    $codes = tva_codes();
    $res = [];
    foreach ((array)($_POST['l_description'] ?? []) as $i => $desc) {
        $desc = mb_substr(trim((string)$desc), 0, 500);
        if ($desc === '' || !empty($_POST['l_supprimer'][$i])) continue;
        $q = lire_nombre($_POST['l_quantite'][$i] ?? '') ?? 1.0;
        $pu = lire_nombre($_POST['l_prix'][$i] ?? '') ?? 0.0;
        $r = lire_nombre($_POST['l_remise'][$i] ?? '') ?? 0.0;
        $r = max(0, min(100, $r));
        $tva = (string)($_POST['l_tva'][$i] ?? '21');
        $date = (string)($_POST['l_date'][$i] ?? '');
        $res[] = ['id' => (int)($_POST['l_id'][$i] ?? 0), 'description' => $desc, 'quantite' => round($q, 2), 'unite' => mb_substr(trim((string)($_POST['l_unite'][$i] ?? '')), 0, 30) ?: null,
            'prix_unitaire' => round($pu, 4), 'remise' => round($r, 2), 'tva_code' => isset($codes[$tva]) ? $tva : '21',
            'date_travail' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null, 'total_ht' => total_ligne($q, $pu, $r)];
    }
    return $res;
}

function resume_pro_forma(int $id): array
{
    $f = pro_forma($id);
    $l = lignes_pro_forma($id);
    return ['Date' => date_fr($f['date']), 'Échéance' => date_fr($f['echeance']), 'Remarque' => $f['remarque'], 'Note interne' => $f['note_interne'],
        'Lignes' => implode(' ; ', array_map(fn($x) => $x['description'] . ' ' . nombre_fr($x['quantite']) . ' × ' . montant((float)$x['prix_unitaire']) . ($x['remise'] > 0 ? ' -' . nombre_fr($x['remise']) . ' %' : ''), $l)),
        'Total HT' => montant((float)$f['total_ht'])];
}

function enregistrer_pro_forma(int $id, array $d, array $lignes): void
{
    transaction(function () use ($id, $d, $lignes) {
        $avant = resume_pro_forma($id);
        $existantes = array_column(lignes_pro_forma($id), null, 'id');
        mettre_a_jour('factures', $id, $d);
        requete('UPDATE factures SET version = version + 1 WHERE id = ?', [$id]);
        $gardees = [];
        foreach ($lignes as $i => $l) {
            $lid = $l['id']; unset($l['id']);
            $l['ordre'] = $i + 1;
            if ($lid && isset($existantes[$lid])) { mettre_a_jour('factures_lignes', $lid, $l); $gardees[] = $lid; }
            else inserer('factures_lignes', ['facture_id' => $id, 'origine' => 'libre'] + $l);
        }
        foreach (array_diff(array_keys($existantes), $gardees) as $lid) requete('DELETE FROM factures_lignes WHERE id = ?', [$lid]);
        recalculer_totaux_facture($id);
        noter_changements_travail_generique('pro_forma', $id, $avant, resume_pro_forma($id));
    });
}

/** Supplément mazout : quantité = hectares des travaux de la pro forma, prix fixe par ha (Paramètres). */
function ajouter_supplement(int $id, int $index): ?string
{
    $s = supplements_mazout()[$index] ?? null;
    if (!$s) return 'Supplément inconnu.';
    if ($s['prix'] === null || $s['prix'] === '') return 'Le prix de « ' . $s['nom'] . ' » n\'est pas réglé : Paramètres > Facturation.';
    [$ha] = hectares_et_heures(array_column(travaux_pro_forma($id), 'id'));
    if ($ha <= 0) return 'Aucun hectare sur les travaux de cette pro forma.';
    $ordre = (int)valeur('SELECT COALESCE(MAX(ordre), 0) FROM factures_lignes WHERE facture_id = ?', [$id]) + 1;
    $tva = (string)valeur("SELECT tva_code FROM factures_lignes WHERE facture_id = ? AND origine = 'travail' GROUP BY tva_code ORDER BY SUM(total_ht) DESC LIMIT 1", [$id]) ?: '21';
    inserer('factures_lignes', ['facture_id' => $id, 'ordre' => $ordre, 'origine' => 'supplement', 'description' => $s['nom'], 'quantite' => $ha, 'unite' => 'ha',
        'prix_unitaire' => (float)$s['prix'], 'total_ht' => total_ligne($ha, (float)$s['prix'], 0), 'tva_code' => $tva]);
    recalculer_totaux_facture($id);
    requete('UPDATE factures SET version = version + 1 WHERE id = ?', [$id]);
    noter_historique('pro_forma', $id, 'modification', 'Ligne', null, $s['nom'] . ' ' . nombre_fr($ha) . ' ha × ' . montant((float)$s['prix']));
    return null;
}

/** Retire un travail de la pro forma : ses lignes partent, il redevient « À facturer ». */
function retirer_travail_pro_forma(int $id, int $travailId): void
{
    transaction(function () use ($id, $travailId) {
        requete('DELETE FROM factures_lignes WHERE facture_id = ? AND travail_id = ?', [$id, $travailId]);
        requete('DELETE FROM factures_travaux WHERE facture_id = ? AND travail_id = ?', [$id, $travailId]);
        requete("UPDATE travaux SET statut_facturation = 'a_facturer', version = version + 1 WHERE id = ? AND statut_facturation = 'sur_pro_forma'", [$travailId]);
        noter_historique('travail', $travailId, 'modification', 'Facturation', 'Sur pro forma n° ' . $id, 'À facturer');
        noter_historique('pro_forma', $id, 'modification', 'Travail retiré', 'Bon ' . $travailId, null);
        recalculer_totaux_facture($id);
        requete('UPDATE factures SET version = version + 1 WHERE id = ?', [$id]);
    });
}

/** « Supprimer la pro forma » : elle est archivée, ses travaux redeviennent « À facturer ». */
function supprimer_pro_forma(int $id, string $motif): void
{
    transaction(function () use ($id, $motif) {
        foreach (array_column(lignes('SELECT travail_id FROM factures_travaux WHERE facture_id = ?', [$id]), 'travail_id') as $tid) {
            requete("UPDATE travaux SET statut_facturation = 'a_facturer', version = version + 1 WHERE id = ? AND statut_facturation = 'sur_pro_forma'", [$tid]);
            noter_historique('travail', (int)$tid, 'modification', 'Facturation', 'Sur pro forma n° ' . $id, 'À facturer');
        }
        requete('DELETE FROM factures_travaux WHERE facture_id = ?', [$id]);
        requete('UPDATE factures SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
        noter_historique('pro_forma', $id, 'archivage', 'motif', null, $motif);
    });
}

function chercher_pro_formas(array $f): array
{
    $where = ["f.type = 'pro_forma'"]; $params = [];
    if ($f['statut'] === 'archives') $where[] = 'f.archive_le IS NOT NULL';
    else {
        $where[] = 'f.archive_le IS NULL';
        if (isset(STATUTS_PRO_FORMA[$f['statut']])) { $where[] = 'f.statut = ?'; $params[] = $f['statut']; }
    }
    if ($f['q'] !== '') { $where[] = '(c.nom LIKE ? OR f.id = ?)'; $params[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $f['q']) . '%'; $params[] = (int)$f['q']; }
    return lignes('SELECT f.*, c.nom AS client_nom, (SELECT COUNT(*) FROM factures_travaux ft WHERE ft.facture_id = f.id) AS nb_travaux
                   FROM factures f JOIN clients c ON c.id = f.client_id WHERE ' . implode(' AND ', $where) . ' ORDER BY f.date DESC, f.id DESC LIMIT 300', $params);
}

function etiquette_statut_pro_forma(array $f): string
{
    if ($f['archive_le']) return etiquette('supprimée', 'archive');
    return $f['statut'] === 'envoyee' ? etiquette('envoyée', 'ok') : etiquette('à envoyer', 'nouveau');
}

function entreprise(): array
{
    return ['nom' => parametre('entreprise_nom', '') ?: 'Agri Minon', 'adresse' => (string)parametre('entreprise_adresse', ''),
        'tva' => (string)parametre('entreprise_tva', ''), 'iban' => (string)parametre('entreprise_iban', '')];
}

function historique_pro_forma(int $id): array
{
    return lignes("SELECT h.*, COALESCE(p.initiales, p.prenom) AS qui FROM historique h
                   LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id LEFT JOIN personnel p ON p.id = u.personne_id
                   WHERE h.fiche = 'pro_forma' AND h.fiche_id = ? ORDER BY h.le DESC, h.id DESC LIMIT 200", [$id]);
}

/** Envoyée ou revenue « à envoyer ». Une pro forma envoyée n'est plus modifiable. */
function changer_statut_pro_forma(int $id, string $statut): void
{
    $f = pro_forma($id);
    if (!$f || $f['archive_le'] || !isset(STATUTS_PRO_FORMA[$statut]) || $f['statut'] === $statut) return;
    requete('UPDATE factures SET statut = ?, envoyee_le = ?, version = version + 1 WHERE id = ?', [$statut, $statut === 'envoyee' ? date('Y-m-d H:i:s') : null, $id]);
    noter_historique('pro_forma', $id, 'modification', 'Statut', STATUTS_PRO_FORMA[$f['statut']], STATUTS_PRO_FORMA[$statut]);
}
