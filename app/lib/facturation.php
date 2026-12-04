<?php
// Fiche 9 : prix et lignes à facturer d'un travail. Tout le calcul est ici, dans calculer_lignes().
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/outils_lib.php';
require_once MIA_RACINE . '/app/lib/produits.php';

function tva_codes(): array
{
    static $c = null;
    return $c ??= array_column(lignes('SELECT code, libelle, taux FROM tva_codes ORDER BY ordre'), null, 'code');
}

/** « 6.0 » → « 6 ». */
function code_taux(float|string|null $taux): string
{
    return (string)(int)round((float)$taux);
}

/** TVA proposée (cahier 7.3) selon le type TVA du client et la ligne. */
function tva_proposee(string $typeClient, string $origine, ?array $outil, ?array $produit): string
{
    if ($typeClient === 'reelle' || $typeClient === 'forfait') {
        if ($origine === 'produit') return code_taux($produit['tva'] ?? 21);
        return code_taux($typeClient === 'forfait' ? ($outil['tva_forfait'] ?? 6) : ($outil['tva_reelle'] ?? 6));
    }
    return isset(tva_codes()[$typeClient]) ? $typeClient : '21';
}

function total_ligne(float $quantite, float $prix, float $remise): float
{
    return round($quantite * $prix * (1 - $remise / 100), 2);
}

function montant(float $v, int $dec = 2): string
{
    return nombre_fr($v, $dec);
}

/** Prix unitaire d'une quantité (cahier 7.1) : base + options + client + tracteur. Renvoie [prix, détail, manquant]. */
function prix_quantite(int $quantiteId, array $valeursChoisies, ?int $clientId, ?int $outilId, ?int $tracteurId): array
{
    $base = valeur('SELECT prix_base FROM outils_quantites WHERE id = ?', [$quantiteId]);
    $prix = $base !== null && $base !== false ? (float)$base : 0.0;
    $morceaux = ['Prix de base ' . montant($prix)];
    $supplements = 0;
    if ($valeursChoisies) {
        $marques = implode(',', array_fill(0, count($valeursChoisies), '?'));
        foreach (lignes("SELECT v.libelle, p.supplement FROM outils_valeurs_prix p JOIN outils_valeurs v ON v.id = p.valeur_id WHERE p.quantite_id = ? AND p.valeur_id IN ($marques) ORDER BY v.liste_id",
            array_merge([$quantiteId], array_values($valeursChoisies))) as $s) {
            $prix += (float)$s['supplement'];
            $supplements++;
            $morceaux[] = $s['libelle'] . ' ' . signe((float)$s['supplement']);
        }
    }
    if ($clientId && $outilId) {
        $s = valeur('SELECT supplement FROM outils_prix_clients WHERE outil_id = ? AND client_id = ? AND quantite_id = ?', [$outilId, $clientId, $quantiteId]);
        if ($s !== null && $s !== false) { $prix += (float)$s; $supplements++; $morceaux[] = 'client ' . signe((float)$s); }
    }
    if ($tracteurId && $outilId) {
        $s = valeur('SELECT supplement FROM outils_prix_tracteurs WHERE outil_id = ? AND tracteur_id = ? AND quantite_id = ?', [$outilId, $tracteurId, $quantiteId]);
        if ($s !== null && $s !== false) { $prix += (float)$s; $supplements++; $morceaux[] = 'tracteur ' . signe((float)$s); }
    }
    $prix = round($prix, 4);
    $manquant = ($base === null || $base === false) && !$supplements;
    return [$prix, implode(' ', $morceaux) . ' = ' . montant($prix), $manquant];
}

function signe(float $v): string
{
    return ($v < 0 ? '− ' : '+ ') . montant(abs($v));
}

/**
 * Calcule (ou recalcule) les lignes proposées d'un travail.
 * Garde les prix, totaux, remises et TVA changés à la main ; ne touche jamais aux lignes libres.
 */
function calculer_lignes(int $travailId): void
{
    $t = ligne('SELECT * FROM travaux WHERE id = ?', [$travailId]);
    if (!$t) return;
    $clientPrix = $t['client_facture_id'] ?: $t['client_id'];     // les prix spéciaux et la TVA suivent le client à facturer (à confirmer)
    $client = $clientPrix ? ligne('SELECT id, type_tva, remise_defaut FROM clients WHERE id = ?', [$clientPrix]) : null;
    $typeTva = $client['type_tva'] ?? 'reelle';
    $remiseClient = (float)($client['remise_defaut'] ?? 0);
    $outil = $t['outil_id'] ? ligne('SELECT * FROM outils WHERE id = ?', [$t['outil_id']]) : null;

    $proposees = [];
    if ($outil && !$outil['stats_seulement']) {
        $opts = lignes('SELECT o.liste_id, o.valeur_id, o.libelle FROM travaux_options o JOIN outils_listes l ON l.id = o.liste_id WHERE o.travail_id = ? ORDER BY l.position', [$travailId]);
        $description = implode(' / ', array_merge([$outil['type_travail'] ?: $outil['nom']], array_column($opts, 'libelle')));
        $valeurs = array_filter(array_map('intval', array_column($opts, 'valeur_id')));
        foreach (lignes('SELECT tq.*, oq.a_facturer FROM travaux_quantites tq JOIN outils_quantites oq ON oq.id = tq.quantite_id WHERE tq.travail_id = ? ORDER BY tq.position', [$travailId]) as $q) {
            if (!$q['a_facturer'] || $q['valeur'] === null || (float)$q['valeur'] <= 0) continue;
            [$prix, $detail, $manquant] = prix_quantite((int)$q['quantite_id'], $valeurs, $clientPrix ? (int)$clientPrix : null, (int)$outil['id'], $t['tracteur_id'] ? (int)$t['tracteur_id'] : null);
            $proposees['quantite:' . $q['quantite_id']] = [
                'origine' => 'quantite', 'quantite_id' => (int)$q['quantite_id'], 'produit_id' => null, 'ordre' => (int)$q['position'],
                'description' => mb_substr($description, 0, 255), 'quantite' => (float)$q['valeur'], 'unite' => $q['unite'],
                'prix' => $prix, 'detail' => $detail, 'manquant' => $manquant, 'tva' => tva_proposee($typeTva, 'quantite', $outil, null),
            ];
        }
    }
    foreach (lignes('SELECT tp.*, p.nom, p.facture, p.unite_stock, p.conversion, p.tva, p.id AS pid FROM travaux_produits tp JOIN produits p ON p.id = tp.produit_id WHERE tp.travail_id = ? ORDER BY p.nom', [$travailId]) as $i => $p) {
        if (!$p['facture'] || $p['total'] === null || (float)$p['total'] <= 0) continue;
        $quantite = (float)$p['total'];
        $detailConv = '';
        if ($p['conversion'] !== null && (float)$p['conversion'] > 0) {
            $quantite = round($quantite / (float)$p['conversion'], 2);
            $detailConv = ' (' . montant((float)$p['total']) . ' ÷ ' . montant((float)$p['conversion']) . ')';
        }
        $prix = prix_produit_pour_client((int)$p['pid'], $clientPrix ? (int)$clientPrix : null);
        $proposees['produit:' . $p['pid']] = [
            'origine' => 'produit', 'quantite_id' => null, 'produit_id' => (int)$p['pid'], 'ordre' => 100 + $i,
            'description' => mb_substr($p['nom'], 0, 255), 'quantite' => $quantite, 'unite' => $p['unite_stock'],
            'prix' => round((float)($prix ?? 0), 4), 'detail' => 'Prix du produit' . ($clientPrix && valeur('SELECT COUNT(*) FROM produits_prix_clients WHERE produit_id = ? AND client_id = ?', [$p['pid'], $clientPrix]) ? ' pour ce client' : '') . ' ' . montant((float)($prix ?? 0)) . $detailConv,
            'manquant' => $prix === null, 'tva' => tva_proposee($typeTva, 'produit', null, $p),
        ];
    }

    transaction(function () use ($travailId, $proposees, $remiseClient) {
        $existantes = [];
        foreach (lignes("SELECT * FROM travaux_lignes WHERE travail_id = ? AND origine <> 'libre'", [$travailId]) as $l) {
            $existantes[$l['origine'] . ':' . ($l['origine'] === 'quantite' ? $l['quantite_id'] : $l['produit_id'])] = $l;
        }
        foreach ($proposees as $cle => $p) {
            $l = $existantes[$cle] ?? null;
            unset($existantes[$cle]);
            $prixUnitaire = $l && $l['prix_modifie'] ? (float)$l['prix_unitaire'] : $p['prix'];
            $remise = $l ? (float)$l['remise'] : $remiseClient;
            $tva = $l && $l['tva_modifiee'] ? $l['tva_code'] : $p['tva'];
            $totalCalcule = total_ligne($p['quantite'], $prixUnitaire, $remise);
            $champs = [
                'ordre' => $p['ordre'], 'description' => $p['description'], 'quantite' => $p['quantite'], 'unite' => $p['unite'],
                'prix_calcule' => $p['prix'], 'prix_unitaire' => $prixUnitaire, 'prix_manquant' => $p['manquant'] ? 1 : 0,
                'remise' => $remise, 'total_calcule' => $totalCalcule,
                'total_ht' => $l && $l['total_force'] ? (float)$l['total_ht'] : $totalCalcule,
                'tva_code' => $tva, 'detail_calcul' => $p['detail'],
            ];
            if ($l) mettre_a_jour('travaux_lignes', (int)$l['id'], $champs);
            else inserer('travaux_lignes', $champs + ['travail_id' => $travailId, 'origine' => $p['origine'], 'quantite_id' => $p['quantite_id'], 'produit_id' => $p['produit_id']]);
        }
        // Lignes qui ne s'appliquent plus (quantité remise à 0, produit retiré, outil changé).
        foreach ($existantes as $l) requete('DELETE FROM travaux_lignes WHERE id = ?', [$l['id']]);
    });
}

function lignes_travail(int $travailId): array
{
    return lignes("SELECT * FROM travaux_lignes WHERE travail_id = ? ORDER BY origine = 'libre', ordre, id", [$travailId]);
}

/** Total HT, TVA par taux, total TVAC. */
function totaux_lignes(array $lignes): array
{
    $ht = 0.0;
    $parTaux = [];
    foreach ($lignes as $l) {
        $ht += (float)$l['total_ht'];
        $code = $l['tva_code'];
        $parTaux[$code] ??= ['base' => 0.0, 'tva' => 0.0, 'libelle' => tva_codes()[$code]['libelle'] ?? $code, 'taux' => (float)(tva_codes()[$code]['taux'] ?? 0)];
        $parTaux[$code]['base'] += (float)$l['total_ht'];
    }
    $tva = 0.0;
    foreach ($parTaux as &$p) { $p['tva'] = round($p['base'] * $p['taux'] / 100, 2); $tva += $p['tva']; }
    unset($p);
    return ['ht' => round($ht, 2), 'par_taux' => $parTaux, 'tva' => round($tva, 2), 'tvac' => round($ht + $tva, 2)];
}

/**
 * Applique les changements tapés dans le tableau des lignes (avant le recalcul).
 * Un prix, un total ou une TVA différents de ce qui était affiché sont marqués « changés à la main ».
 */
function appliquer_lignes_post(int $travailId, array $post): array
{
    $erreurs = [];
    $existantes = array_column(lignes('SELECT * FROM travaux_lignes WHERE travail_id = ?', [$travailId]), null, 'id');
    $codes = tva_codes();
    $revenir = (int)($post['revenir'] ?? 0);
    foreach ((array)($post['lignes'] ?? []) as $id => $p) {
        $l = $existantes[(int)$id] ?? null;
        if (!$l) continue;
        $nom = $l['description'];
        if ($l['origine'] === 'libre' && !empty($p['supprimer'])) {
            requete('DELETE FROM travaux_lignes WHERE id = ?', [$l['id']]);
            noter_historique('travail', $travailId, 'modification', 'Ligne', $nom, null);
            continue;
        }
        $c = [];
        if ($l['origine'] === 'libre') {
            $desc = mb_substr(trim((string)($p['description'] ?? '')), 0, 255);
            $q = lire_nombre($p['quantite'] ?? '');
            $unite = mb_substr(trim((string)($p['unite'] ?? '')), 0, 30);
            if ($desc === '' || $q === null || $unite === '') { $erreurs[] = "Ligne « $nom » : description, quantité et unité sont obligatoires."; continue; }
            $c += ['description' => $desc, 'quantite' => round($q, 2), 'unite' => $unite];
        }
        $prix = lire_nombre($p['prix'] ?? '');
        if ($prix !== null && round($prix, 4) !== round((float)$l['prix_unitaire'], 4)) {
            $c['prix_unitaire'] = round($prix, 4);
            if ($l['origine'] !== 'libre') $c['prix_modifie'] = 1;
            noter_historique('travail', $travailId, 'modification', "Prix « $nom »", montant((float)$l['prix_unitaire']), montant($prix));
        }
        $remise = lire_nombre($p['remise'] ?? '');
        if ($remise !== null && $remise >= 0 && $remise <= 100 && round($remise, 2) !== round((float)$l['remise'], 2)) {
            $c['remise'] = round($remise, 2);
            noter_historique('travail', $travailId, 'modification', "Remise « $nom »", montant((float)$l['remise']) . ' %', montant($remise) . ' %');
        }
        $tva = (string)($p['tva'] ?? '');
        if (isset($codes[$tva]) && $tva !== $l['tva_code']) {
            $c['tva_code'] = $tva;
            $c['tva_modifiee'] = 1;
            noter_historique('travail', $travailId, 'modification', "TVA « $nom »", $codes[$l['tva_code']]['libelle'] ?? $l['tva_code'], $codes[$tva]['libelle']);
        }
        $total = lire_nombre($p['total'] ?? '');
        if ($total !== null && round($total, 2) !== round((float)$l['total_ht'], 2)) {
            $c['total_ht'] = round($total, 2);
            $c['total_force'] = 1;
            noter_historique('travail', $travailId, 'modification', "Total « $nom »", montant((float)$l['total_ht']), montant($total) . ' (forfait)');
        }
        if ((int)$l['id'] === $revenir) {
            $c['prix_modifie'] = 0;
            $c['total_force'] = 0;
            $c['tva_modifiee'] = 0;
            unset($c['prix_unitaire'], $c['total_ht'], $c['tva_code']);
            noter_historique('travail', $travailId, 'modification', "Prix « $nom »", montant((float)$l['prix_unitaire']), 'prix calculé');
        }
        if ($c) {
            // Ligne libre : son total suit quantité × prix, sauf forfait.
            $q = (float)($c['quantite'] ?? $l['quantite']);
            $pu = (float)($c['prix_unitaire'] ?? $l['prix_unitaire']);
            $r = (float)($c['remise'] ?? $l['remise']);
            $c['total_calcule'] = total_ligne($q, $pu, $r);
            if (empty($c['total_force']) && !($l['total_force'] && !isset($c['total_force']) && (int)$l['id'] !== $revenir)) $c['total_ht'] = $c['total_calcule'];
            mettre_a_jour('travaux_lignes', (int)$l['id'], $c);
        }
    }
    // Nouvelle ligne libre : tout est obligatoire.
    $n = (array)($post['nouvelle_ligne'] ?? []);
    $desc = mb_substr(trim((string)($n['description'] ?? '')), 0, 255);
    if ($desc !== '') {
        $q = lire_nombre($n['quantite'] ?? '');
        $unite = mb_substr(trim((string)($n['unite'] ?? '')), 0, 30);
        $prix = lire_nombre($n['prix'] ?? '');
        $tva = (string)($n['tva'] ?? '');
        if ($q === null || $unite === '' || $prix === null || !isset($codes[$tva])) {
            $erreurs[] = 'Ligne ajoutée : description, quantité, unité, prix et TVA sont obligatoires.';
        } else {
            $total = total_ligne($q, $prix, 0);
            inserer('travaux_lignes', ['travail_id' => $travailId, 'ordre' => 1000, 'origine' => 'libre', 'description' => $desc, 'quantite' => round($q, 2), 'unite' => $unite,
                'prix_calcule' => null, 'prix_unitaire' => round($prix, 4), 'remise' => 0, 'total_calcule' => $total, 'total_ht' => $total, 'tva_code' => $tva]);
            noter_historique('travail', $travailId, 'modification', 'Ligne', null, "$desc : " . montant($q) . " $unite × " . montant($prix));
        }
    }
    return $erreurs;
}
