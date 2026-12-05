<?php
// Fiche 13 : intelligence artificielle de Mia (dictée, Discuter avec Mia, remarques du bureau).
// Règles : Mia ne crée jamais une valeur qui n'existe pas dans les listes, ne valide jamais seule,
// et n'envoie à l'IA que ce qui sert (pas d'adresses, téléphones ni numéros de TVA).
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux.php';
require_once MIA_RACINE . '/app/lib/travaux_bureau.php';

const IA_TYPES = ['travail', 'prestation', 'entretien', 'plein', 'devis'];
const IA_DELAI_DICTEE = 8;   // secondes : au-delà, Mia passe aux mots-clés (cahier 8.2)

/* =====================================================================
   Le fournisseur (cahier 8.6) : tout l'appel à l'IA est dans cette classe.
   Changer de fournisseur ne touche que cette classe.
   Appel HTTP direct (cURL) : MIA n'utilise pas Composer chez OVH, donc pas de SDK.
   ===================================================================== */
final class FournisseurIA
{
    public static function branche(): bool
    {
        return trim((string)config('ia_cle', '')) !== '' && function_exists('curl_init');
    }

    public static function modele(): string
    {
        return (string)config('ia_modele', 'claude-opus-5-5');
    }

    /**
     * Pose une question à l'IA. $schema : réponse obligatoirement en JSON de cette forme.
     * Renvoie ['texte' => …, 'json' => …] ou null (pas de clé, trop lent, erreur). Chaque appel est noté (coût).
     */
    public static function demander(string $usage, string $systeme, array $messages, ?array $schema = null, int $delai = IA_DELAI_DICTEE, int $maxJetons = 4000, string $effort = 'low'): ?array
    {
        if (!self::branche()) return null;
        $corps = [
            'model' => self::modele(),
            'max_tokens' => $maxJetons,
            'system' => $systeme,
            'messages' => $messages,
            'output_config' => ['effort' => $effort],
        ];
        if ($schema) $corps['output_config']['format'] = ['type' => 'json_schema', 'schema' => $schema];

        $debut = microtime(true);
        $ch = curl_init((string)config('ia_url', 'https://api.anthropic.com/v1/messages'));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => $delai,
            CURLOPT_HTTPHEADER => [
                'content-type: application/json',
                'x-api-key: ' . config('ia_cle'),
                'anthropic-version: 2026-10-21',
            ],
            CURLOPT_POSTFIELDS => json_encode($corps, JSON_UNESCAPED_UNICODE),
        ]);
        $brut = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreurCurl = curl_error($ch);
        curl_close($ch);
        $duree = (int)round((microtime(true) - $debut) * 1000);

        $r = is_string($brut) ? json_decode($brut, true) : null;
        $entree = (int)($r['usage']['input_tokens'] ?? 0) + (int)($r['usage']['cache_creation_input_tokens'] ?? 0) + (int)($r['usage']['cache_read_input_tokens'] ?? 0);
        $sortie = (int)($r['usage']['output_tokens'] ?? 0);
        $erreur = null;
        if ($brut === false) $erreur = $erreurCurl ?: 'pas de réponse';
        elseif ($code !== 200) $erreur = 'HTTP ' . $code . ' ' . mb_substr((string)($r['error']['message'] ?? ''), 0, 150);
        elseif (in_array($r['stop_reason'] ?? '', ['refusal', 'max_tokens'], true)) $erreur = 'arrêt : ' . $r['stop_reason'];

        $texte = '';
        foreach ((array)($r['content'] ?? []) as $bloc) {
            if (($bloc['type'] ?? '') === 'text') $texte .= $bloc['text'];
        }
        $json = null;
        if (!$erreur && $schema) {
            $json = json_decode($texte, true);
            if (!is_array($json)) $erreur = 'réponse illisible';
        }
        self::noter($usage, $entree, $sortie, $duree, $erreur);
        return $erreur ? null : ['texte' => trim($texte), 'json' => $json];
    }

    private static function noter(string $usage, int $entree, int $sortie, int $duree, ?string $erreur): void
    {
        if (!table_existe('ia_appels')) return;
        $cout = ($entree * (float)config('ia_prix_entree', 4) + $sortie * (float)config('ia_prix_sortie', 20)) / 1000000;
        inserer('ia_appels', ['usage_ia' => $usage, 'modele' => self::modele(), 'jetons_entree' => $entree, 'jetons_sortie' => $sortie,
            'cout_estime' => round($cout, 5), 'duree_ms' => $duree, 'erreur' => $erreur ? mb_substr($erreur, 0, 250) : null,
            'utilisateur_id' => moi_id(), 'le' => date('Y-m-d H:i:s')]);
    }
}

/* =====================================================================
   Ce que Mia sait reconnaître (les listes de MIA, avec les surnoms)
   ===================================================================== */
function ia_surnoms(?string $s): array
{
    return array_values(array_filter(array_map('trim', preg_split('/[\n,;]+/', (string)$s)), fn($x) => $x !== ''));
}

/** Clé de comparaison : sans accents, sans majuscules, sans petits mots (le, la, du, chez…). */
function ia_cle(string $s): string
{
    $mots = array_filter(explode(' ', normaliser($s)), fn($m) => !in_array($m, ['le', 'la', 'les', 'l', 'du', 'de', 'des', 'd', 'au', 'aux', 'chez', 'a', 'un', 'une', 'avec', 'pour', 'parcelle', 'champ'], true));
    return implode(' ', $mots);
}

function ia_catalogue(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $c = [
        'clients' => array_map(fn($x) => ['id' => (int)$x['id'], 'nom' => $x['nom'], 'surnoms' => ia_surnoms($x['surnoms'])],
            lignes('SELECT id, nom, surnoms FROM clients WHERE archive_le IS NULL ORDER BY nom')),
        'tracteurs' => array_map(fn($x) => ['id' => (int)$x['id'], 'nom' => $x['nom'], 'surnoms' => ia_surnoms($x['surnoms'])],
            lignes('SELECT id, nom, surnoms FROM tracteurs WHERE archive_le IS NULL ORDER BY nom')),
        'outils' => [],
        'produits' => array_map(fn($x) => ['id' => (int)$x['id'], 'nom' => $x['nom'], 'surnoms' => ia_surnoms($x['surnoms'])],
            lignes('SELECT id, nom, surnoms FROM produits WHERE archive_le IS NULL AND visible_mobile = 1 ORDER BY nom')),
        'unites' => array_column(array_map(fn($x) => ['nom' => $x['nom'], 'surnoms' => ia_surnoms($x['surnoms'])], lignes('SELECT nom, surnoms FROM unites')), null, 'nom'),
        'types_entretien' => [], 'citernes' => [],
    ];
    foreach (lignes('SELECT id, nom, type_travail, surnoms FROM outils WHERE archive_le IS NULL ORDER BY nom') as $o) {
        $listes = [];
        foreach (listes_outil((int)$o['id']) as $l) {
            $listes[] = ['id' => (int)$l['id'], 'libelle' => $l['libelle'],
                'valeurs' => array_map(fn($v) => ['id' => (int)$v['id'], 'nom' => $v['libelle'], 'surnoms' => ia_surnoms($v['surnoms'])], $l['valeurs'])];
        }
        $c['outils'][] = ['id' => (int)$o['id'], 'nom' => $o['nom'], 'type_travail' => $o['type_travail'], 'surnoms' => ia_surnoms($o['surnoms']),
            'quantites' => array_map(fn($q) => ['id' => (int)$q['id'], 'unite' => $q['unite'], 'type' => $q['type']], quantites_outil((int)$o['id'])),
            'listes' => $listes];
    }
    if (table_existe('entretiens_types')) {
        $c['types_entretien'] = array_map(fn($x) => ['id' => (int)$x['id'], 'nom' => $x['nom'], 'surnoms' => []], lignes('SELECT id, nom FROM entretiens_types WHERE archive_le IS NULL ORDER BY nom'));
        $c['citernes'] = array_map(fn($x) => ['id' => (int)$x['id'], 'nom' => $x['nom'], 'surnoms' => []], lignes('SELECT id, nom FROM citernes WHERE archive_le IS NULL ORDER BY nom'));
    }
    return $c;
}

function ia_parcelles_client(int $clientId): array
{
    return array_map(fn($p) => ['id' => (int)$p['id'], 'nom' => $p['nom'], 'surnoms' => [], 'surface_ha' => (float)$p['surface_ha'], 'culture' => $p['culture']],
        lignes('SELECT pa.id, pa.nom, pa.surface_ha, tc.nom AS culture FROM parcelles pa
                LEFT JOIN assolements a ON a.id = ' . sql_culture_a_date('pa.id') . '
                LEFT JOIN types_cultures tc ON tc.id = a.type_culture_id
                WHERE pa.client_id = ? AND pa.archive_le IS NULL ORDER BY pa.nom', [$clientId]));
}

function ia_outil(?int $id): ?array
{
    foreach (ia_catalogue()['outils'] as $o) if ($o['id'] === $id) return $o;
    return null;
}

/** Un nom renvoyé par l'IA (ou tapé) → l'élément de la liste. Jamais d'invention : null si rien ne correspond. */
function ia_resoudre(?string $nom, array $liste): ?array
{
    $n = ia_cle((string)$nom);
    if ($n === '') return null;
    foreach ($liste as $x) {
        foreach (array_merge([$x['nom']], $x['surnoms'] ?? []) as $cand) if (ia_cle($cand) === $n) return $x;
    }
    // Sinon : un seul élément dont le nom contient ce qui a été dit (ou l'inverse).
    $trouves = [];
    foreach ($liste as $x) {
        foreach (array_merge([$x['nom']], $x['surnoms'] ?? []) as $cand) {
            $k = ia_cle($cand);
            if ($k !== '' && (str_contains(" $k ", " $n ") || str_contains(" $n ", " $k "))) { $trouves[$x['id']] = $x; break; }
        }
    }
    return count($trouves) === 1 ? reset($trouves) : null;
}

/** Cherche dans une phrase le nom (ou surnom) le plus long d'une liste. */
function ia_trouver_dans(string $phrase, array $liste): ?array
{
    $p = ' ' . ia_cle($phrase) . ' ';
    $meilleur = null; $long = 0;
    foreach ($liste as $x) {
        foreach (array_merge([$x['nom']], $x['surnoms'] ?? []) as $cand) {
            $k = ia_cle($cand);
            if ($k !== '' && mb_strlen($k) > $long && str_contains($p, " $k ")) { $meilleur = $x; $long = mb_strlen($k); }
        }
    }
    if ($meilleur) return $meilleur;
    // « le Fendt » : le premier mot du nom suffit s'il n'appartient qu'à un seul élément.
    $parPremier = [];
    foreach ($liste as $x) {
        $premier = explode(' ', ia_cle($x['nom']))[0];
        if (mb_strlen($premier) >= 3 && !ctype_digit($premier)) $parPremier[$premier][] = $x;
    }
    foreach ($parPremier as $mot => $xs) if (count($xs) === 1 && str_contains($p, " $mot ")) return $xs[0];
    return null;
}

/* =====================================================================
   Nombres et durées dits à voix haute (« huit vingt », « septante », « une heure et quart »)
   ===================================================================== */
function ia_texte_chiffres(string $texte): string
{
    $t = preg_replace('/(\d)\s*[,.]\s*(\d)/u', '$1 virgule $2', $texte);
    $t = preg_replace('/(\d{1,2})\s*h\s*(\d{2})\b/iu', '$1 heures $2', $t);
    $t = preg_replace('/(\d{1,2})\s*h\b/iu', '$1 heures', $t);
    $t = normaliser(str_replace(["'", '’', '-'], ' ', $t));
    $unites = ['zero' => 0, 'un' => 1, 'une' => 1, 'deux' => 2, 'trois' => 3, 'quatre' => 4, 'cinq' => 5, 'six' => 6, 'sept' => 7, 'huit' => 8, 'neuf' => 9,
        'dix' => 10, 'onze' => 11, 'douze' => 12, 'treize' => 13, 'quatorze' => 14, 'quinze' => 15, 'seize' => 16];
    $dizaines = ['vingt' => 20, 'trente' => 30, 'quarante' => 40, 'cinquante' => 50, 'soixante' => 60, 'septante' => 70, 'huitante' => 80, 'octante' => 80, 'nonante' => 90];
    $mots = explode(' ', $t);
    $res = []; $n = null;
    $vider = function () use (&$res, &$n) { if ($n !== null) { $res[] = (string)$n; $n = null; } };
    for ($i = 0; $i < count($mots); $i++) {
        $m = $mots[$i];
        if ($m === 'quatre' && ($mots[$i + 1] ?? '') === 'vingt') { $vider(); $n = 80; $i++; continue; }
        if (isset($dizaines[$m])) {
            if ($n !== null && $n < 10 && $m === 'vingt') { $vider(); }   // « huit vingt » = 8 puis 20 (8,20)
            elseif ($n !== null && $n % 100 === 0 && $n >= 100) { $n += $dizaines[$m]; continue; }
            else $vider();
            $n = $dizaines[$m]; continue;
        }
        if ($m === 'cent' || $m === 'cents') { $n = ($n ?: 1) * 100; continue; }
        if ($m === 'mille') { $n = ($n ?: 1) * 1000; continue; }
        if ($m === 'et' && $n !== null && $n % 10 === 0 && in_array($mots[$i + 1] ?? '', ['un', 'une', 'onze'], true)) continue;
        if (isset($unites[$m])) {
            if ($n !== null && ($n % 10 === 0 && $n >= 20 && $n % 100 !== 0 && ($n % 100 >= 20)) && $unites[$m] < 10) { $n += $unites[$m]; continue; }
            if ($n !== null && in_array($n % 100, [60, 80], true) && $unites[$m] < 20) { $n += $unites[$m]; continue; }
            if ($n !== null && $n >= 100 && $n % 100 === 0) { $n += $unites[$m]; continue; }
            $vider(); $n = $unites[$m]; continue;
        }
        $vider();
        $res[] = $m;
    }
    $vider();
    $t = ' ' . implode(' ', $res) . ' ';
    $t = preg_replace('/ (\d+) virgule (\d+) /', ' $1.$2 ', $t);
    $t = preg_replace('/ (\d+) virgule (\d+) /', ' $1.$2 ', $t);
    return trim($t);
}

/** « 1 heures et quart », « 45 minutes », « demi heure », « 1 heures 30 » → minutes. Cherche au début de $s. */
const IA_DUREE = '(?:(\d+) heures?(?: (et quart|et demie?|(\d{1,2})(?: minutes?)?))?|(\d+) minutes?|(?:1 )?demi heure)';
function ia_minutes(array $m, int $base = 1): int
{
    if (!empty($m[$base + 3])) return (int)$m[$base + 3];
    if (($m[$base] ?? '') === '') return 30;   // demi-heure
    $min = (int)$m[$base] * 60;
    $suite = $m[$base + 1] ?? '';
    if ($suite === 'et quart') $min += 15;
    elseif (str_starts_with($suite, 'et demi')) $min += 30;
    elseif (!empty($m[$base + 2])) $min += (int)$m[$base + 2];
    return $min;
}

/** « 7 heures et demie » → 07:30. */
function ia_heure(array $m, int $base): ?string
{
    $h = (int)$m[$base];
    $min = 0;
    $suite = $m[$base + 1] ?? '';
    if ($suite === 'et quart') $min = 15;
    elseif (str_starts_with($suite, 'et demi')) $min = 30;
    elseif ($suite === 'moins le quart') { $h--; $min = 45; }
    elseif (!empty($m[$base + 2])) $min = (int)$m[$base + 2];
    if ($h < 0 || $h > 23 || $min > 59) return null;
    return sprintf('%02d:%02d', $h, $min);
}

/* =====================================================================
   Comprendre une phrase : par l'IA si elle est branchée, sinon par mots-clés
   ===================================================================== */

/**
 * $etat : ce qui est déjà dans le formulaire (client_id, outil_id, tracteur_id, materiel).
 * Renvoie ['champs' => […], 'trouves' => [libellés], 'non_trouves' => [messages], 'source' => 'ia'|'mots_cles'].
 */
function comprendre(string $type, string $texte, array $etat = [], bool $peutDevis = false): array
{
    $texte = trim(mb_substr($texte, 0, 2000));
    if (!in_array($type, IA_TYPES, true) || $texte === '') return ['champs' => [], 'trouves' => [], 'non_trouves' => [], 'source' => 'aucune'];
    $brut = null;
    if (FournisseurIA::branche()) {
        $brut = comprendre_par_ia($type, $texte, $etat);
    }
    $source = $brut !== null ? 'ia' : 'mots_cles';
    if ($brut === null) $brut = comprendre_mots_cles($type, $texte, $etat);
    $r = resoudre_champs($type, $brut, $etat);
    $r['source'] = $source;
    return $r;
}

/** Recherche par mots-clés : surnoms, nombres, heures (secours, cahier 8.2). Renvoie des noms, comme l'IA. */
function comprendre_mots_cles(string $type, string $texte, array $etat): array
{
    $cat = ia_catalogue();
    $t = ia_texte_chiffres($texte);
    $t = preg_replace('/\b(\d+) centimetres?\b/', '$1 cm', $t);
    $r = [];

    // Heures de début et de fin.
    $heure = '(\d{1,2}) heures?(?: (et quart|et demie?|moins le quart|(\d{1,2})))?';
    if (preg_match('/\b(?:commence|debut|demarre|parti|arrive)\w* (?:a |vers |de )?' . $heure . '/', $t, $m)) { $r['debut'] = ia_heure($m, 1); $t = trim(preg_replace('/ +/', ' ', str_replace($m[0], ' ', $t))); }
    if (preg_match('/\b(?:fini|fin|termine|arrete|jusqu a|jusque|parti a)\w* (?:a |vers )?' . $heure . '/', $t, $m)) { $r['fin'] = ia_heure($m, 1); $t = trim(preg_replace('/ +/', ' ', str_replace($m[0], ' ', $t))); }

    // Arrêts : « une heure de panne », « panne d'une heure », « 30 minutes de pause ».
    $mots = ['pause' => 'pauses?', 'panne' => 'pannes?', 'attente' => 'attentes?', 'deplacement' => 'deplacements?|route', 'entretien' => 'entretiens?'];
    foreach ($mots as $k => $motif) {
        if (preg_match('/\b' . IA_DUREE . ' (?:de |d )?(?:' . $motif . ')\b/', $t, $m) || preg_match('/\b(?:' . $motif . ') (?:de |d )?' . IA_DUREE . '/', $t, $m)) {
            $r['arrets'][] = ['type' => $k, 'minutes' => ia_minutes($m)];
            $t = trim(preg_replace('/ +/', ' ', str_replace($m[0], ' ', $t)));
        }
    }

    if ($type === 'travail' || $type === 'devis') {
        if (($c = ia_trouver_dans($t, $cat['clients']))) $r['client'] = $c['nom'];
    }
    if ($type === 'travail' || $type === 'plein') {
        if (($x = ia_trouver_dans($t, $cat['tracteurs']))) $r['tracteur'] = $x['nom'];
    }
    if ($type === 'travail') {
        $o = ia_trouver_dans($t, $cat['outils']);
        if ($o) $r['outil'] = $o['nom'];
        $o = $o ?: ia_outil($etat['outil_id'] ?? null);
        $clientId = isset($r['client']) ? (ia_resoudre($r['client'], $cat['clients'])['id'] ?? null) : ($etat['client_id'] ?? null);
        if ($clientId) {
            foreach (ia_parcelles_client((int)$clientId) as $p) {
                $k = ia_cle($p['nom']);
                if ($k !== '' && str_contains(' ' . ia_cle($t) . ' ', " $k ")) $r['parcelles'][] = $p['nom'];
            }
        }
        if ($o) {
            foreach ($o['quantites'] as $q) {
                $u = $cat['unites'][$q['unite']] ?? ['nom' => $q['unite'], 'surnoms' => []];
                $noms = array_merge([$u['nom']], $u['surnoms'], $q['type'] === 'surface' ? ['ha', 'hectare', 'hectares'] : [], $q['type'] === 'duree' ? ['h', 'heure', 'heures'] : []);
                foreach ($noms as $nom) {
                    $nu = preg_quote(normaliser($nom), '/');
                    if ($nu === '') continue;
                    if (preg_match('/\b(\d+(?:\.\d+)?) ' . $nu . '\b(?: (\d{1,2})\b(?! ' . IA_DUREE_SUITE . '))?/', $t, $m)) {
                        $v = (float)$m[1];
                        if (isset($m[2]) && $m[2] !== '' && !str_contains($m[1], '.')) $v += (int)$m[2] / (strlen($m[2]) === 1 ? 10 : 100);
                        $r['quantites'][] = ['unite' => $q['unite'], 'valeur' => $v];
                        $t = trim(preg_replace('/ +/', ' ', str_replace($m[0], ' ', $t)));
                        break;
                    }
                    // « 8 20 hectares » (huit vingt) = 8,20
                    if (preg_match('/\b(\d{1,3}) (\d{2}) ' . $nu . '\b/', $t, $m)) {
                        $r['quantites'][] = ['unite' => $q['unite'], 'valeur' => (float)($m[1] . '.' . $m[2])];
                        $t = trim(preg_replace('/ +/', ' ', str_replace($m[0], ' ', $t)));
                        break;
                    }
                }
            }
            foreach ($o['listes'] as $l) {
                if (($v = ia_trouver_dans($t, $l['valeurs']))) $r['options'][] = ['liste' => $l['libelle'], 'valeur' => $v['nom']];
            }
        }
        foreach ($cat['produits'] as $p) {
            $k = ia_cle($p['nom']);
            if ($k !== '' && str_contains(' ' . ia_cle($t) . ' ', " $k ")) $r['produits'][] = ['nom' => $p['nom']];
        }
    }
    if ($type === 'entretien') {
        $m1 = ia_trouver_dans($t, $cat['tracteurs']); $m2 = ia_trouver_dans($t, $cat['outils']);
        if ($m1) $r['materiel'] = $m1['nom']; elseif ($m2) $r['materiel'] = $m2['nom'];
        $te = ia_trouver_dans($t, $cat['types_entretien']);
        if (!$te) {   // « vidange » seul : le type dont le premier mot correspond, s'il est seul
            $cands = array_filter($cat['types_entretien'], fn($x) => ($p = explode(' ', ia_cle($x['nom']))[0]) !== '' && str_contains(' ' . ia_cle($t) . ' ', " $p "));
            if (count($cands) === 1) $te = reset($cands);
        }
        if ($te) $r['type_entretien'] = $te['nom'];
    }
    if ($type === 'entretien' || $type === 'plein') {
        if (preg_match('/\bcompteur (?:a |de |est a )?(\d+(?:\.\d+)?)/', $t, $m) || preg_match('/\b(\d+(?:\.\d+)?) heures? (?:au|de) compteur/', $t, $m)) $r['compteur'] = (float)$m[1];
    }
    if ($type === 'plein') {
        if (preg_match('/\b(\d+(?:\.\d+)?) (?:litres?|l)\b/', $t, $m)) $r['litres'] = (float)$m[1];
        if (($x = ia_trouver_dans($t, $cat['citernes']))) $r['citerne'] = $x['nom'];
    }
    if ($type === 'devis') {
        $r['texte_devis'] = $texte;
        if (preg_match('/\b(\d+(?:\.\d+)?) (?:euros?|eur)\b/', $t, $m)) $r['prix'] = (float)$m[1];
    }
    return $r;
}
const IA_DUREE_SUITE = '(?:minutes?|heures?)';

/** Demande à l'IA de remplir le formulaire. Renvoie des noms (comme les mots-clés) ou null. */
function comprendre_par_ia(string $type, string $texte, array $etat): ?array
{
    $cat = ia_catalogue();
    $liste = fn(array $l) => implode("\n", array_map(fn($x) => '- ' . $x['nom'] . ($x['surnoms'] ? ' (dit aussi : ' . implode(', ', $x['surnoms']) . ')' : ''), $l));
    $contexte = "Formulaire : $type. Aujourd'hui : " . date('Y-m-d H:i') . ".\n";
    $client = isset($etat['client_id']) ? array_values(array_filter($cat['clients'], fn($c) => $c['id'] === (int)$etat['client_id']))[0] ?? null : null;
    $outil = ia_outil(isset($etat['outil_id']) ? (int)$etat['outil_id'] : null);
    if ($client) $contexte .= 'Client déjà choisi : ' . $client['nom'] . "\n";
    if ($outil) $contexte .= 'Outil déjà choisi : ' . $outil['nom'] . "\n";

    if (in_array($type, ['travail', 'devis'], true)) $contexte .= "\nClients :\n" . $liste($cat['clients']) . "\n";
    if (in_array($type, ['travail', 'plein', 'entretien'], true)) $contexte .= "\nTracteurs :\n" . $liste($cat['tracteurs']) . "\n";
    if (in_array($type, ['travail', 'entretien'], true)) {
        $contexte .= "\nOutils (quantités et options) :\n";
        foreach ($cat['outils'] as $o) {
            $contexte .= '- ' . $o['nom'] . ' [' . $o['type_travail'] . ']' . ($o['surnoms'] ? ' (dit aussi : ' . implode(', ', $o['surnoms']) . ')' : '');
            if ($type === 'travail') {
                if ($o['quantites']) $contexte .= ' ; quantités en ' . implode(', ', array_column($o['quantites'], 'unite'));
                foreach ($o['listes'] as $l) $contexte .= ' ; ' . $l['libelle'] . ' : ' . implode(' / ', array_map(fn($v) => $v['nom'] . ($v['surnoms'] ? ' (' . implode(', ', $v['surnoms']) . ')' : ''), $l['valeurs']));
            }
            $contexte .= "\n";
        }
    }
    if ($type === 'travail') {
        if ($client) $contexte .= "\nParcelles de " . $client['nom'] . " :\n" . $liste(ia_parcelles_client($client['id'])) . "\n";
        $contexte .= "\nProduits :\n" . $liste($cat['produits']) . "\n";
    }
    if ($type === 'entretien') $contexte .= "\nTypes d'entretien :\n" . $liste($cat['types_entretien']) . "\n";
    if ($type === 'plein') $contexte .= "\nCiternes :\n" . $liste($cat['citernes']) . "\n";

    $systeme = "Tu es Mia, l'assistante d'Agri Minon, une entreprise de travaux agricoles en Belgique (Brabant wallon et Hainaut). "
        . "Un chauffeur dicte un élément sur son téléphone. Tu remplis seulement les champs qu'il a dits dans cette phrase.\n"
        . "Règles :\n"
        . "- Pour client, tracteur, outil, parcelles, options, produits, matériel, type d'entretien et citerne, recopie exactement un nom des listes fournies. "
        . "Si le chauffeur cite un nom absent des listes, recopie ce qu'il a dit tel quel : MIA le signalera comme « pas trouvé ». N'invente jamais.\n"
        . "- Nombres dits en belge : septante = 70, nonante = 90. « huit vingt hectares » = 8,20 ha ; « 8 hectares 20 » = 8,20 ha.\n"
        . "- Heures au format HH:MM (« sept heures et demie » = 07:30). Durées d'arrêt en minutes (« une heure et quart » = 75).\n"
        . "- Le chauffeur peut parler néerlandais : comprends-le de la même façon.\n"
        . "- remarque : seulement ce qui n'entre dans aucun autre champ (problème, information pour le bureau), en phrase courte.\n"
        . "- Un champ qui n'a pas été dit n'apparaît pas dans la réponse.\n";
    $consignes = trim((string)parametre('consignes_mia', ''));
    if ($consignes !== '') $systeme .= "\nConsignes du bureau :\n" . mb_substr($consignes, 0, 3000) . "\n";
    $exemples = ia_exemples_corrections();
    if ($exemples) $systeme .= "\nCorrections récentes faites par le bureau (apprends-en) :\n" . $exemples;

    $r = FournisseurIA::demander('dictee', $systeme, [['role' => 'user', 'content' => $contexte . "\nPhrase dictée : « " . $texte . ' »']], ia_schema($type));
    return $r['json'] ?? null;
}

/** Forme de la réponse attendue de l'IA. Un champ absent = pas dit. */
function ia_schema(string $type): array
{
    $obj = fn(array $props, array $requis = []) => ['type' => 'object', 'properties' => $props, 'required' => $requis, 'additionalProperties' => false];
    $s = ['type' => 'string']; $n = ['type' => 'number'];
    $p = ['debut' => $s, 'fin' => $s, 'remarque' => $s,
        'arrets' => ['type' => 'array', 'items' => $obj(['type' => ['type' => 'string', 'enum' => array_keys(ARRETS)], 'minutes' => ['type' => 'integer']], ['type', 'minutes'])]];
    if ($type === 'travail') $p += ['client' => $s, 'tracteur' => $s, 'outil' => $s, 'parcelles' => ['type' => 'array', 'items' => $s],
        'quantites' => ['type' => 'array', 'items' => $obj(['unite' => $s, 'valeur' => $n], ['unite', 'valeur'])],
        'options' => ['type' => 'array', 'items' => $obj(['liste' => $s, 'valeur' => $s], ['liste', 'valeur'])],
        'produits' => ['type' => 'array', 'items' => $obj(['nom' => $s, 'dose' => $n, 'total' => $n], ['nom'])]];
    if ($type === 'entretien') $p += ['materiel' => $s, 'type_entretien' => $s, 'compteur' => $n];
    if ($type === 'plein') $p += ['tracteur' => $s, 'litres' => $n, 'citerne' => $s, 'compteur' => $n];
    if ($type === 'devis') $p += ['client' => $s, 'texte_devis' => $s, 'prix' => $n];
    if ($type === 'prestation') $p += ['commentaire' => $s];
    return $obj($p);
}

/** Noms renvoyés (IA ou mots-clés) → identifiants de MIA. Ce qui n'existe pas reste vide avec un message. */
function resoudre_champs(string $type, array $b, array $etat): array
{
    $cat = ia_catalogue();
    $ch = []; $ok = []; $non = [];
    $nonTrouve = function (string $quoi, $dit) use (&$non) { if (is_string($dit) && trim($dit) !== '') $non[] = trim($dit) . ' : pas trouvé dans les ' . $quoi . ', choisir ou créer'; };

    foreach (['debut', 'fin'] as $k) {
        if (isset($b[$k]) && is_string($b[$k]) && preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($b[$k]), $m)) { $ch[$k] = sprintf('%02d:%s', (int)$m[1], $m[2]); $ok[] = ($k === 'debut' ? 'Début ' : 'Fin ') . $ch[$k]; }
    }
    foreach ((array)($b['arrets'] ?? []) as $a) {
        $k = $a['type'] ?? ''; $min = (int)($a['minutes'] ?? 0);
        $permis = $type === 'travail' ? array_keys(ARRETS) : ($type === 'prestation' ? ['pause', 'panne', 'entretien'] : []);
        if (in_array($k, $permis, true) && $min > 0 && $min <= 1440) { $ch['arrets'][$k] = (int)(round($min / 5) * 5); $ok[] = ARRETS[$k] . ' ' . duree_fr($ch['arrets'][$k]); }
    }
    if (!empty($b['remarque']) && is_string($b['remarque']) && in_array($type, ['travail', 'entretien', 'plein', 'devis'], true)) { $ch['remarque'] = mb_substr(trim($b['remarque']), 0, 1000); $ok[] = 'Remarque'; }
    if (!empty($b['commentaire']) && is_string($b['commentaire']) && $type === 'prestation') { $ch['commentaire'] = mb_substr(trim($b['commentaire']), 0, 1000); $ok[] = 'Commentaire'; }

    $clientId = isset($etat['client_id']) && $etat['client_id'] ? (int)$etat['client_id'] : null;
    if (isset($b['client']) && in_array($type, ['travail', 'devis'], true)) {
        $c = ia_resoudre($b['client'], $cat['clients']);
        if ($c) { $ch['client_id'] = $c['id']; $clientId = $c['id']; $ok[] = 'Client ' . $c['nom']; } else $nonTrouve('clients', $b['client']);
    }
    if (isset($b['tracteur']) && in_array($type, ['travail', 'plein'], true)) {
        $x = ia_resoudre($b['tracteur'], $cat['tracteurs']);
        if ($x) { $ch['tracteur_id'] = $x['id']; $ok[] = 'Tracteur ' . $x['nom']; } else $nonTrouve('tracteurs', $b['tracteur']);
    }
    if ($type === 'travail') {
        $outil = ia_outil(isset($etat['outil_id']) ? (int)$etat['outil_id'] : null);
        if (isset($b['outil'])) {
            $o = ia_resoudre($b['outil'], $cat['outils']);
            if ($o) { $ch['outil_id'] = $o['id']; $outil = $o; $ok[] = 'Outil ' . $o['nom']; } else $nonTrouve('outils', $b['outil']);
        }
        if (!empty($b['parcelles']) && $clientId) {
            $liste = ia_parcelles_client($clientId);
            foreach ((array)$b['parcelles'] as $nom) {
                $p = is_string($nom) ? ia_resoudre($nom, $liste) : null;
                if ($p) { $ch['parcelles'][$p['id']] = ['id' => $p['id'], 'nom' => $p['nom'], 'surface_ha' => $p['surface_ha'], 'culture' => $p['culture']]; }
                else $nonTrouve('parcelles du client', $nom);
            }
            if (!empty($ch['parcelles'])) { $ch['parcelles'] = array_values($ch['parcelles']); $ok[] = count($ch['parcelles']) . ' parcelle(s)'; }
        }
        if ($outil) {
            foreach ((array)($b['quantites'] ?? []) as $q) {
                $u = ia_cle((string)($q['unite'] ?? ''));
                $v = is_numeric($q['valeur'] ?? null) ? round((float)$q['valeur'], 2) : null;
                if ($v === null || $v < 0) continue;
                foreach ($outil['quantites'] as $oq) {
                    $u2 = $cat['unites'][$oq['unite']] ?? ['nom' => $oq['unite'], 'surnoms' => []];
                    $noms = array_map('ia_cle', array_merge([$u2['nom']], $u2['surnoms'], $oq['type'] === 'surface' ? ['ha', 'hectare', 'hectares'] : [], $oq['type'] === 'duree' ? ['h', 'heure', 'heures'] : []));
                    if (in_array($u, $noms, true)) { $ch['quantites'][$oq['id']] = $v; $ok[] = nombre_fr($v) . ' ' . $oq['unite']; break; }
                }
            }
            foreach ((array)($b['options'] ?? []) as $op) {
                $trouve = false;
                foreach ($outil['listes'] as $l) {
                    if (isset($op['liste']) && ia_cle((string)$op['liste']) !== ia_cle($l['libelle']) && count($outil['listes']) > 1) continue;
                    $v = ia_resoudre((string)($op['valeur'] ?? ''), $l['valeurs']);
                    if ($v) { $ch['options'][$l['id']] = $v['id']; $ok[] = $l['libelle'] . ' ' . $v['nom']; $trouve = true; break; }
                }
                if (!$trouve) $nonTrouve('options de l\'outil', $op['valeur'] ?? null);
            }
        } elseif (!empty($b['quantites']) || !empty($b['options'])) {
            $non[] = 'Quantités et options : choisir d\'abord l\'outil';
        }
        foreach ((array)($b['produits'] ?? []) as $pr) {
            $p = ia_resoudre((string)($pr['nom'] ?? ''), $cat['produits']);
            if ($p) { $ch['produits'][] = ['produit_id' => $p['id'], 'nom' => $p['nom'], 'dose' => is_numeric($pr['dose'] ?? null) ? (float)$pr['dose'] : null, 'total' => is_numeric($pr['total'] ?? null) ? (float)$pr['total'] : null]; $ok[] = $p['nom']; }
            else $nonTrouve('produits', $pr['nom'] ?? null);
        }
    }
    if ($type === 'entretien') {
        if (isset($b['materiel'])) {
            $tr = ia_resoudre($b['materiel'], $cat['tracteurs']); $o = $tr ? null : ia_resoudre($b['materiel'], $cat['outils']);
            if ($tr) { $ch['materiel'] = 'tracteur:' . $tr['id']; $ok[] = $tr['nom']; } elseif ($o) { $ch['materiel'] = 'outil:' . $o['id']; $ok[] = $o['nom']; } else $nonTrouve('tracteurs et outils', $b['materiel']);
        }
        if (isset($b['type_entretien'])) {
            $te = ia_resoudre($b['type_entretien'], $cat['types_entretien']);
            if ($te) { $ch['type_id'] = $te['id']; $ok[] = $te['nom']; } else $nonTrouve('types d\'entretien', $b['type_entretien']);
        }
    }
    if (in_array($type, ['entretien', 'plein'], true) && is_numeric($b['compteur'] ?? null) && $b['compteur'] >= 0) { $ch['compteur'] = round((float)$b['compteur'], 1); $ok[] = 'Compteur ' . nombre_fr($ch['compteur'], 1) . ' h'; }
    if ($type === 'plein') {
        if (is_numeric($b['litres'] ?? null) && $b['litres'] > 0) { $ch['litres'] = round((float)$b['litres'], 1); $ok[] = nombre_fr($ch['litres'], 0) . ' L'; }
        if (isset($b['citerne'])) {
            $x = ia_resoudre($b['citerne'], $cat['citernes']);
            if ($x) { $ch['citerne_id'] = $x['id']; $ok[] = 'Citerne ' . $x['nom']; } else $nonTrouve('citernes', $b['citerne']);
        }
    }
    if ($type === 'devis') {
        if (!empty($b['texte_devis']) && is_string($b['texte_devis'])) { $ch['texte'] = mb_substr(trim($b['texte_devis']), 0, 5000); $ok[] = 'Travail demandé'; }
        if (is_numeric($b['prix'] ?? null) && $b['prix'] >= 0) { $ch['prix'] = round((float)$b['prix'], 2); $ok[] = nombre_fr($ch['prix']) . ' €'; }
    }
    return ['champs' => $ch, 'trouves' => $ok, 'non_trouves' => $non];
}

/* =====================================================================
   Dictées gardées avec l'élément, corrections du bureau (cahier 8.5)
   ===================================================================== */

/** Garde les phrases dictées qui arrivent avec un élément (une seule fois par élément). */
function enregistrer_dictees(string $type, string $uuid, mixed $dictees, array $u): void
{
    if (!table_existe('dictees') || !is_array($dictees) || !uuid_valide($uuid) || !in_array($type, IA_TYPES, true)) return;
    if (valeur('SELECT COUNT(*) FROM dictees WHERE element_uuid = ? AND texte IS NOT NULL', [$uuid])) return;
    foreach (array_slice($dictees, 0, 30) as $d) {
        $texte = trim(mb_substr((string)($d['texte'] ?? ''), 0, 2000));
        if ($texte === '') continue;
        $le = is_string($d['le'] ?? null) && strtotime($d['le']) ? date('Y-m-d H:i:s', strtotime($d['le'])) : null;
        inserer('dictees', ['element_type' => $type, 'element_uuid' => $uuid, 'utilisateur_id' => (int)$u['id'], 'texte' => $texte,
            'langue' => mb_substr((string)($d['langue'] ?? 'fr-BE'), 0, 10), 'source' => in_array($d['source'] ?? '', ['ia', 'mots_cles'], true) ? $d['source'] : 'aucune',
            'reponse_ia' => isset($d['champs']) ? json_encode($d['champs'], JSON_UNESCAPED_UNICODE) : null,
            'duree_ms' => isset($d['duree_ms']) ? max(0, min(600000, (int)$d['duree_ms'])) : null, 'dite_le' => $le]);
    }
}

function dictees_de(string $type, ?string $uuid): array
{
    if (!$uuid || !table_existe('dictees')) return [];
    return lignes('SELECT * FROM dictees WHERE element_type = ? AND element_uuid = ? ORDER BY COALESCE(dite_le, cree_le), id', [$type, $uuid]);
}

/** Son enregistré hors réseau (cahier 4.6). Gardé pour le bureau ; transcrit quand un service de transcription sera choisi. */
function recevoir_dictee_audio(string $type, string $elementUuid, string $audioUuid, ?array $fichier, array $u): array
{
    if (!in_array($type, IA_TYPES, true) || !uuid_valide($elementUuid) || !uuid_valide($audioUuid)) return ['ok' => false, 'erreur' => 'Données illisibles.'];
    if (!$fichier || ($fichier['error'] ?? 1) !== UPLOAD_ERR_OK) return ['ok' => false, 'erreur' => 'Son manquant.'];
    if ($fichier['size'] > 15 * 1024 * 1024) return ['ok' => false, 'erreur' => 'Son trop long.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']) ?: '';
    $ext = ['audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a', 'audio/mpeg' => 'mp3', 'audio/x-m4a' => 'm4a', 'audio/aac' => 'aac', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav'][$mime] ?? null;
    if (!$ext) return ['ok' => false, 'erreur' => 'Format de son refusé.'];
    $chemin = 'dictees/' . date('Y/m') . '/' . $audioUuid . '.' . $ext;
    if (valeur('SELECT COUNT(*) FROM dictees WHERE audio_chemin = ?', [$chemin])) return ['ok' => true, 'texte' => null, 'deja' => true];
    $dossier = MIA_RACINE . '/fichiers/' . dirname($chemin);
    if (!is_dir($dossier) && !mkdir($dossier, 0775, true)) return ['ok' => false, 'erreur' => 'Rangement impossible.'];
    if (!move_uploaded_file($fichier['tmp_name'], MIA_RACINE . '/fichiers/' . $chemin)) return ['ok' => false, 'erreur' => 'Rangement impossible.'];
    inserer('dictees', ['element_type' => $type, 'element_uuid' => $elementUuid, 'utilisateur_id' => (int)$u['id'], 'texte' => null,
        'audio_chemin' => $chemin, 'langue' => 'fr-BE', 'source' => 'aucune', 'dite_le' => date('Y-m-d H:i:s')]);
    return ['ok' => true, 'texte' => transcrire_audio(MIA_RACINE . '/fichiers/' . $chemin)];
}

/** Aucun service de transcription n'est encore choisi (l'API Claude ne lit pas le son) : le son est gardé pour le bureau. */
function transcrire_audio(string $chemin): ?string
{
    return null;
}

/** Après une correction au bureau : garde l'exemple (phrase, champ, valeur comprise, bonne valeur). */
function noter_corrections_travail(int $travailId): void
{
    if (!table_existe('ia_corrections')) return;
    $t = ligne('SELECT t.uuid, t.client_id, t.tracteur_id, t.outil_id FROM travaux t WHERE t.id = ?', [$travailId]);
    if (!$t || !$t['uuid']) return;
    $dictees = array_filter(dictees_de('travail', $t['uuid']), fn($d) => $d['reponse_ia'] && $d['source'] !== 'aucune');
    if (!$dictees) return;
    $nom = fn(string $table, $id) => $id ? (string)valeur("SELECT nom FROM $table WHERE id = ?", [$id]) : '';
    $actuels = ['client_id' => ['clients', $t['client_id']], 'tracteur_id' => ['tracteurs', $t['tracteur_id']], 'outil_id' => ['outils', $t['outil_id']]];
    $quantites = array_column(lignes('SELECT quantite_id, unite, valeur FROM travaux_quantites WHERE travail_id = ?', [$travailId]), null, 'quantite_id');
    $options = array_column(lignes('SELECT liste_id, valeur_id, libelle, liste_libelle FROM travaux_options WHERE travail_id = ?', [$travailId]), null, 'liste_id');
    foreach (array_reverse($dictees) as $d) {   // la dernière dictée qui a rempli un champ compte
        $c = json_decode((string)$d['reponse_ia'], true) ?: [];
        $paires = [];
        foreach ($actuels as $champ => [$table, $id]) {
            if (array_key_exists($champ, $c) && (int)$c[$champ] !== (int)$id) $paires[str_replace('_id', '', $champ)] = [$nom($table, $c[$champ]), $nom($table, $id)];
        }
        foreach ((array)($c['quantites'] ?? []) as $qid => $v) {
            $actuel = $quantites[$qid]['valeur'] ?? null;
            if ($actuel !== null && round((float)$actuel, 2) !== round((float)$v, 2)) $paires['quantité ' . $quantites[$qid]['unite']] = [nombre_fr($v), nombre_fr($actuel)];
        }
        foreach ((array)($c['options'] ?? []) as $lid => $vid) {
            if (isset($options[$lid]) && (int)$options[$lid]['valeur_id'] !== (int)$vid) $paires[(string)$options[$lid]['liste_libelle']] = [(string)valeur('SELECT libelle FROM outils_valeurs WHERE id = ?', [$vid]), (string)$options[$lid]['libelle']];
        }
        foreach ($paires as $champ => [$avant, $apres]) {
            if (valeur('SELECT COUNT(*) FROM ia_corrections WHERE dictee_id = ? AND champ = ? AND valeur_corrigee <=> ?', [$d['id'], $champ, $apres])) continue;
            inserer('ia_corrections', ['dictee_id' => $d['id'], 'champ' => mb_substr($champ, 0, 60), 'valeur_comprise' => mb_substr($avant, 0, 255),
                'valeur_corrigee' => mb_substr($apres, 0, 255), 'corrige_par' => moi_id(), 'corrige_le' => date('Y-m-d H:i:s')]);
        }
        break;
    }
}

function ia_exemples_corrections(int $n = 15): string
{
    if (!table_existe('ia_corrections')) return '';
    $l = lignes('SELECT d.texte, c.champ, c.valeur_comprise, c.valeur_corrigee FROM ia_corrections c JOIN dictees d ON d.id = c.dictee_id
                 WHERE c.corrige_le >= ? ORDER BY c.id DESC LIMIT ' . (int)$n, [date('Y-m-d', strtotime('-6 months'))]);
    return implode("\n", array_map(fn($x) => '- « ' . mb_substr($x['texte'], 0, 200) . ' » : ' . $x['champ'] . ' compris « ' . $x['valeur_comprise'] . ' », la bonne valeur était « ' . $x['valeur_corrigee'] . ' ».', $l));
}

/* =====================================================================
   Remarques de l'IA sur un travail (cahier 8.4). Simples contrôles, gratuits.
   Elles n'empêchent jamais de valider.
   ===================================================================== */
function controler_travail(int $id): array
{
    $t = ligne('SELECT * FROM travaux WHERE id = ?', [$id]);
    if (!$t) return [];
    $r = [];
    $quantites = lignes('SELECT * FROM travaux_quantites WHERE travail_id = ?', [$id]);
    $surface = null;
    foreach ($quantites as $q) if ($q['type'] === 'surface' && $q['valeur'] !== null) $surface = (float)$q['valeur'];
    $haParcelles = (float)valeur('SELECT COALESCE(SUM(surface_ha), 0) FROM travaux_parcelles WHERE travail_id = ?', [$id]);

    // 1. Rendement inhabituel pour cet outil (minutes par hectare).
    if ($t['outil_id'] && $surface > 0 && (int)$t['duree_min'] > 0) {
        $histo = array_map('floatval', array_column(lignes(
            "SELECT t.duree_min / q.valeur AS mph FROM travaux t JOIN travaux_quantites q ON q.travail_id = t.id AND q.type = 'surface'
             WHERE t.outil_id = ? AND t.id <> ? AND t.statut = 'valide' AND t.archive_le IS NULL AND q.valeur > 0 AND t.duree_min > 0 AND t.date_debut >= ?",
            [$t['outil_id'], $id, date('Y-m-d', strtotime('-18 months'))]), 'mph'));
        if (count($histo) >= 5) {
            sort($histo);
            $bas = $histo[(int)floor((count($histo) - 1) * 0.25)]; $haut = $histo[(int)ceil((count($histo) - 1) * 0.75)];
            $ici = (int)$t['duree_min'] / $surface;
            if ($ici > $haut * 1.5 || $ici < $bas / 1.5) {
                $r['rendement'] = round($ici) . ' min/ha, d\'habitude ' . round($bas) . ' à ' . round($haut) . ' min/ha pour cet outil.';
            }
        }
    }
    // 2. Quantité éloignée des parcelles cochées.
    if ($surface !== null && $haParcelles > 0 && abs($surface - $haParcelles) > max(0.3, $haParcelles * 0.1)) {
        $r['quantite_parcelles'] = nombre_fr($surface) . ' ha facturés, parcelles cochées : ' . nombre_fr($haParcelles) . ' ha.';
    }
    // 3. Tracteur différent de celui du planning (fiche 15).
    if ($t['planning_id'] && table_existe('planning')) {
        $pl = ligne('SELECT p.tracteur_id, tr.nom FROM planning p LEFT JOIN tracteurs tr ON tr.id = p.tracteur_id WHERE p.id = ?', [$t['planning_id']]);
        if ($pl && $pl['tracteur_id'] && (int)$pl['tracteur_id'] !== (int)$t['tracteur_id']) {
            $r['tracteur_planning'] = 'Le planning prévoyait le ' . $pl['nom'] . ', le chauffeur a encodé ' . ($t['tracteur_id'] ? 'le ' . valeur('SELECT nom FROM tracteurs WHERE id = ?', [$t['tracteur_id']]) : 'aucun tracteur') . '.';
        }
    }
    // 4. Aucun produit alors que l'outil en utilise d'habitude.
    if ($t['outil_id'] && !valeur('SELECT COUNT(*) FROM travaux_produits WHERE travail_id = ?', [$id])) {
        $derniers = array_column(lignes("SELECT id FROM travaux WHERE outil_id = ? AND id <> ? AND statut = 'valide' AND archive_le IS NULL ORDER BY date_debut DESC LIMIT 10", [$t['outil_id'], $id]), 'id');
        if (count($derniers) >= 4) {
            $avec = (int)valeur('SELECT COUNT(DISTINCT travail_id) FROM travaux_produits WHERE travail_id IN (' . implode(',', array_map('intval', $derniers)) . ')');
            if ($avec / count($derniers) >= 0.6) {
                $noms = array_column(lignes('SELECT pr.nom, COUNT(*) n FROM travaux_produits tp JOIN produits pr ON pr.id = tp.produit_id WHERE tp.travail_id IN (' . implode(',', array_map('intval', $derniers)) . ') GROUP BY pr.id ORDER BY n DESC LIMIT 3'), 'nom');
                $r['produit_absent'] = 'Aucun produit, alors que cet outil en utilise d\'habitude (' . implode(', ', $noms) . ').';
            }
        }
    }
    // 5. Chiffres ou consignes trouvés dans la remarque.
    $rem = (string)$t['remarque'];
    if ($rem !== '') {
        $trouves = [];
        if (preg_match_all('/\b\d+(?:[.,]\d+)?\s?(?:t|tonnes?|kg|€|euros?|l|litres?|ha|m3|m³|balles?|km)\b/iu', $rem, $m)) $trouves = array_merge($trouves, $m[0]);
        if (preg_match_all('/factur\w*[^.;!?\n]{0,40}/iu', $rem, $m)) $trouves = array_merge($trouves, $m[0]);
        if ($trouves) $r['remarque'] = 'Dans la remarque : ' . implode(', ', array_map(fn($x) => '« ' . trim($x) . ' »', array_slice(array_unique($trouves), 0, 4))) . '. À reporter ?';
    }
    return $r;
}

/** Met les remarques à jour (celles qui ne tiennent plus disparaissent) et renvoie celles à afficher. */
function remarques_travail(int $id, bool $recalculer = true): array
{
    if (!table_existe('ia_remarques')) return [];
    if ($recalculer) {
        $actuelles = controler_travail($id);
        foreach ($actuelles as $type => $texte) {
            requete('INSERT INTO ia_remarques (travail_id, type, texte, cree_le) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE texte = VALUES(texte)', [$id, $type, $texte]);
        }
        $garder = array_keys($actuelles);
        requete('DELETE FROM ia_remarques WHERE travail_id = ? AND ignoree_le IS NULL' . ($garder ? ' AND type NOT IN (' . implode(',', array_fill(0, count($garder), '?')) . ')' : ''), array_merge([$id], $garder));
    }
    return lignes('SELECT * FROM ia_remarques WHERE travail_id = ? AND ignoree_le IS NULL ORDER BY id', [$id]);
}

function ignorer_remarque(int $travailId, int $remarqueId): void
{
    $r = ligne('SELECT * FROM ia_remarques WHERE id = ? AND travail_id = ?', [$remarqueId, $travailId]);
    if (!$r || $r['ignoree_le']) return;
    requete('UPDATE ia_remarques SET ignoree_par = ?, ignoree_le = NOW() WHERE id = ?', [moi_id(), $remarqueId]);
    noter_historique('travail', $travailId, 'modification', 'Remarque de l\'IA ignorée', $r['texte'], null);
}

/* =====================================================================
   Discuter avec Mia (accueil du mobile et « Demander à Mia » du bureau)
   Elle lit seulement ce que les droits permettent, et ne modifie rien.
   ===================================================================== */

/** Infos que Mia peut utiliser pour cette personne : la liste « Droits de Mia » sur le mobile, les droits du bureau au bureau. */
function infos_permises(string $cote): array
{
    require_once MIA_RACINE . '/app/lib/personnel.php';
    if ($cote === 'mobile') {
        return array_keys(array_filter(array_column(lignes('SELECT info, autorise FROM droits_mia'), 'autorise', 'info')));
    }
    $map = ['entretiens' => peut('entretiens'), 'planning' => peut('travaux_planifies'), 'parcelles' => peut('parcelles'),
        'notes_outils' => peut('outils') && peut('notes'), 'stocks' => peut('produits'), 'prix' => peut('prix'), 'factures' => peut('proforma')];
    return array_keys(array_filter($map));
}

function conversation_du_jour(int $utilisateurId, string $cote, bool $creer = true): ?int
{
    $id = valeur('SELECT id FROM conversations WHERE utilisateur_id = ? AND cote = ? AND cree_le >= ? ORDER BY id DESC LIMIT 1', [$utilisateurId, $cote, date('Y-m-d')]);
    if ($id) return (int)$id;
    return $creer ? inserer('conversations', ['utilisateur_id' => $utilisateurId, 'cote' => $cote, 'cree_le' => date('Y-m-d H:i:s')]) : null;
}

function messages_conversation(?int $id): array
{
    if (!$id) return [];
    return array_map(fn($m) => ['auteur' => $m['auteur'], 'message' => $m['message'], 'le' => $m['le'],
        'formulaire' => $m['formulaire'] ? json_decode($m['formulaire'], true) : null],
        lignes('SELECT * FROM conversations_messages WHERE conversation_id = ? ORDER BY id', [$id]));
}

/** Ce que Mia sait, en texte, limité aux infos permises. */
function contexte_discussion(array $u, array $permis, string $question): string
{
    $cat = ia_catalogue();
    $c = 'Aujourd\'hui : ' . jour_fr() . ' ' . date('d/m/Y H:i') . '. Tu parles avec ' . $u['prenom'] . ".\n";
    $c .= 'Tracteurs : ' . implode(', ', array_column($cat['tracteurs'], 'nom')) . ".\n";
    $c .= 'Outils : ' . implode(', ', array_column($cat['outils'], 'nom')) . ".\n";
    // Ses propres travaux des 7 derniers jours (toujours permis : ce sont les siens).
    $siens = lignes("SELECT t.date_debut, c.nom AS client, o.nom AS outil, t.statut FROM travaux t LEFT JOIN clients c ON c.id = t.client_id LEFT JOIN outils o ON o.id = t.outil_id
                     WHERE t.ouvrier_id = ? AND t.archive_le IS NULL AND t.statut <> 'planifie' AND t.date_debut >= ? ORDER BY t.date_debut DESC LIMIT 30", [$u['personne_id'], date('Y-m-d', strtotime('-7 days'))]);
    if ($siens) $c .= "\nSes travaux des 7 derniers jours :\n" . implode("\n", array_map(fn($x) => '- ' . date_fr($x['date_debut'], true) . ' ' . $x['client'] . ' · ' . $x['outil'] . ($x['statut'] === 'valide' ? ' (validé)' : ' (à valider)'), $siens)) . "\n";

    if (in_array('entretiens', $permis, true) && table_existe('plans_entretien')) {
        require_once MIA_RACINE . '/app/lib/entretiens.php';
        $c .= "\nEntretiens prévus (plan d'entretien) :\n";
        foreach (entretiens_a_faire(false) as $p) {
            $c .= '- ' . $p['materiel_nom'] . ' · ' . $p['type_nom'] . ' : ' . $p['etat']['texte'] . ($p['etat']['couleur'] === 'rouge' ? ' (dépassé)' : '') . "\n";
        }
        foreach (lignes('SELECT nom, compteur_h FROM tracteurs WHERE archive_le IS NULL AND compteur_h IS NOT NULL ORDER BY nom') as $t) $c .= '- Compteur ' . $t['nom'] . ' : ' . nombre_fr($t['compteur_h'], 0) . " h\n";
    }
    if (in_array('notes_outils', $permis, true)) {
        $o = ia_trouver_dans($question, $cat['outils']);
        $notes = $o ? lignes("SELECT texte, cree_le FROM notes WHERE fiche = 'outil' AND fiche_id = ? AND archive_le IS NULL ORDER BY cree_le DESC LIMIT 10", [$o['id']])
            : lignes("SELECT n.texte, n.cree_le, o.nom FROM notes n JOIN outils o ON o.id = n.fiche_id WHERE n.fiche = 'outil' AND n.archive_le IS NULL ORDER BY n.cree_le DESC LIMIT 20");
        if ($notes) $c .= "\nNotes de réglage des outils :\n" . implode("\n", array_map(fn($n) => '- ' . ($n['nom'] ?? $o['nom']) . ' (' . date_fr($n['cree_le']) . ') : ' . mb_substr($n['texte'], 0, 400), $notes)) . "\n";
    }
    if (in_array('parcelles', $permis, true)) {
        $cl = ia_trouver_dans($question, $cat['clients']);
        if ($cl) $c .= "\nParcelles de " . $cl['nom'] . " :\n" . implode("\n", array_map(fn($p) => '- ' . $p['nom'] . ' : ' . nombre_fr($p['surface_ha']) . ' ha' . ($p['culture'] ? ', ' . $p['culture'] : ''), ia_parcelles_client($cl['id']))) . "\n";
    }
    if (in_array('planning', $permis, true)) $c .= "\n" . planning_en_texte($u) . "\n";
    if (in_array('stocks', $permis, true) && table_existe('stock_mouvements')) {   // fiche 16
        $st = lignes('SELECT nom, stock_actuel, unite_stock FROM produits WHERE archive_le IS NULL AND suivre_stock = 1 ORDER BY nom LIMIT 200');
        if ($st) $c .= "\nStocks actuels :\n" . implode("\n", array_map(fn($p) => '- ' . $p['nom'] . ' : ' . nombre_court((float)$p['stock_actuel'], 2) . ' ' . $p['unite_stock'], $st)) . "\n";
    }
    if (in_array('prix', $permis, true)) {
        $prix = lignes('SELECT o.nom, u.nom AS unite, q.prix_base FROM outils_quantites q JOIN outils o ON o.id = q.outil_id JOIN unites u ON u.id = q.unite_id WHERE o.archive_le IS NULL AND q.archive_le IS NULL AND q.prix_base IS NOT NULL ORDER BY o.nom');
        if ($prix) $c .= "\nPrix de base des outils (HTVA) :\n" . implode("\n", array_map(fn($p) => '- ' . $p['nom'] . ' : ' . nombre_fr($p['prix_base']) . ' € / ' . $p['unite'], $prix)) . "\n";
    }
    return $c;
}

/** Discussion sans IA : quelques réponses simples (entretiens, notes, préparer un formulaire). */
/** Fiche 15 : les chantiers des 7 prochains jours en phrases (les siens pour un chauffeur, sauf réglage « tout le planning »). */
function planning_en_texte(array $u): string
{
    if (!table_existe('planning')) return 'Pas encore de planning.';
    require_once MIA_RACINE . '/app/lib/planning.php';
    $siens = ($u['role'] ?? '') === 'chauffeur' && ($u['planning_visible'] ?? 'siens') !== 'tous';
    $l = chantiers_periode(date('Y-m-d'), date('Y-m-d', strtotime('+6 days')), $siens ? (int)$u['personne_id'] : null);
    $l = array_filter($l, fn($c) => $c['statut'] === 'prevu');
    if (!$l) return $siens ? 'Rien de prévu pour vous ces 7 prochains jours.' : 'Rien de prévu ces 7 prochains jours.';
    return "Planning des 7 prochains jours :\n" . implode("\n", array_map(fn($c) => '- ' . jour_semaine($c['date']) . ' ' . date('d/m', strtotime($c['date'])) . ' ' . substr($c['debut_prevu'], 0, 5) . '-' . substr($c['fin_prevue'], 0, 5)
        . ' : ' . $c['client_nom'] . ', ' . $c['outil_nom'] . ($c['tracteur_nom'] ? ', ' . $c['tracteur_nom'] : '') . ($siens ? '' : ' (' . $c['ouvrier_prenom'] . ')') . ($c['consignes'] ? '. Consignes : ' . mb_substr($c['consignes'], 0, 200) : ''), array_slice(array_values($l), 0, 30)));
}

function discuter_simple(string $question, array $u, array $permis, string $cote): array
{
    $cat = ia_catalogue();
    $q = ia_texte_chiffres($question);
    // « Prépare un plein de 120 litres pour le Fendt »
    if ($cote === 'mobile' && preg_match('/\b(prepare|prepares|encode|cree|creer|fais|nouveau|nouvel|nouvelle|ouvre|ajoute)\b/', $q)) {
        $type = null;
        foreach (['plein' => 'plein|gasoil|carburant|mazout', 'entretien' => 'entretien|vidange|graissage|reparation', 'prestation' => 'prestation|journee', 'devis' => 'devis', 'travail' => 'travail|chantier'] as $k => $motif) {
            if (preg_match('/\b(' . $motif . ')\b/', $q)) { $type = $k; break; }
        }
        if ($type === 'devis' && empty($u['peut_devis'])) return ['reponse' => 'Vous n\'avez pas le droit de préparer des devis. Demandez au bureau.', 'formulaire' => null];
        if ($type) {
            $r = comprendre($type, $question, [], !empty($u['peut_devis']));
            return ['reponse' => 'Voici ' . ['plein' => 'le plein', 'entretien' => 'l\'entretien', 'prestation' => 'la prestation', 'devis' => 'le devis', 'travail' => 'le travail'][$type] . ' prérempli. Vérifiez puis validez.',
                'formulaire' => ['type' => $type, 'texte' => $question] + $r];
        }
    }
    if (preg_match('/\b(vidange|entretien|graissage|filtre|filtres|pneus?|revision)\b/', $q)) {
        if (!in_array('entretiens', $permis, true)) return ['reponse' => 'Je n\'ai pas accès à cette information.', 'formulaire' => null];
        require_once MIA_RACINE . '/app/lib/entretiens.php';
        $m = ia_trouver_dans($question, $cat['tracteurs']); $mt = 'tracteur';
        if (!$m) { $m = ia_trouver_dans($question, $cat['outils']); $mt = 'outil'; }
        $plans = $m ? plans_de($mt, $m['id']) : entretiens_a_faire(true);
        if (preg_match('/\bvidange\b/', $q)) $plans = array_filter($plans, fn($p) => str_contains(normaliser($p['type_nom']), 'vidange')) ?: $plans;
        if (!$plans) return ['reponse' => $m ? 'Aucun entretien prévu pour ' . $m['nom'] . '.' : 'Rien d\'urgent dans les entretiens.', 'formulaire' => null];
        $l = array_map(fn($p) => ($p['materiel_nom'] ?? $m['nom']) . ', ' . mb_strtolower($p['type_nom']) . ' : ' . $p['etat']['texte'] . '.', array_slice(array_values($plans), 0, 6));
        return ['reponse' => implode("\n", $l), 'formulaire' => null];
    }
    if (preg_match('/\b(reglage|regle|regler|reglages|notes?)\b/', $q)) {
        if (!in_array('notes_outils', $permis, true)) return ['reponse' => 'Je n\'ai pas accès à cette information.', 'formulaire' => null];
        $o = ia_trouver_dans($question, $cat['outils']);
        if (!$o) return ['reponse' => 'Pour quel outil ?', 'formulaire' => null];
        $notes = lignes("SELECT texte, cree_le FROM notes WHERE fiche = 'outil' AND fiche_id = ? AND archive_le IS NULL ORDER BY cree_le DESC LIMIT 3", [$o['id']]);
        return ['reponse' => $notes ? implode("\n", array_map(fn($n) => date_fr($n['cree_le']) . ' : ' . $n['texte'], $notes)) : 'Aucune note de réglage pour ' . $o['nom'] . '.', 'formulaire' => null];
    }
    if (preg_match('/\bstock\b|\bil reste\b|\bcombien de\b/', $q) && table_existe('stock_mouvements')) {   // fiche 16
        if (!in_array('stocks', $permis, true)) return ['reponse' => 'Je n\'ai pas accès à cette information.', 'formulaire' => null];
        $pr = ia_trouver_dans($question, array_map(fn($p) => ['id' => (int)$p['id'], 'nom' => $p['nom'], 'surnoms' => ia_surnoms($p['surnoms'])], lignes('SELECT id, nom, surnoms FROM produits WHERE archive_le IS NULL AND suivre_stock = 1')));
        if (!$pr) return ['reponse' => 'Pour quel produit ?', 'formulaire' => null];
        $p = ligne('SELECT nom, stock_actuel, unite_stock, emplacement FROM produits WHERE id = ?', [$pr['id']]);
        return ['reponse' => 'Stock de ' . $p['nom'] . ' : ' . nombre_court((float)$p['stock_actuel'], 2) . ' ' . $p['unite_stock'] . ($p['emplacement'] ? ' (' . $p['emplacement'] . ')' : '') . '.', 'formulaire' => null];
    }
    if (preg_match('/\b(planning|demain|programme)\b/', $q)) {
        return ['reponse' => in_array('planning', $permis, true) ? planning_en_texte($u) : 'Je n\'ai pas accès à cette information.', 'formulaire' => null];
    }
    return ['reponse' => 'Je ne suis pas encore branchée à l\'intelligence artificielle. Pour l\'instant, je sais répondre sur les entretiens (« prochaine vidange du Case ? »), les notes de réglage des outils, et préparer un formulaire (« prépare un plein de 120 litres pour le Fendt »).', 'formulaire' => null];
}

/** Une question à Mia. Renvoie la réponse et, sur le mobile, éventuellement un formulaire prérempli. Rien n'est jamais validé. */
function discuter(string $question, array $u, string $cote): array
{
    $question = trim(mb_substr($question, 0, 1000));
    if ($question === '') return ['ok' => false, 'erreur' => 'Question vide.'];
    $permis = infos_permises($cote);
    $conv = conversation_du_jour((int)$u['id'], $cote);
    $avant = array_slice(messages_conversation($conv), -10);
    inserer('conversations_messages', ['conversation_id' => $conv, 'auteur' => 'utilisateur', 'message' => $question, 'le' => date('Y-m-d H:i:s')]);

    $r = null;
    if (FournisseurIA::branche()) {
        $types = $cote === 'mobile' ? array_values(array_filter(IA_TYPES, fn($x) => $x !== 'devis' || !empty($u['peut_devis']))) : [];
        $infos = array_intersect_key(INFOS_MIA, array_flip($permis));
        $systeme = "Tu es Mia, l'assistante de MIA, l'application d'Agri Minon (travaux agricoles en Belgique). Tu réponds en français simple, en phrases courtes, sans tiret cadratin. "
            . "Le chauffeur peut aussi parler néerlandais : réponds alors en néerlandais.\n"
            . "Tu ne modifies rien. Tu réponds seulement avec les informations fournies ci-dessous. "
            . "Informations permises : " . ($infos ? implode(', ', $infos) : 'aucune') . ". Pour toute autre information (et pour les adresses, téléphones, factures si non permises), réponds exactement : « Je n'ai pas accès à cette information. »\n"
            . ($types ? "Si la personne demande de préparer un élément (" . implode(', ', $types) . "), mets dans « formulaire » le type et une phrase qui décrit l'élément comme si le chauffeur le dictait ; il vérifiera et validera lui-même.\n" : "Tu ne prépares pas de formulaire ici.\n");
        $consignes = trim((string)parametre('consignes_mia', ''));
        if ($consignes !== '') $systeme .= "\nConsignes du bureau :\n" . mb_substr($consignes, 0, 3000) . "\n";
        $systeme .= "\nCe que tu sais :\n" . contexte_discussion($u, $permis, $question);
        $messages = [];
        foreach ($avant as $m) $messages[] = ['role' => $m['auteur'] === 'mia' ? 'assistant' : 'user', 'content' => $m['message']];
        $messages[] = ['role' => 'user', 'content' => $question];
        $props = ['reponse' => ['type' => 'string']];
        if ($types) $props['formulaire'] = ['type' => 'object', 'properties' => ['type' => ['type' => 'string', 'enum' => $types], 'phrase' => ['type' => 'string']], 'required' => ['type', 'phrase'], 'additionalProperties' => false];
        $ia = FournisseurIA::demander('discussion', $systeme, $messages, ['type' => 'object', 'properties' => $props, 'required' => ['reponse'], 'additionalProperties' => false], 30, 4000, 'medium');
        if ($ia) {
            $f = null;
            if ($types && !empty($ia['json']['formulaire']['type']) && in_array($ia['json']['formulaire']['type'], $types, true)) {
                $ft = $ia['json']['formulaire']['type'];
                $f = ['type' => $ft, 'texte' => (string)$ia['json']['formulaire']['phrase']] + comprendre($ft, (string)$ia['json']['formulaire']['phrase'], [], !empty($u['peut_devis']));
            }
            $r = ['reponse' => trim((string)($ia['json']['reponse'] ?? '')) ?: '…', 'formulaire' => $f, 'source' => 'ia'];
        }
    }
    if (!$r) $r = discuter_simple($question, $u, $permis, $cote) + ['source' => 'mots_cles'];
    inserer('conversations_messages', ['conversation_id' => $conv, 'auteur' => 'mia', 'message' => $r['reponse'],
        'formulaire' => $r['formulaire'] ? json_encode(['type' => $r['formulaire']['type']], JSON_UNESCAPED_UNICODE) : null, 'le' => date('Y-m-d H:i:s')]);
    return ['ok' => true] + $r;
}

/* =====================================================================
   Suivi du coût (Paramètres)
   ===================================================================== */
function couts_ia(int $mois = 6): array
{
    if (!table_existe('ia_appels')) return [];
    return lignes("SELECT DATE_FORMAT(le, '%Y-%m') AS mois, usage_ia, COUNT(*) AS appels, SUM(erreur IS NOT NULL) AS erreurs,
                          SUM(jetons_entree) AS entree, SUM(jetons_sortie) AS sortie, SUM(cout_estime) AS cout
                   FROM ia_appels WHERE le >= ? GROUP BY mois, usage_ia ORDER BY mois DESC, usage_ia",
        [date('Y-m-01', strtotime('-' . ($mois - 1) . ' months'))]);
}
