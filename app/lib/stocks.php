<?php
// Fiche 16 : stocks de produits. Stock = entrées − sorties − utilisations sur les travaux validés + corrections d'inventaire.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/produits.php';
require_once MIA_RACINE . '/app/lib/outils_lib.php';   // parametre()
require_once MIA_RACINE . '/app/lib/parcelles.php';    // date_valide()

const TYPES_MOUVEMENT = ['entree' => 'Entrée', 'sortie' => 'Sortie', 'travail' => 'Travail', 'inventaire' => 'Inventaire'];
const MOTIFS_SORTIE = ['Vente directe', 'Perte', 'Retour fournisseur', 'Casse', 'Périmé'];

/** Recalcule le stock tenu sur la fiche produit (somme des mouvements non archivés). */
function recalculer_stock(int $produitId): float
{
    $s = (float)valeur('SELECT COALESCE(SUM(quantite), 0) FROM stock_mouvements WHERE produit_id = ? AND archive_le IS NULL', [$produitId]);
    requete('UPDATE produits SET stock_actuel = ? WHERE id = ?', [round($s, 3), $produitId]);
    return $s;
}

/** Quantité d'un produit en unité de stockage, depuis le total du travail (unité de dosage × ha). Règle 3. */
function vers_unite_stock(float $total, $conversion): float
{
    return $conversion !== null && (float)$conversion > 0 ? $total / (float)$conversion : $total;
}

/**
 * Règle 2 : l'utilisation compte quand le travail est validé. Dévalidé, archivé ou modifié : le stock suit.
 * Les lignes « travail » sont recalculées à chaque fois (elles ne se corrigent pas à la main).
 */
function stock_suivre_travail(int $travailId): void
{
    if (!table_existe('stock_mouvements')) return;
    $touches = array_map('intval', array_column(lignes("SELECT DISTINCT produit_id FROM stock_mouvements WHERE type = 'travail' AND travail_id = ?", [$travailId]), 'produit_id'));
    requete("DELETE FROM stock_mouvements WHERE type = 'travail' AND travail_id = ?", [$travailId]);
    $t = ligne('SELECT id, statut, archive_le, date_debut FROM travaux WHERE id = ?', [$travailId]);
    if ($t && $t['statut'] === 'valide' && !$t['archive_le']) {
        foreach (lignes('SELECT tp.produit_id, tp.total, p.conversion, p.suivre_stock FROM travaux_produits tp JOIN produits p ON p.id = tp.produit_id WHERE tp.travail_id = ?', [$travailId]) as $p) {
            if (!$p['suivre_stock'] || $p['total'] === null || (float)$p['total'] <= 0) continue;
            inserer('stock_mouvements', ['produit_id' => (int)$p['produit_id'], 'type' => 'travail', 'date' => substr((string)$t['date_debut'], 0, 10) ?: date('Y-m-d'),
                'quantite' => -round(vers_unite_stock((float)$p['total'], $p['conversion']), 3), 'travail_id' => $travailId,
                'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            $touches[] = (int)$p['produit_id'];
        }
    }
    foreach (array_unique($touches) as $pid) recalculer_stock($pid);
}

/** Première ouverture des stocks : on compte les travaux déjà validés. */
function stock_initialiser(): void
{
    if (parametre('stock_initialise', '') !== '') return;
    foreach (array_column(lignes("SELECT DISTINCT t.id FROM travaux t JOIN travaux_produits tp ON tp.travail_id = t.id WHERE t.statut = 'valide' AND t.archive_le IS NULL"), 'id') as $id) {
        stock_suivre_travail((int)$id);
    }
    requete("INSERT INTO parametres (cle, valeur) VALUES ('stock_initialise', ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)", [date('Y-m-d H:i:s')]);
}

/** Pastille : rouge sous le seuil de réappro (ou négatif), orange sous l'avertissement. */
function etat_stock(array $p): string
{
    if (!$p['suivre_stock']) return 'gris';
    $s = (float)$p['stock_actuel'];
    if ($s < 0 || ($p['seuil_reappro'] !== null && $s < (float)$p['seuil_reappro'])) return 'rouge';
    if ($p['seuil_avertissement'] !== null && $s < (float)$p['seuil_avertissement']) return 'orange';
    return 'vert';
}

function stock_fr(array $p): string
{
    return nombre_court((float)$p['stock_actuel'], 2) . ' ' . $p['unite_stock'];
}

/** Produits suivis sous un seuil (pour « À surveiller » et Réappro). */
function produits_sous_seuil(bool $reapproSeulement = false): array
{
    $l = lignes("SELECT p.*, c.nom AS categorie_nom, c.couleur AS categorie_couleur FROM produits p JOIN produits_categories c ON c.id = p.categorie_id
                 WHERE p.archive_le IS NULL AND p.suivre_stock = 1
                   AND (p.stock_actuel < 0 OR (p.seuil_reappro IS NOT NULL AND p.stock_actuel < p.seuil_reappro)" .
                   ($reapproSeulement ? '' : ' OR (p.seuil_avertissement IS NOT NULL AND p.stock_actuel < p.seuil_avertissement)') . ")
                 ORDER BY c.ordre, p.nom");
    foreach ($l as &$p) {
        $p['etat'] = etat_stock($p);
        // Quantité conseillée : celle du produit, sinon de quoi revenir au-dessus du seuil d'avertissement.
        $cible = (float)($p['seuil_avertissement'] ?? $p['seuil_reappro'] ?? 0);
        $p['conseil'] = $p['quantite_commande'] !== null ? (float)$p['quantite_commande'] : max(0, $cible - (float)$p['stock_actuel']);
    }
    return $l;
}

function mouvement(int $id): ?array
{
    return ligne('SELECT m.*, p.nom AS produit_nom, p.unite_stock, f.nom AS fournisseur_nom FROM stock_mouvements m JOIN produits p ON p.id = m.produit_id
                  LEFT JOIN fournisseurs f ON f.id = m.fournisseur_id WHERE m.id = ?', [$id]);
}

/** Liste des entrées ou des sorties, les plus récentes d'abord. */
function chercher_mouvements(string $type, array $f): array
{
    $where = ['m.type = ?']; $params = [$type];
    $where[] = !empty($f['archives']) ? 'm.archive_le IS NOT NULL' : 'm.archive_le IS NULL';
    if (!empty($f['produit_id'])) { $where[] = 'm.produit_id = ?'; $params[] = (int)$f['produit_id']; }
    if (!empty($f['du'])) { $where[] = 'm.date >= ?'; $params[] = $f['du']; }
    if (!empty($f['au'])) { $where[] = 'm.date <= ?'; $params[] = $f['au']; }
    if (trim((string)($f['q'] ?? '')) !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($f['q'])) . '%';
        $where[] = '(p.nom LIKE ? OR m.lot LIKE ? OR f.nom LIKE ? OR m.destinataire LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    return lignes('SELECT m.*, p.nom AS produit_nom, p.unite_stock, f.nom AS fournisseur_nom, CONCAT(pe.prenom, \' \', pe.nom) AS auteur
                   FROM stock_mouvements m JOIN produits p ON p.id = m.produit_id LEFT JOIN fournisseurs f ON f.id = m.fournisseur_id
                   LEFT JOIN utilisateurs u ON u.id = m.cree_par LEFT JOIN personnel pe ON pe.id = u.personne_id
                   WHERE ' . implode(' AND ', $where) . ' ORDER BY m.date DESC, m.id DESC LIMIT 500', $params);
}

/** Tous les mouvements d'un produit dans l'ordre, avec le stock après chacun (onglet Stock de la fiche produit). */
function mouvements_produit(int $produitId): array
{
    $l = lignes('SELECT m.*, f.nom AS fournisseur_nom, c.nom AS client_nom FROM stock_mouvements m LEFT JOIN fournisseurs f ON f.id = m.fournisseur_id
                 LEFT JOIN travaux t ON t.id = m.travail_id LEFT JOIN clients c ON c.id = t.client_id
                 WHERE m.produit_id = ? AND m.archive_le IS NULL ORDER BY m.date, m.id', [$produitId]);
    $s = 0.0;
    foreach ($l as &$m) { $s += (float)$m['quantite']; $m['apres'] = $s; }
    return array_reverse($l);
}

function fournisseurs(): array
{
    return lignes('SELECT id, nom FROM fournisseurs WHERE archive_le IS NULL ORDER BY nom');
}

/** Fournisseur tapé : on reprend celui qui existe, sinon on le crée (liste modifiable). */
function fournisseur_id(?string $nom): ?int
{
    $nom = trim((string)$nom);
    if ($nom === '') return null;
    $id = valeur('SELECT id FROM fournisseurs WHERE nom = ?', [$nom]);
    if ($id) { requete('UPDATE fournisseurs SET archive_le = NULL WHERE id = ?', [$id]); return (int)$id; }
    return inserer('fournisseurs', ['nom' => mb_substr($nom, 0, 100)]);
}

function mouvement_depuis_post(string $type): array
{
    $q = lire_nombre($_POST['quantite'] ?? '');
    $date = (string)($_POST['date'] ?? '');
    return [
        'produit_id' => post_entier('produit_id'),
        'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) ? $date : null,
        'quantite' => $q,
        'prix_achat' => $type === 'entree' ? lire_nombre($_POST['prix_achat'] ?? '') : null,
        'fournisseur' => $type === 'entree' ? post_texte('fournisseur', 100) : null,
        'destinataire' => $type === 'sortie' ? post_texte('destinataire', 100) : null,
        'lot' => post_texte('lot', 60),
        'motif' => $type === 'sortie' ? post_texte('motif', 60) : null,
        'commentaire' => post_texte('commentaire', 2000),
    ];
}

function erreurs_mouvement(array $d): array
{
    $e = [];
    if (!$d['produit_id'] || !valeur('SELECT COUNT(*) FROM produits WHERE id = ?', [$d['produit_id']])) $e['produit_id'] = 'Choisissez le produit.';
    if (!$d['date']) $e['date'] = 'Donnez la date.';
    if ($d['quantite'] === null || $d['quantite'] <= 0) $e['quantite'] = 'La quantité doit être plus grande que 0.';
    if ($d['prix_achat'] !== null && $d['prix_achat'] < 0) $e['prix_achat'] = 'Le prix ne peut pas être négatif.';
    return $e;
}

/** Crée ou corrige une entrée ou une sortie (règle 6 : corrigé avec historique, jamais effacé). */
function enregistrer_mouvement(string $type, array $d, ?int $id): int
{
    return transaction(function () use ($type, $d, $id) {
        $ligne = ['produit_id' => $d['produit_id'], 'date' => $d['date'], 'quantite' => round($type === 'entree' ? $d['quantite'] : -$d['quantite'], 3),
            'prix_achat' => $d['prix_achat'], 'fournisseur_id' => fournisseur_id($d['fournisseur']), 'destinataire' => $d['destinataire'],
            'lot' => $d['lot'], 'motif' => $d['motif'], 'commentaire' => $d['commentaire']];
        if ($id) {
            $avant = ligne('SELECT * FROM stock_mouvements WHERE id = ?', [$id]);
            mettre_a_jour('stock_mouvements', $id, $ligne);
            requete('UPDATE stock_mouvements SET version = version + 1 WHERE id = ?', [$id]);
            noter_changements('stock', $id, array_map(fn($v) => $v === null ? null : (string)$v, array_intersect_key($avant, $ligne)), $ligne);
            if ((int)$avant['produit_id'] !== (int)$d['produit_id']) recalculer_stock((int)$avant['produit_id']);
        } else {
            $id = inserer('stock_mouvements', $ligne + ['type' => $type, 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            noter_historique('stock', $id, 'creation', null, null, TYPES_MOUVEMENT[$type] . ' de ' . nombre_fr(abs($ligne['quantite'])));
        }
        recalculer_stock((int)$d['produit_id']);
        return $id;
    });
}

function archiver_mouvement(int $id, ?string $motif): void
{
    $m = ligne('SELECT * FROM stock_mouvements WHERE id = ?', [$id]);
    if ($motif === null) {
        requete('UPDATE stock_mouvements SET archive_le = NULL, motif_archive = NULL, version = version + 1 WHERE id = ?', [$id]);
        noter_historique('stock', $id, 'desarchivage');
    } else {
        requete('UPDATE stock_mouvements SET archive_le = NOW(), motif_archive = ?, version = version + 1 WHERE id = ?', [$motif, $id]);
        noter_historique('stock', $id, 'archivage', 'motif', null, $motif);
    }
    recalculer_stock((int)$m['produit_id']);
}

/** Inventaire : pour chaque stock compté, une correction = compté − calculé. Renvoie le nombre de corrections. */
function enregistrer_inventaire(array $comptes, string $date, ?string $commentaire): int
{
    return transaction(function () use ($comptes, $date, $commentaire) {
        $n = 0;
        foreach ($comptes as $pid => $compte) {
            $compte = lire_nombre($compte);
            if ($compte === null) continue;
            $p = ligne('SELECT id, stock_actuel FROM produits WHERE id = ? AND suivre_stock = 1', [(int)$pid]);
            if (!$p) continue;
            $ecart = round($compte - recalculer_stock((int)$pid), 3);
            if (abs($ecart) < 0.0005) continue;
            $id = inserer('stock_mouvements', ['produit_id' => (int)$pid, 'type' => 'inventaire', 'date' => $date, 'quantite' => $ecart,
                'commentaire' => $commentaire ?: 'Inventaire : compté ' . nombre_fr($compte), 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            noter_historique('stock', $id, 'creation', null, null, 'Inventaire, écart ' . nombre_fr($ecart));
            recalculer_stock((int)$pid);
            $n++;
        }
        return $n;
    });
}

function sous_menu_stocks_complet(string $actif): string
{
    $html = '<nav class="filtres" aria-label="Stocks">';
    $nb = count(produits_sous_seuil(true));
    foreach (['stocks' => 'Produits', 'stock-entrees' => 'Entrées', 'stock-sorties' => 'Sorties', 'stock-reappro' => 'Réappro', 'stock-inventaire' => 'Inventaire', 'produits-categories' => 'Catégories'] as $p => $t) {
        $html .= '<a class="filtre' . ($actif === $p ? ' actif' : '') . '" href="' . e(url($p)) . '">' . e($t)
              . ($p === 'stock-reappro' && $nb ? ' <span class="badge">' . $nb . '</span>' : '') . '</a>';
    }
    return $html . '</nav>';
}
