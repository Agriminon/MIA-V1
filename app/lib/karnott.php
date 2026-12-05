<?php
// Fiche 19 (A) : boîtiers Karnott. Les données Karnott proposent, elles ne remplacent jamais ce que le chauffeur a encodé.
declare(strict_types=1);

/** Les boîtiers notés sur les tracteurs (champ « Boîtier connecté ») deviennent des boîtiers connus. */
function synchroniser_boitiers(): void
{
    foreach (lignes("SELECT id, TRIM(boitier_id) AS b FROM tracteurs WHERE boitier_id IS NOT NULL AND TRIM(boitier_id) <> '' AND archive_le IS NULL") as $t) {
        requete("INSERT INTO boitiers (identifiant, materiel_type, materiel_id) VALUES (?, 'tracteur', ?) ON DUPLICATE KEY UPDATE materiel_type = 'tracteur', materiel_id = VALUES(materiel_id)", [$t['b'], $t['id']]);
    }
}

function boitiers_liste(): array
{
    return lignes("SELECT b.*, COALESCE(tr.nom, o.nom) AS materiel_nom,
                          (SELECT MAX(a.fin) FROM boitiers_activites a WHERE a.boitier_id = b.id) AS derniere_activite,
                          (SELECT CONCAT(a.position_lat, ',', a.position_lng) FROM boitiers_activites a WHERE a.boitier_id = b.id AND a.position_lat IS NOT NULL ORDER BY a.fin DESC LIMIT 1) AS position
                   FROM boitiers b LEFT JOIN tracteurs tr ON b.materiel_type = 'tracteur' AND tr.id = b.materiel_id LEFT JOIN outils o ON b.materiel_type = 'outil' AND o.id = b.materiel_id
                   WHERE b.archive_le IS NULL ORDER BY b.identifiant");
}

/** Activités du boîtier du tracteur pendant la journée du travail (pour « Karnott : 07:32 → 11:48 »). */
function karnott_travail(array $t): ?array
{
    if (!$t['tracteur_id'] || !$t['date_debut'] || !table_existe('boitiers_activites')) return null;
    $jour = substr((string)$t['date_debut'], 0, 10);
    $a = ligne("SELECT MIN(a.debut) AS debut, MAX(a.fin) AS fin, SUM(a.surface_ha) AS surface, SUM(a.distance_km) AS km, COUNT(*) AS nb
                FROM boitiers_activites a JOIN boitiers b ON b.id = a.boitier_id
                WHERE b.materiel_type = 'tracteur' AND b.materiel_id = ? AND b.archive_le IS NULL AND DATE(a.debut) = ?", [$t['tracteur_id'], $jour]);
    return $a && $a['nb'] ? $a : null;
}

/** Lit une date « 2026-12-04 07:32 », « 04/12/2026 07:32 » ou « 2026-12-04T07:32:00 ». */
function date_karnott(string $v): ?string
{
    $v = trim($v);
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'd/m/Y H:i:s', 'd/m/Y H:i'] as $f) {
        $d = DateTime::createFromFormat('!' . $f, $v);
        if ($d) return $d->format('Y-m-d H:i:s');
    }
    $ts = strtotime($v);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

/**
 * Importe un fichier d'activités (CSV, séparateur ; ou ,). Colonnes reconnues par leur titre :
 * boîtier, début, fin, distance (km), surface (ha), latitude, longitude. Renvoie [ajoutées, ignorées, erreurs].
 */
function importer_activites(string $chemin): array
{
    $contenu = (string)file_get_contents($chemin);
    $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
    $lignesTxt = preg_split('/\r\n|\r|\n/', trim($contenu));
    if (count($lignesTxt) < 2) return [0, 0, ['Le fichier est vide.']];
    $sep = substr_count($lignesTxt[0], ';') >= substr_count($lignesTxt[0], ',') ? ';' : ',';
    $titres = array_map(fn($x) => normaliser($x), str_getcsv($lignesTxt[0], $sep));
    $col = function (array $mots) use ($titres) { foreach ($titres as $i => $t) foreach ($mots as $m) if (str_contains($t, $m)) return $i; return null; };
    $c = ['boitier' => $col(['boitier', 'device', 'serial', 'karnott']), 'debut' => $col(['debut', 'start']), 'fin' => $col(['fin', 'end']),
          'km' => $col(['distance', 'km']), 'ha' => $col(['surface', 'ha', 'area']), 'lat' => $col(['lat']), 'lng' => $col(['lng', 'lon'])];
    if ($c['boitier'] === null || $c['debut'] === null || $c['fin'] === null) return [0, 0, ['Colonnes « boîtier », « début » et « fin » introuvables dans la première ligne.']];
    $ajout = 0; $ignore = 0; $err = [];
    foreach (array_slice($lignesTxt, 1) as $n => $txt) {
        if (trim($txt) === '') continue;
        $l = str_getcsv($txt, $sep);
        $ident = trim((string)($l[$c['boitier']] ?? ''));
        $debut = date_karnott((string)($l[$c['debut']] ?? '')); $fin = date_karnott((string)($l[$c['fin']] ?? ''));
        if ($ident === '' || !$debut || !$fin || $fin < $debut) { if (count($err) < 10) $err[] = 'Ligne ' . ($n + 2) . ' illisible.'; continue; }
        requete('INSERT IGNORE INTO boitiers (identifiant) VALUES (?)', [$ident]);
        $bid = (int)valeur('SELECT id FROM boitiers WHERE identifiant = ?', [$ident]);
        $nb = requete('INSERT IGNORE INTO boitiers_activites (boitier_id, debut, fin, distance_km, surface_ha, position_lat, position_lng, recu_le) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())', [
            $bid, $debut, $fin, $c['km'] !== null ? lire_nombre($l[$c['km']] ?? '') : null, $c['ha'] !== null ? lire_nombre($l[$c['ha']] ?? '') : null,
            $c['lat'] !== null ? lire_nombre($l[$c['lat']] ?? '') : null, $c['lng'] !== null ? lire_nombre($l[$c['lng']] ?? '') : null])->rowCount();
        $nb ? $ajout++ : $ignore++;
    }
    noter_historique('boitiers', 0, 'import', 'activités Karnott', null, "$ajout ajoutée(s), $ignore déjà connue(s)");
    return [$ajout, $ignore, $err];
}
