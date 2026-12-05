<?php
// Fiche 20 : import de l'historique LÉA.
//
// Les fichiers d'export LÉA contiennent de vraies données (téléphones, adresses, TVA).
// Ils restent sur le serveur OVH (dossier fichiers/import_lea, jamais dans le dépôt de code)
// et ne sont jamais envoyés à un service d'IA.
//
// Format attendu (le vrai format de LÉA n'est pas encore connu, voir IMPORT_LEA_FICHIERS) :
// fichiers CSV en UTF-8, séparateur « ; », première ligne = noms des colonnes.
// Chaque fichier est facultatif. On peut relancer l'import : chaque fiche garde son
// identifiant LÉA (id_lea), donc ce qui existe est mis à jour et ce qui manque est ajouté.
require_once MIA_RACINE . '/app/lib/clients.php';

const IMPORT_LEA_DOSSIER = MIA_RACINE . '/fichiers/import_lea';

/** Fichier => [table Mia, libellé, colonnes obligatoires, colonnes possibles]. Dans l'ordre de l'import. */
const IMPORT_LEA_FICHIERS = [
    'clients.csv' => ['clients', 'Clients', ['id_lea', 'nom'],
        ['numero_client', 'nom_facturation', 'rue', 'code_postal', 'localite', 'pays', 'telephone', 'gsm', 'email', 'numero_tva', 'type_tva', 'commentaire']],
    'parcelles.csv' => ['parcelles', 'Parcelles', ['id_lea', 'client_id_lea', 'nom', 'surface_ha'],
        ['numero', 'contour']],
    'assolements.csv' => ['assolements', 'Assolements', ['id_lea', 'client_id_lea', 'culture', 'debut', 'fin'],
        ['parcelles_id_lea', 'commentaire']],
    'personnel.csv' => ['personnel', 'Personnel', ['id_lea', 'prenom', 'nom'], ['fonction']],
    'tracteurs.csv' => ['tracteurs', 'Tracteurs', ['id_lea', 'nom'], ['modele', 'annee', 'genre', 'compteur_h']],
    'outils.csv' => ['outils', 'Outils', ['id_lea', 'nom'], ['type_travail', 'tva_reelle', 'tva_forfait', 'compte_compta']],
    'produits.csv' => ['produits', 'Produits', ['id_lea', 'nom', 'unite'], ['categorie', 'code', 'prix_vente', 'tva', 'facture']],
    'bons.csv' => ['travaux', 'Bons de travaux', ['id_lea', 'date_debut', 'client_id_lea'],
        ['date_fin', 'client_facture_id_lea', 'ouvrier_id_lea', 'tracteur_id_lea', 'outil_id_lea', 'statut_facturation', 'remarque', 'parcelles_id_lea']],
    'bons_lignes.csv' => ['travaux_lignes', 'Lignes des bons', ['bon_id_lea', 'description', 'quantite', 'unite'],
        ['prix_unitaire', 'remise', 'total_ht', 'tva_code', 'produit_id_lea']],
    'factures.csv' => ['factures', 'Factures', ['id_lea', 'numero', 'client_id_lea', 'date', 'total_ht'],
        ['type', 'total_tva', 'total_ttc', 'statut', 'bons_id_lea']],
];

/** Lit un CSV : liste de lignes [colonne => valeur]. Accepte « ; » ou « , », avec ou sans BOM. */
function lire_csv_lea(string $chemin): array
{
    $f = fopen($chemin, 'r');
    if (!$f) throw new RuntimeException("Impossible d'ouvrir $chemin");
    $premiere = (string)fgets($f);
    $premiere = preg_replace('/^\xEF\xBB\xBF/', '', $premiere);
    $sep = substr_count($premiere, ';') >= substr_count($premiere, ',') ? ';' : ',';
    $entetes = array_map(fn($c) => strtolower(trim($c)), str_getcsv(trim($premiere), $sep, '"', ''));
    $lignes = [];
    while (($l = fgetcsv($f, 0, $sep, '"', '')) !== false) {
        if ($l === [null] || (count($l) === 1 && trim((string)$l[0]) === '')) continue;
        $r = [];
        foreach ($entetes as $i => $nom) $r[$nom] = isset($l[$i]) ? trim((string)$l[$i]) : '';
        $lignes[] = $r;
    }
    fclose($f);
    return $lignes;
}

/** Nombre « 1.234,5 » ou « 1234.5 » → float, ou null si vide. */
function nombre_lea(?string $v): ?float
{
    $v = trim((string)$v);
    if ($v === '') return null;
    $v = str_replace([' ', "\u{a0}"], '', $v);
    if (str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v);
    return is_numeric($v) ? (float)$v : null;
}

/** Date « 31/12/2024 », « 31/12/2024 08:15 » ou « 2024-12-31 08:15:00 » → « Y-m-d H:i:s », ou null. */
function date_lea(?string $v, bool $avecHeure = true): ?string
{
    $v = trim((string)$v);
    if ($v === '') return null;
    foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
        $d = DateTime::createFromFormat('!' . $format, $v);
        if ($d && $d->format($format) === $v) return $d->format($avecHeure ? 'Y-m-d H:i:s' : 'Y-m-d');
    }
    return null;
}

/** Nom pour rapprocher : sans accents, majuscules ni espaces. */
function nom_compact(string $nom): string
{
    return str_replace(' ', '', normaliser($nom));
}

/** Liste « a, b | c » → ['a','b','c']. */
function liste_lea(?string $v): array
{
    return array_values(array_filter(array_map('trim', preg_split('/[,|]/', (string)$v)), fn($x) => $x !== ''));
}

/** Contour : GeoJSON tel quel, ou une liste de points « lat lon ; lat lon ; … » transformée en GeoJSON. */
function contour_lea(?string $v): ?string
{
    $v = trim((string)$v);
    if ($v === '') return null;
    if ($v[0] === '{') {
        $g = json_decode($v, true);
        return is_array($g) ? json_encode($g) : null;
    }
    $points = [];
    foreach (preg_split('/\s*[;|]\s*/', $v) as $p) {
        $xy = preg_split('/[\s,]+/', trim($p));
        if (count($xy) !== 2 || !is_numeric($xy[0]) || !is_numeric($xy[1])) return null;
        $points[] = [(float)$xy[1], (float)$xy[0]];
    }
    if (count($points) < 3) return null;
    if ($points[0] !== end($points)) $points[] = $points[0];
    return json_encode(['type' => 'Polygon', 'coordinates' => [$points]]);
}

/**
 * Lance l'import depuis un dossier. Renvoie l'id de l'import (table imports).
 * $journal reçoit des lignes de texte (pour le script en ligne de commande).
 */
function importer_lea(string $dossier, ?int $lancePar = null, ?callable $journal = null): int
{
    $journal ??= fn($t) => null;
    @set_time_limit(0);
    $importId = inserer('imports', ['lance_par' => $lancePar, 'debut' => date('Y-m-d H:i:s'), 'statut' => 'en_cours']);
    $imp = new ImportLea($importId, $journal);
    try {
        foreach (IMPORT_LEA_FICHIERS as $fichier => [$table, $libelle, $obligatoires, $possibles]) {
            $chemin = rtrim($dossier, '/') . '/' . $fichier;
            if (!is_file($chemin)) continue;
            $lignes = lire_csv_lea($chemin);
            $manque = array_diff($obligatoires, array_keys($lignes[0] ?? array_flip($obligatoires)));
            if ($manque) {
                $imp->rejeter($table, null, "$fichier : colonne(s) manquante(s) : " . implode(', ', $manque));
                $imp->compter($table, count($lignes), 0, 0, count($lignes));
                continue;
            }
            $journal("$libelle : " . count($lignes) . ' ligne(s)…');
            $methode = 'importer_' . $table;
            $imp->$methode($lignes);
        }
        mettre_a_jour('imports', $importId, ['fin' => date('Y-m-d H:i:s'), 'statut' => 'termine', 'resume' => json_encode($imp->resume)]);
    } catch (Throwable $e) {
        $imp->resume['erreur'] = $e->getMessage();
        mettre_a_jour('imports', $importId, ['fin' => date('Y-m-d H:i:s'), 'statut' => 'erreur', 'resume' => json_encode($imp->resume)]);
        throw $e;
    }
    if ($lancePar) noter_historique('import', $importId, 'import_lea', null, null, json_encode(array_map(fn($r) => $r['ajoutes'] ?? null, $imp->resume)));
    return $importId;
}

final class ImportLea
{
    public array $resume = [];
    /** Cache id_lea → id Mia, par table. */
    private array $ids = [];
    private ?array $unites = null;
    /** Écritures d'unités inconnues, proposées dans la table de correspondance après la boucle. */
    private array $unitesInconnues = [];
    /** Noms déjà vus (sans espaces ni accents), par table, pour les rapprochements. */
    private array $noms = [];

    public function __construct(private int $importId, private $journal) {}

    public function compter(string $table, int $dansLea, int $ajoutes, int $modifies, int $refuses): void
    {
        $this->resume[$table] = ['lea' => $dansLea, 'ajoutes' => $ajoutes, 'modifies' => $modifies, 'refuses' => $refuses];
    }

    public function rejeter(string $table, ?string $idLea, string $raison): void
    {
        inserer('imports_rejets', ['import_id' => $this->importId, 'table_nom' => $table, 'id_lea' => $idLea, 'raison' => mb_substr($raison, 0, 300)]);
    }

    /** id Mia d'une fiche par son id LÉA (un client fusionné renvoie le client gardé). */
    private function id(string $table, string $idLea): ?int
    {
        if ($idLea === '') return null;
        if (!isset($this->ids[$table])) {
            $col = $table === 'clients' ? 'COALESCE(fusionne_dans_id, id)' : 'id';
            $this->ids[$table] = [];
            foreach (lignes("SELECT id_lea, $col AS id FROM $table WHERE id_lea IS NOT NULL") as $r) $this->ids[$table][(string)$r['id_lea']] = (int)$r['id'];
        }
        return $this->ids[$table][$idLea] ?? null;
    }

    /** Ajoute ou met à jour une fiche par son id_lea. Renvoie [id, 'ajoute'|'modifie']. */
    private function enregistrer(string $table, string $idLea, array $d): array
    {
        $id = ligne("SELECT id FROM $table WHERE id_lea = ?", [$idLea])['id'] ?? null;
        if ($id) {
            mettre_a_jour($table, (int)$id, $d);
            $etat = 'modifie';
        } else {
            $id = inserer($table, $d + ['id_lea' => $idLea]);
            $etat = 'ajoute';
        }
        $this->ids[$table][$idLea] = (int)$id;
        return [(int)$id, $etat];
    }

    /** Boucle commune : appelle $fn pour chaque ligne, compte et note les refus. */
    private function chaque(string $table, array $lignes, callable $fn, string $cle = 'id_lea'): void
    {
        $n = ['ajoute' => 0, 'modifie' => 0, 'refuse' => 0];
        foreach ($lignes as $i => $l) {
            $idLea = (string)($l[$cle] ?? '');
            try {
                $etat = transaction(fn() => $fn($l, $idLea));
            } catch (ImportRefus $e) {
                $this->rejeter($table, $idLea !== '' ? $idLea : 'ligne ' . ($i + 2), $e->getMessage());
                $etat = 'refuse';
            }
            $n[$etat]++;
            if (($i + 1) % 2000 === 0) ($this->journal)('  ' . ($i + 1) . ' / ' . count($lignes));
        }
        $this->compter($table, count($lignes), $n['ajoute'], $n['modifie'], $n['refuse']);
        foreach (array_keys($this->unitesInconnues) as $u) {
            requete("INSERT IGNORE INTO imports_correspondances (type, valeur_lea, statut) VALUES ('unite', ?, 'propose')", [$u]);
        }
        $this->unitesInconnues = [];
    }

    private function exiger(bool $ok, string $raison): void
    {
        if (!$ok) throw new ImportRefus($raison);
    }

    /** Unité Mia d'une écriture LÉA : table de correspondance acceptée, puis noms et surnoms des unités. */
    private function unite(string $lea): string
    {
        if ($this->unites === null) {
            $this->unites = [];
            foreach (lignes('SELECT nom, surnoms FROM unites') as $u) {
                $this->unites['=' . normaliser($u['nom'])] = $u['nom'];
                foreach (preg_split('/\R/', (string)$u['surnoms']) as $s) if (trim($s) !== '') $this->unites['=' . normaliser($s)] ??= $u['nom'];
            }
            foreach (lignes("SELECT valeur_lea, valeur_mia FROM imports_correspondances WHERE type = 'unite' AND statut = 'accepte' AND valeur_mia IS NOT NULL") as $c) {
                $this->unites['#' . $c['valeur_lea']] = $c['valeur_mia'];
            }
        }
        $u = $this->unites['#' . $lea] ?? $this->unites['=' . normaliser($lea)] ?? null;
        if ($u === null) {
            $this->unitesInconnues[$lea] = true;
            throw new ImportRefus("unité inconnue : $lea");
        }
        return $u;
    }

    /** Propose de fusionner deux fiches dont les noms ne diffèrent que par les espaces, accents ou majuscules. */
    private function proposer_rapprochement(string $type, string $table, int $id, string $nom): void
    {
        $compact = nom_compact($nom);
        if ($compact === '') return;
        if (!isset($this->noms[$table])) {
            $this->noms[$table] = [];
            foreach (lignes("SELECT id, nom FROM $table WHERE archive_le IS NULL ORDER BY id") as $f) $this->noms[$table][nom_compact($f['nom'])] ??= $f;
        }
        $autre = $this->noms[$table][$compact] ?? null;
        if ($autre && (int)$autre['id'] !== $id) {
            requete("INSERT IGNORE INTO imports_correspondances (type, valeur_lea, valeur_mia, fiche_lea_id, fiche_mia_id, statut) VALUES (?, ?, ?, ?, ?, 'propose')",
                [$type, $nom, $autre['nom'], $id, (int)$autre['id']]);
        }
        $this->noms[$table][$compact] ??= ['id' => $id, 'nom' => $nom];
    }

    public function importer_clients(array $lignes): void
    {
        $typesTva = array_column(lignes('SELECT code FROM types_tva'), 'code');
        $this->chaque('clients', $lignes, function ($l, $idLea) use ($typesTva) {
            $this->exiger($l['nom'] !== '', 'nom vide');
            $d = ['nom' => mb_substr($l['nom'], 0, 100), 'nom_normalise' => normaliser($l['nom']),
                'nom_facturation' => mb_substr(($l['nom_facturation'] ?? '') !== '' ? $l['nom_facturation'] : $l['nom'], 0, 150)];
            foreach (['rue', 'code_postal', 'localite', 'telephone', 'gsm', 'email', 'numero_tva', 'commentaire'] as $c) {
                if (isset($l[$c])) $d[$c] = $l[$c] !== '' ? $l[$c] : null;
            }
            if (($l['pays'] ?? '') !== '') $d['pays'] = strtoupper(substr($l['pays'], 0, 2));
            if (($l['type_tva'] ?? '') !== '') {
                $t = normaliser($l['type_tva']);
                $t = ['reel' => 'reelle', 'regime normal' => 'reelle', 'normal' => 'reelle', 'cocontractant' => 'cocontractant'][$t] ?? str_replace(' ', '_', $t);
                $this->exiger(in_array($t, $typesTva, true), 'type de TVA inconnu : ' . $l['type_tva']);
                $d['type_tva'] = $t;
            }
            $existe = $this->id('clients', $idLea);
            if (!$existe) {
                $num = (int)($l['numero_client'] ?? 0);
                $d['numero_client'] = ($num > 0 && !valeur('SELECT 1 FROM clients WHERE numero_client = ?', [$num])) ? $num : prochain_numero_client();
            }
            [$id, $etat] = $this->enregistrer('clients', $idLea, $d);
            if ($etat === 'ajoute') $this->proposer_rapprochement('client', 'clients', $id, $d['nom']);
            return $etat;
        });
    }

    public function importer_parcelles(array $lignes): void
    {
        $this->chaque('parcelles', $lignes, function ($l, $idLea) {
            $client = $this->id('clients', $l['client_id_lea']);
            $this->exiger((bool)$client, 'client LÉA inconnu : ' . $l['client_id_lea']);
            $surface = nombre_lea($l['surface_ha']);
            $this->exiger($surface !== null && $surface >= 0, 'surface illisible : ' . $l['surface_ha']);
            $d = ['client_id' => $client, 'nom' => mb_substr($l['nom'] !== '' ? $l['nom'] : 'Parcelle ' . $idLea, 0, 100), 'surface_ha' => $surface,
                'numero' => ($l['numero'] ?? '') !== '' ? $l['numero'] : null];
            if (($l['contour'] ?? '') !== '') {
                $contour = contour_lea($l['contour']);
                if ($contour === null) $this->rejeter('parcelles', $idLea, 'contour illisible (parcelle importée sans contour)');
                else $d['contour'] = $contour;
            }
            return $this->enregistrer('parcelles', $idLea, $d)[1];
        });
    }

    public function importer_assolements(array $lignes): void
    {
        $this->chaque('assolements', $lignes, function ($l, $idLea) {
            $client = $this->id('clients', $l['client_id_lea']);
            $this->exiger((bool)$client, 'client LÉA inconnu : ' . $l['client_id_lea']);
            $debut = date_lea($l['debut'], false);
            $fin = date_lea($l['fin'], false);
            $this->exiger($debut && $fin && $debut <= $fin, 'dates illisibles : ' . $l['debut'] . ' → ' . $l['fin']);
            $this->exiger($l['culture'] !== '', 'culture vide');
            $culture = null;
            foreach (lignes('SELECT id, nom FROM types_cultures') as $c) if (normaliser($c['nom']) === normaliser($l['culture'])) $culture = (int)$c['id'];
            $culture ??= inserer('types_cultures', ['nom' => mb_substr($l['culture'], 0, 60)]);
            [$id, $etat] = $this->enregistrer('assolements', $idLea, ['client_id' => $client, 'type_culture_id' => $culture, 'debut' => $debut, 'fin' => $fin,
                'commentaire' => ($l['commentaire'] ?? '') !== '' ? $l['commentaire'] : null]);
            requete('DELETE FROM assolements_parcelles WHERE assolement_id = ?', [$id]);
            foreach (liste_lea($l['parcelles_id_lea'] ?? '') as $p) {
                $pid = $this->id('parcelles', $p);
                if ($pid) requete('INSERT IGNORE INTO assolements_parcelles (assolement_id, parcelle_id) VALUES (?, ?)', [$id, $pid]);
                else $this->rejeter('assolements', $idLea, "parcelle LÉA inconnue : $p (assolement importé sans elle)");
            }
            return $etat;
        });
    }

    public function importer_personnel(array $lignes): void
    {
        $this->chaque('personnel', $lignes, function ($l, $idLea) {
            $this->exiger($l['prenom'] !== '' || $l['nom'] !== '', 'nom vide');
            // Jamais en double : une personne déjà encodée dans Mia (même prénom et nom) reçoit l'id LÉA.
            if (!$this->id('personnel', $idLea)) {
                $cherche = nom_compact($l['prenom'] . ' ' . $l['nom']);
                foreach (lignes('SELECT id, prenom, nom FROM personnel WHERE id_lea IS NULL') as $p) {
                    if (nom_compact($p['prenom'] . ' ' . $p['nom']) === $cherche || nom_compact($p['nom'] . ' ' . $p['prenom']) === $cherche) {
                        mettre_a_jour('personnel', (int)$p['id'], ['id_lea' => $idLea]);
                        $this->ids['personnel'][$idLea] = (int)$p['id'];
                        return 'modifie';
                    }
                }
            }
            $d = ['prenom' => mb_substr($l['prenom'], 0, 60), 'nom' => mb_substr($l['nom'], 0, 60)];
            if (($l['fonction'] ?? '') !== '') $d['fonction'] = mb_substr($l['fonction'], 0, 60);
            if (!$this->id('personnel', $idLea)) {
                $d['initiales'] = mb_strtoupper(mb_substr($l['prenom'], 0, 1) . mb_substr($l['nom'], 0, 1));
            }
            return $this->enregistrer('personnel', $idLea, $d)[1];
        });
    }

    public function importer_tracteurs(array $lignes): void
    {
        $this->chaque('tracteurs', $lignes, function ($l, $idLea) {
            $this->exiger($l['nom'] !== '', 'nom vide');
            $d = ['nom' => mb_substr($l['nom'], 0, 60)];
            if (($l['modele'] ?? '') !== '') $d['modele'] = mb_substr($l['modele'], 0, 60);
            if (($l['annee'] ?? '') !== '' && ctype_digit($l['annee'])) $d['annee'] = (int)$l['annee'];
            if (in_array($l['genre'] ?? '', ['tracteur', 'automotrice', 'chargeur', 'camion', 'autre'], true)) $d['genre'] = $l['genre'];
            if (($c = nombre_lea($l['compteur_h'] ?? '')) !== null) $d['compteur_h'] = $c;
            return $this->enregistrer('tracteurs', $idLea, $d)[1];
        });
    }

    public function importer_outils(array $lignes): void
    {
        $this->chaque('outils', $lignes, function ($l, $idLea) {
            $this->exiger($l['nom'] !== '', 'nom vide');
            $d = ['nom' => mb_substr($l['nom'], 0, 100), 'type_travail' => mb_substr(($l['type_travail'] ?? '') !== '' ? $l['type_travail'] : $l['nom'], 0, 100)];
            foreach (['tva_reelle', 'tva_forfait'] as $c) if (($v = nombre_lea($l[$c] ?? '')) !== null) $d[$c] = $v;
            if (($l['compte_compta'] ?? '') !== '') $d['compte_compta'] = $l['compte_compta'];
            [$id, $etat] = $this->enregistrer('outils', $idLea, $d);
            if ($etat === 'ajoute') $this->proposer_rapprochement('outil', 'outils', $id, $d['nom']);
            return $etat;
        });
    }

    public function importer_produits(array $lignes): void
    {
        $this->chaque('produits', $lignes, function ($l, $idLea) {
            $this->exiger($l['nom'] !== '', 'nom vide');
            $unite = $this->unite($l['unite']);
            $cat = trim($l['categorie'] ?? '') !== '' ? $l['categorie'] : 'Divers';
            $catId = null;
            foreach (lignes('SELECT id, nom FROM produits_categories') as $c) if (normaliser($c['nom']) === normaliser($cat)) $catId = (int)$c['id'];
            $catId ??= inserer('produits_categories', ['nom' => mb_substr($cat, 0, 60)]);
            $d = ['nom' => mb_substr($l['nom'], 0, 100), 'categorie_id' => $catId, 'unite_dosage' => $unite, 'unite_stock' => $unite];
            if (($l['code'] ?? '') !== '') $d['code'] = mb_substr($l['code'], 0, 40);
            if (($v = nombre_lea($l['prix_vente'] ?? '')) !== null) $d['prix_vente'] = $v;
            if (($v = nombre_lea($l['tva'] ?? '')) !== null) $d['tva'] = $v;
            if (isset($l['facture']) && $l['facture'] !== '') $d['facture'] = in_array(normaliser($l['facture']), ['1', 'oui', 'o', 'x', 'vrai'], true) ? 1 : 0;
            if (!$this->id('produits', $idLea)) $d['suivre_stock'] = $d['facture'] ?? 1;
            return $this->enregistrer('produits', $idLea, $d)[1];
        });
    }

    /** Bons historiques : importés comme validés, avec leur statut de facturation d'origine. */
    public function importer_travaux(array $lignes): void
    {
        $statuts = ['a facturer' => 'a_facturer', 'a_facturer' => 'a_facturer', 'non facturable' => 'non_facturable', 'non_facturable' => 'non_facturable',
            'non facture' => 'a_facturer', 'facture' => 'facture', 'sur pro forma' => 'sur_pro_forma', 'sur_pro_forma' => 'sur_pro_forma', 'pro forma' => 'sur_pro_forma'];
        $this->chaque('travaux', $lignes, function ($l, $idLea) use ($statuts) {
            $debut = date_lea($l['date_debut']);
            $this->exiger((bool)$debut, 'date illisible : ' . $l['date_debut']);
            $fin = date_lea($l['date_fin'] ?? '');
            if ($fin && $fin < $debut) $fin = null;
            $client = $this->id('clients', $l['client_id_lea']);
            $this->exiger((bool)$client, 'client LÉA inconnu : ' . $l['client_id_lea']);
            $sf = normaliser($l['statut_facturation'] ?? '');
            $sf = $sf === '' ? 'a_facturer' : ($statuts[$sf] ?? null);
            $this->exiger($sf !== null, 'statut de facturation inconnu : ' . ($l['statut_facturation'] ?? ''));
            $d = ['statut' => 'valide', 'source' => 'bureau', 'client_id' => $client, 'date_debut' => $debut, 'date_fin' => $fin,
                'duree_min' => $fin ? intdiv(strtotime($fin) - strtotime($debut), 60) : null,
                'client_facture_id' => $this->id('clients', $l['client_facture_id_lea'] ?? ''),
                'remarque' => ($l['remarque'] ?? '') !== '' ? $l['remarque'] : null,
                'statut_facturation' => $sf, 'valide_le' => $fin ?? $debut, 'envoye_le' => $fin ?? $debut, 'cree_le' => $debut];
            foreach (['ouvrier_id' => 'personnel', 'tracteur_id' => 'tracteurs', 'outil_id' => 'outils'] as $col => $table) {
                $v = $l[str_replace('_id', '_id_lea', $col)] ?? '';
                $d[$col] = $this->id($table, $v);
                if ($v !== '' && !$d[$col]) $this->rejeter('travaux', $idLea, "$table LÉA inconnu : $v (bon importé sans lui)");
            }
            [$id, $etat] = $this->enregistrer('travaux', $idLea, $d);
            requete('DELETE FROM travaux_parcelles WHERE travail_id = ?', [$id]);
            foreach (liste_lea($l['parcelles_id_lea'] ?? '') as $p) {
                $pid = $this->id('parcelles', $p);
                if ($pid) requete('INSERT IGNORE INTO travaux_parcelles (travail_id, parcelle_id, surface_ha) SELECT ?, id, surface_ha FROM parcelles WHERE id = ?', [$id, $pid]);
                else $this->rejeter('travaux', $idLea, "parcelle LÉA inconnue : $p (bon importé sans elle)");
            }
            return $etat;
        });
    }

    /** Lignes des bons, prix repris tels quels (pas recalculés). Les lignes d'un bon sont remplacées à chaque import. */
    public function importer_travaux_lignes(array $lignes): void
    {
        $tva = array_column(lignes('SELECT code FROM tva_codes'), 'code');
        $vides = [];
        $ordre = [];
        $this->chaque('travaux_lignes', $lignes, function ($l, $idLea) use ($tva, &$vides, &$ordre) {
            $travail = $this->id('travaux', $idLea);
            $this->exiger((bool)$travail, 'bon LÉA inconnu : ' . $idLea);
            $unite = $this->unite($l['unite']);
            $q = nombre_lea($l['quantite']);
            $this->exiger($q !== null, 'quantité illisible : ' . $l['quantite']);
            $code = str_replace([' ', '%', ',00', '.00'], '', strtolower($l['tva_code'] ?? ''));
            $code = $code === '' ? '6' : $code;
            $this->exiger(in_array($code, $tva, true), 'code TVA inconnu : ' . ($l['tva_code'] ?? ''));
            if (!isset($vides[$travail])) {
                requete('DELETE FROM travaux_lignes WHERE travail_id = ?', [$travail]);
                $vides[$travail] = true;
            }
            $pu = nombre_lea($l['prix_unitaire'] ?? '') ?? 0.0;
            $remise = nombre_lea($l['remise'] ?? '') ?? 0.0;
            $total = nombre_lea($l['total_ht'] ?? '') ?? round($q * $pu * (1 - $remise / 100), 2);
            $produit = $this->id('produits', $l['produit_id_lea'] ?? '');
            inserer('travaux_lignes', ['travail_id' => $travail, 'ordre' => $ordre[$travail] = ($ordre[$travail] ?? 0) + 1,
                'origine' => $produit ? 'produit' : 'libre', 'produit_id' => $produit, 'description' => mb_substr($l['description'], 0, 255),
                'quantite' => $q, 'unite' => $unite, 'prix_unitaire' => $pu, 'remise' => $remise,
                'total_calcule' => $total, 'total_ht' => $total, 'tva_code' => $code]);
            return 'ajoute';
        }, 'bon_id_lea');
    }

    /** Factures LÉA : gardées pour comparer les totaux par année. */
    public function importer_factures(array $lignes): void
    {
        $annees = [];
        $this->chaque('factures', $lignes, function ($l, $idLea) use (&$annees) {
            $date = date_lea($l['date'], false);
            $this->exiger((bool)$date, 'date illisible : ' . $l['date']);
            $ht = nombre_lea($l['total_ht']);
            $this->exiger($ht !== null, 'total illisible : ' . $l['total_ht']);
            $annees[substr($date, 0, 4)] = ($annees[substr($date, 0, 4)] ?? 0) + $ht;
            $client = $this->id('clients', $l['client_id_lea']);
            $this->exiger((bool)$client, 'client LÉA inconnu : ' . $l['client_id_lea']);
            $type = str_contains(normaliser($l['type'] ?? ''), 'credit') ? 'note_credit' : 'facture_n';
            $tvaMontant = nombre_lea($l['total_tva'] ?? '') ?? 0.0;
            $statut = str_contains(normaliser($l['statut'] ?? ''), 'pay') ? 'payee' : 'envoyee';
            [$id, $etat] = $this->enregistrer('factures', $idLea, ['type' => $type, 'numero' => mb_substr($l['numero'], 0, 20), 'client_id' => $client,
                'date' => $date, 'statut' => $statut, 'total_ht' => $ht, 'total_tva' => $tvaMontant,
                'total_ttc' => nombre_lea($l['total_ttc'] ?? '') ?? $ht + $tvaMontant, 'envoyee_le' => $date . ' 00:00:00']);
            requete('DELETE FROM factures_travaux WHERE facture_id = ?', [$id]);
            foreach (liste_lea($l['bons_id_lea'] ?? '') as $b) {
                $tid = $this->id('travaux', $b);
                if ($tid) requete('INSERT IGNORE INTO factures_travaux (facture_id, travail_id) VALUES (?, ?)', [$id, $tid]);
            }
            return $etat;
        });
        ksort($annees);
        $this->resume['factures_par_annee'] = array_map(fn($v) => round($v, 2), $annees);
    }
}

final class ImportRefus extends RuntimeException {}

/** Tableau de contrôle : pour chaque type, le nombre dans LÉA (dernier import), importé dans Mia, et l'écart. */
function controle_import(?array $resume): array
{
    $r = [];
    foreach (IMPORT_LEA_FICHIERS as $fichier => [$table, $libelle]) {
        $dansMia = $table === 'travaux_lignes'
            ? (int)valeur('SELECT COUNT(*) FROM travaux_lignes tl JOIN travaux t ON t.id = tl.travail_id WHERE t.id_lea IS NOT NULL')
            : (int)valeur("SELECT COUNT(*) FROM $table WHERE id_lea IS NOT NULL");
        $s = $resume[$table] ?? null;
        $r[] = ['fichier' => $fichier, 'libelle' => $libelle, 'lea' => $s['lea'] ?? null, 'mia' => $dansMia,
            'ajoutes' => $s['ajoutes'] ?? null, 'modifies' => $s['modifies'] ?? null, 'refuses' => $s['refuses'] ?? null,
            'ecart' => $s === null ? null : $s['lea'] - $dansMia];
    }
    return $r;
}

/** Total facturé par année : LÉA (fichier du dernier import) et Mia (factures importées). */
function totaux_factures_annees(?array $resume): array
{
    $lea = $resume['factures_par_annee'] ?? [];
    $mia = [];
    foreach (lignes("SELECT YEAR(date) AS a, SUM(CASE WHEN type = 'note_credit' THEN -ABS(total_ht) ELSE total_ht END) AS t FROM factures WHERE id_lea IS NOT NULL GROUP BY YEAR(date)") as $x) $mia[(string)$x['a']] = (float)$x['t'];
    // Côté LÉA, les notes de crédit sont comptées comme dans le fichier (souvent déjà négatives).
    $annees = array_unique(array_merge(array_keys($lea), array_keys($mia)));
    sort($annees);
    return array_map(fn($a) => ['annee' => $a, 'lea' => $lea[$a] ?? null, 'mia' => $mia[$a] ?? null], $annees);
}

/** Accepter un rapprochement : client fusionné (fusionner_client), outil remplacé dans les travaux puis archivé, unité retenue. */
function accepter_correspondance(int $id, ?string $uniteMia = null): void
{
    $c = ligne('SELECT * FROM imports_correspondances WHERE id = ?', [$id]);
    if (!$c || $c['statut'] !== 'propose') return;
    transaction(function () use ($c, $uniteMia) {
        if ($c['type'] === 'unite') {
            if (!$uniteMia || !valeur('SELECT 1 FROM unites WHERE nom = ?', [$uniteMia])) throw new RuntimeException('Choisissez une unité.');
            requete('UPDATE imports_correspondances SET valeur_mia = ? WHERE id = ?', [$uniteMia, $c['id']]);
        } elseif ($c['type'] === 'client') {
            fusionner_client((int)$c['fiche_lea_id'], (int)$c['fiche_mia_id']);
        } elseif ($c['type'] === 'outil') {
            requete('UPDATE travaux SET outil_id = ? WHERE outil_id = ?', [$c['fiche_mia_id'], $c['fiche_lea_id']]);
            requete("UPDATE outils SET archive_le = NOW(), commentaire = CONCAT_WS('\n', commentaire, ?) WHERE id = ?",
                ['Fusionné avec « ' . $c['valeur_mia'] . ' » (import LÉA).', $c['fiche_lea_id']]);
            noter_historique('outil', (int)$c['fiche_lea_id'], 'fusion', 'fusionne_dans', null, (string)$c['fiche_mia_id']);
        }
        requete("UPDATE imports_correspondances SET statut = 'accepte', accepte_par = ?, accepte_le = NOW() WHERE id = ?", [moi_id(), $c['id']]);
    });
}

function refuser_correspondance(int $id): void
{
    requete("UPDATE imports_correspondances SET statut = 'refuse', accepte_par = ?, accepte_le = NOW() WHERE id = ? AND statut = 'propose'", [moi_id(), $id]);
}
