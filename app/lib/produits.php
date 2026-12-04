<?php
// Fiche 5 : produits et catégories.
declare(strict_types=1);

const UNITES_DOSAGE_DEFAUT = ['L/ha', 'kg/ha', 'g/ha', 'unités/ha', 'doses/ha', 'sans dosage'];
const UNITES_STOCK_DEFAUT = ['L', 'kg', 'unités', 'doses', 'rouleaux', 'sacs', 'big bags'];
const ELEMENTS_ENGRAIS = ['n' => 'N', 'p' => 'P', 'k' => 'K', 's' => 'S', 'mg' => 'Mg', 'ca' => 'Ca', 'b' => 'B', 'zn' => 'Zn'];

function produit(int $id): ?array
{
    return ligne('SELECT p.*, c.nom AS categorie_nom, c.couleur AS categorie_couleur FROM produits p JOIN produits_categories c ON c.id = p.categorie_id WHERE p.id = ?', [$id]);
}

function categories_produits(bool $avecArchivees = false): array
{
    return lignes('SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id AND p.archive_le IS NULL) AS nb_produits
                   FROM produits_categories c' . ($avecArchivees ? '' : ' WHERE c.archive_le IS NULL') . ' ORDER BY c.archive_le IS NOT NULL, c.ordre, c.nom');
}

/** Unités proposées : celles par défaut et celles déjà utilisées. */
function unites_produits(string $colonne): array
{
    $defaut = $colonne === 'unite_dosage' ? UNITES_DOSAGE_DEFAUT : UNITES_STOCK_DEFAUT;
    $utilisees = array_column(lignes("SELECT DISTINCT $colonne AS u FROM produits ORDER BY u"), 'u');
    return array_values(array_unique(array_merge($defaut, $utilisees)));
}

function sans_dosage(?string $unite): bool
{
    return $unite === null || mb_strtolower(trim($unite)) === 'sans dosage';
}

/** Règle 2 : dose × hectares cochés, arrondi à 2 décimales. */
function total_produit(float $dose, float $hectares): float
{
    return round($dose * $hectares, 2);
}

function pastille_categorie(string $nom, ?string $couleur): string
{
    $c = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$couleur) ? $couleur : '#B9BAB3';
    return '<span class="pastille" style="background:' . e($c) . '" aria-hidden="true"></span> ' . e($nom);
}

function produit_depuis_post(): array
{
    $stock = table_existe('stock_mouvements') ? [   // fiche 16 : réglages de stock
        'suivre_stock' => post_case('suivre_stock'),
        'seuil_avertissement' => lire_nombre($_POST['seuil_avertissement'] ?? ''),
        'seuil_reappro' => lire_nombre($_POST['seuil_reappro'] ?? ''),
        'quantite_commande' => lire_nombre($_POST['quantite_commande'] ?? ''),
        'emplacement' => post_texte('emplacement', 60),
    ] : [];
    $tva = isset(TAUX_TVA[number_format((float)($_POST['tva'] ?? -1), 1, '.', '')]) && ($_POST['tva'] ?? '') !== '' ? (float)$_POST['tva'] : null;
    $facture = post_case('facture');
    return [
        'categorie_id' => post_entier('categorie_id'),
        'nom' => post_texte('nom', 100),
        'code' => post_texte('code', 40),
        'unite_dosage' => post_texte('unite_dosage', 20),
        'unite_stock' => post_texte('unite_stock', 20),
        'conversion' => lire_nombre($_POST['conversion'] ?? ''),
        'visible_mobile' => post_case('visible_mobile'),
        'facture' => $facture,
        'prix_vente' => $facture ? lire_nombre($_POST['prix_vente'] ?? '') : null,
        'tva' => $facture ? $tva : null,
        'compte_compta' => post_texte('compte_compta', 20),
        'surnoms' => post_texte('surnoms', 2000),
        'commentaire' => post_texte('commentaire', 5000),
    ] + $stock;
}

function valider_produit(array $d, ?int $id = null): array
{
    $e = [];
    if (!$d['categorie_id'] || !valeur('SELECT COUNT(*) FROM produits_categories WHERE id = ? AND archive_le IS NULL', [$d['categorie_id']])) {
        $e['categorie_id'] = 'La catégorie est obligatoire.';
    }
    if (!$d['nom']) $e['nom'] = 'Le nom est obligatoire.';
    elseif ($d['categorie_id'] && valeur('SELECT COUNT(*) FROM produits WHERE categorie_id = ? AND nom = ? AND archive_le IS NULL AND id <> ?', [$d['categorie_id'], $d['nom'], $id ?? 0])) {
        $e['nom'] = 'Un produit actif porte déjà ce nom dans cette catégorie.';
    }
    if (!$d['unite_dosage']) $e['unite_dosage'] = 'Choisissez une unité de dosage (ou « sans dosage »).';
    if (!$d['unite_stock']) $e['unite_stock'] = 'Choisissez une unité de stockage.';
    if ($d['conversion'] !== null && $d['conversion'] <= 0) $e['conversion'] = 'La conversion doit être plus grande que 0.';
    foreach (['seuil_avertissement', 'seuil_reappro', 'quantite_commande'] as $k) {
        if (isset($d[$k]) && $d[$k] < 0) $e[$k] = 'Pas de nombre négatif.';
    }
    if (isset($d['seuil_reappro'], $d['seuil_avertissement']) && $d['seuil_reappro'] > $d['seuil_avertissement']) {
        $e['seuil_reappro'] = 'Le seuil de réappro doit être plus bas que l\'avertissement.';
    }
    if ($d['facture']) {
        if ($d['prix_vente'] === null) $e['prix_vente'] = 'Le prix de vente est obligatoire pour un produit facturé.';
        elseif ($d['prix_vente'] < 0) $e['prix_vente'] = 'Le prix ne peut pas être négatif.';
        if ($d['tva'] === null) $e['tva'] = 'Choisissez 0, 6, 12 ou 21 %.';
    }
    return $e;
}

function enregistrer_produit(array $d, ?int $id = null): int
{
    if ($id) {
        $avant = produit($id);
        mettre_a_jour('produits', $id, $d);
        noter_changements('produit', $id, $avant, $d);
        // Fiche 16 : suivi activé ou conversion changée, on recompte les travaux validés de ce produit.
        if (table_existe('stock_mouvements') && isset($d['suivre_stock']) && ((int)$avant['suivre_stock'] !== (int)$d['suivre_stock'] || (string)$avant['conversion'] !== (string)$d['conversion'])) {
            require_once MIA_RACINE . '/app/lib/stocks.php';
            foreach (array_column(lignes('SELECT DISTINCT travail_id FROM travaux_produits WHERE produit_id = ?', [$id]), 'travail_id') as $tid) stock_suivre_travail((int)$tid);
            recalculer_stock($id);
        }
        return $id;
    }
    $d['cree_par'] = moi_id();
    $d['cree_le'] = date('Y-m-d H:i:s');
    $id = inserer('produits', $d);
    noter_historique('produit', $id, 'creation', null, null, $d['nom']);
    return $id;
}

function substances_produit(int $id): array
{
    return lignes('SELECT * FROM produits_substances WHERE produit_id = ? ORDER BY id', [$id]);
}

function npk_produit(int $id): array
{
    return ligne('SELECT * FROM produits_npk WHERE produit_id = ?', [$id]) ?? [];
}

/** Enregistre la composition (substances actives et éléments d'engrais). Renvoie les erreurs. */
function enregistrer_composition(int $id, array $post): array
{
    $erreurs = [];
    $substances = [];
    foreach ((array)($post['substances'] ?? []) as $i => $s) {
        $nom = mb_substr(trim((string)($s['nom'] ?? '')), 0, 100);
        if ($nom === '') continue;
        $dose = lire_nombre($s['dose'] ?? '');
        if ($dose !== null && $dose < 0) $erreurs["substance$i"] = "Dose négative pour « $nom ».";
        $substances[] = ['nom' => $nom, 'dose' => $dose, 'unite' => mb_substr(trim((string)($s['unite'] ?? '')), 0, 20) ?: null];
    }
    $npk = [];
    foreach (ELEMENTS_ENGRAIS as $k => $l) {
        $v = lire_nombre($post['npk'][$k] ?? '');
        if ($v !== null && ($v < 0 || $v > 100)) $erreurs["npk_$k"] = "$l : entre 0 et 100 %.";
        $npk[$k] = $v;
    }
    if ($erreurs) return $erreurs;
    transaction(function () use ($id, $substances, $npk) {
        $avant = implode(' / ', array_map(fn($s) => $s['nom'], substances_produit($id)));
        requete('DELETE FROM produits_substances WHERE produit_id = ?', [$id]);
        foreach ($substances as $s) inserer('produits_substances', $s + ['produit_id' => $id]);
        $apres = implode(' / ', array_column($substances, 'nom'));
        if ($avant !== $apres) noter_historique('produit', $id, 'modification', 'substances', $avant ?: null, $apres ?: null);
        $ancien = npk_produit($id);
        if (array_filter($npk, fn($v) => $v !== null)) {
            requete('REPLACE INTO produits_npk (produit_id, n, p, k, s, mg, ca, b, zn) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge([$id], array_values($npk)));
        } else {
            requete('DELETE FROM produits_npk WHERE produit_id = ?', [$id]);
        }
        foreach ($npk as $k => $v) {
            $a = isset($ancien[$k]) ? (float)$ancien[$k] : null;
            if ((string)$a !== (string)$v) noter_historique('produit', $id, 'modification', $k, $a, $v);
        }
    });
    return [];
}

function prix_clients_produit(int $id): array
{
    return lignes('SELECT pc.*, c.nom AS client_nom FROM produits_prix_clients pc JOIN clients c ON c.id = pc.client_id WHERE pc.produit_id = ? ORDER BY c.nom', [$id]);
}

/** Règle 3 : le prix par client remplace le prix de vente. */
function prix_produit_pour_client(int $produitId, ?int $clientId): ?float
{
    if ($clientId) {
        $p = valeur('SELECT prix FROM produits_prix_clients WHERE produit_id = ? AND client_id = ?', [$produitId, $clientId]);
        if ($p !== null && $p !== false) return (float)$p;
    }
    $p = valeur('SELECT prix_vente FROM produits WHERE id = ? AND facture = 1', [$produitId]);
    return $p === null || $p === false ? null : (float)$p;
}

function chercher_produits(string $q, ?int $categorie, string $filtre = 'actifs', string $tri = 'categorie', string $sens = 'asc'): array
{
    $where = [$filtre === 'archives' ? 'p.archive_le IS NOT NULL' : 'p.archive_le IS NULL'];
    $params = [];
    if ($categorie) { $where[] = 'p.categorie_id = ?'; $params[] = $categorie; }
    if (trim($q) !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($q)) . '%';
        $where[] = '(p.nom LIKE ? OR p.code LIKE ? OR p.surnoms LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $tris = ['categorie' => 'c.ordre', 'nom' => 'p.nom', 'prix' => 'p.prix_vente'];
    $ordre = ($tris[$tri] ?? 'c.ordre') . ($sens === 'desc' ? ' DESC' : ' ASC') . ', p.nom';
    return lignes("SELECT p.*, c.nom AS categorie_nom, c.couleur AS categorie_couleur FROM produits p JOIN produits_categories c ON c.id = p.categorie_id
                   WHERE " . implode(' AND ', $where) . " ORDER BY $ordre", $params);
}

/** Pour le mobile (fiche 7) : catégories actives et leurs produits visibles, de A à Z. */
function produits_pour_mobile(): array
{
    $res = [];
    foreach (categories_produits() as $c) {
        $res[$c['id']] = ['id' => (int)$c['id'], 'nom' => $c['nom'], 'couleur' => $c['couleur'], 'produits' => []];
    }
    foreach (lignes('SELECT id, categorie_id, nom, unite_dosage, unite_stock, surnoms FROM produits WHERE archive_le IS NULL AND visible_mobile = 1 ORDER BY nom') as $p) {
        if (!isset($res[$p['categorie_id']])) continue;
        $res[$p['categorie_id']]['produits'][] = [
            'id' => (int)$p['id'], 'nom' => $p['nom'], 'unite_dosage' => $p['unite_dosage'], 'unite_stock' => $p['unite_stock'],
            'sans_dosage' => sans_dosage($p['unite_dosage']),
        ];
    }
    return array_values(array_filter($res, fn($c) => $c['produits']));
}

function sous_menu_stocks(string $actif): string
{
    if (table_existe('stock_mouvements')) {   // fiche 16 : Entrées, Sorties, Réappro, Inventaire
        require_once MIA_RACINE . '/app/lib/stocks.php';
        return sous_menu_stocks_complet($actif);
    }
    $html = '<nav class="filtres" aria-label="Stocks">';
    foreach (['stocks' => 'Produits', 'produits-categories' => 'Catégories'] as $p => $t) {
        $html .= '<a class="filtre' . ($actif === $p ? ' actif' : '') . '" href="' . e(url($p)) . '">' . e($t) . '</a>';
    }
    return $html . '</nav>';
}
