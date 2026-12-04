<?php
// Fiche 19 (C) : fichier KML des parcelles pour Google My Maps (contours venant de LÉA, fiche 20).
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/parcelles.php';

const KML_MAX_PAR_FICHIER = 2000;   // limite d'éléments d'un calque Google My Maps

function parcelles_carte(?int $clientId, bool $avecContour): array
{
    $w = 'pa.archive_le IS NULL AND c.archive_le IS NULL AND pa.contour IS ' . ($avecContour ? 'NOT NULL' : 'NULL');
    $params = [];
    if ($clientId) { $w .= ' AND pa.client_id = ?'; $params[] = $clientId; }
    return lignes('SELECT pa.id, pa.nom, pa.surface_ha, pa.contour, c.id AS client_id, c.nom AS client_nom, tc.nom AS culture_nom, tc.couleur AS culture_couleur
                   FROM parcelles pa JOIN clients c ON c.id = pa.client_id
                   LEFT JOIN assolements a ON a.id = ' . sql_culture_a_date('pa.id') . ' LEFT JOIN types_cultures tc ON tc.id = a.type_culture_id
                   WHERE ' . $w . ' ORDER BY c.nom, pa.nom', $params);
}

/** Les anneaux (listes de [lng, lat]) d'un contour GeoJSON : Feature, FeatureCollection, Polygon ou MultiPolygon. */
function polygones_geojson(?string $json): array
{
    $g = json_decode((string)$json, true);
    if (!is_array($g)) return [];
    if (($g['type'] ?? '') === 'FeatureCollection') {
        $r = [];
        foreach ((array)($g['features'] ?? []) as $f) $r = array_merge($r, polygones_geojson(json_encode($f)));
        return $r;
    }
    if (($g['type'] ?? '') === 'Feature') $g = $g['geometry'] ?? [];
    return match ($g['type'] ?? '') {
        'Polygon' => [$g['coordinates'] ?? []],
        'MultiPolygon' => $g['coordinates'] ?? [],
        default => [],
    };
}

/** #RRGGBB → couleur KML aabbggrr. */
function couleur_kml(?string $hex, string $alpha): string
{
    $hex = preg_match('/^#?([0-9a-f]{6})$/i', (string)$hex, $m) ? strtolower($m[1]) : '9e9e9e';
    return $alpha . substr($hex, 4, 2) . substr($hex, 2, 2) . substr($hex, 0, 2);
}

function kml(array $parcelles, string $titre): string
{
    $x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $styles = []; $dossiers = [];
    foreach ($parcelles as $p) {
        $style = 's' . substr(md5((string)$p['culture_couleur']), 0, 6);
        $styles[$style] = '<Style id="' . $style . '"><LineStyle><color>' . couleur_kml($p['culture_couleur'], 'ff') . '</color><width>2</width></LineStyle><PolyStyle><color>' . couleur_kml($p['culture_couleur'], '80') . '</color></PolyStyle></Style>';
        $geo = '';
        foreach (polygones_geojson($p['contour']) as $anneaux) {
            $geo .= '<Polygon>';
            foreach (array_values($anneaux) as $i => $anneau) {
                $pts = implode(' ', array_map(fn($c) => (float)$c[0] . ',' . (float)$c[1] . ',0', (array)$anneau));
                $geo .= ($i === 0 ? '<outerBoundaryIs>' : '<innerBoundaryIs>') . '<LinearRing><coordinates>' . $pts . '</coordinates></LinearRing>' . ($i === 0 ? '</outerBoundaryIs>' : '</innerBoundaryIs>');
            }
            $geo .= '</Polygon>';
        }
        if ($geo === '') continue;
        $desc = 'Client : ' . $p['client_nom'] . "\nSurface : " . nombre_fr($p['surface_ha']) . ' ha' . "\nCulture : " . ($p['culture_nom'] ?? '—');
        $dossiers[$p['client_nom']][] = '<Placemark><name>' . $x($p['nom']) . '</name><description>' . $x($desc) . '</description><styleUrl>#' . $style . '</styleUrl>'
            . '<ExtendedData><Data name="Client"><value>' . $x($p['client_nom']) . '</value></Data><Data name="Surface (ha)"><value>' . $x(nombre_fr($p['surface_ha'])) . '</value></Data><Data name="Culture"><value>' . $x($p['culture_nom'] ?? '') . '</value></Data></ExtendedData>'
            . ($geo !== '' && substr_count($geo, '<Polygon>') > 1 ? '<MultiGeometry>' . $geo . '</MultiGeometry>' : $geo) . '</Placemark>';
    }
    $corps = '';
    foreach ($dossiers as $client => $pm) $corps .= '<Folder><name>' . $x($client) . '</name>' . implode('', $pm) . '</Folder>';
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<kml xmlns="http://www.opengis.net/kml/2.2"><Document><name>' . $x($titre) . '</name>' . implode('', $styles) . $corps . '</Document></kml>';
}

/** Découpe par groupes de clients de A à Z, chaque fichier sous la limite de Google My Maps. Un client n'est jamais coupé en deux. */
function groupes_carte(array $parcelles): array
{
    $parClient = [];
    foreach ($parcelles as $p) $parClient[$p['client_nom']][] = $p;
    $groupes = []; $courant = [];
    foreach ($parClient as $liste) {
        if ($courant && count($courant) + count($liste) > KML_MAX_PAR_FICHIER) { $groupes[] = $courant; $courant = []; }
        $courant = array_merge($courant, $liste);
    }
    if ($courant) $groupes[] = $courant;
    return $groupes;
}
