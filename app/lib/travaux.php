<?php
// Fiche 7 : travaux encodés sur le mobile (réception, contrôle, listes pour le téléphone).
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/parcelles.php';
require_once MIA_RACINE . '/app/lib/tracteurs.php';
require_once MIA_RACINE . '/app/lib/outils_lib.php';
require_once MIA_RACINE . '/app/lib/produits.php';
require_once MIA_RACINE . '/app/lib/facturation.php';

const PHOTOS_MAX = 5;
const PHOTO_TAILLE_MAX = 8 * 1024 * 1024;
const ARRETS = ['pause' => 'Pause', 'panne' => 'Panne', 'attente' => 'Attente', 'deplacement' => 'Déplacement', 'entretien' => 'Entretien'];

/** Pour l'API du mobile : la personne connectée, ou une réponse 401 en JSON. */
function api_utilisateur(): array
{
    $u = moi();
    if (!$u) json(['erreur' => 'non_connecte'], 401);
    if (est_post() && ($_SERVER['HTTP_X_MIA'] ?? '') !== '1') {
        // En-tête maison : un autre site ne peut pas l'envoyer sans autorisation du navigateur.
        json(['erreur' => 'requete_refusee'], 400);
    }
    return $u;
}

function uuid_valide(?string $u): bool
{
    return is_string($u) && (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $u);
}

/** Tout ce que le téléphone garde pour travailler sans réseau. */
function listes_mobile(array $u): array
{
    $personneId = (int)$u['personne_id'];
    $clients = array_map(fn($c) => ['id' => (int)$c['id'], 'nom' => $c['nom'], 'localite' => $c['localite'], 'nouveau' => (bool)$c['nouveau']],
        lignes('SELECT id, nom, localite, nouveau FROM clients WHERE archive_le IS NULL ORDER BY nom'));
    $recents = array_map('intval', array_column(lignes(
        'SELECT client_id FROM travaux WHERE ouvrier_id = ? AND client_id IS NOT NULL AND archive_le IS NULL GROUP BY client_id ORDER BY MAX(date_debut) DESC LIMIT 8',
        [$personneId]), 'client_id'));

    $parcelles = [];
    foreach (lignes('SELECT pa.id, pa.client_id, pa.nom, pa.surface_ha, pa.nouveau, tc.nom AS culture, tc.id AS culture_id
                     FROM parcelles pa
                     LEFT JOIN assolements a ON a.id = ' . sql_culture_a_date('pa.id') . '
                     LEFT JOIN types_cultures tc ON tc.id = a.type_culture_id
                     WHERE pa.archive_le IS NULL ORDER BY pa.nom') as $p) {
        $parcelles[] = ['id' => (int)$p['id'], 'client_id' => (int)$p['client_id'], 'nom' => $p['nom'], 'surface_ha' => (float)$p['surface_ha'],
            'nouveau' => (bool)$p['nouveau'], 'culture' => $p['culture'], 'culture_id' => $p['culture_id'] ? (int)$p['culture_id'] : null];
    }

    $tracteurs = array_map(fn($t) => ['id' => (int)$t['id'], 'nom' => $t['nom'], 'atelier' => $t['etat'] === 'atelier',
        'outil_habituel_id' => $t['outil_habituel_id'] ? (int)$t['outil_habituel_id'] : null, 'recent' => !empty($t['recent'])],
        tracteurs_pour_chauffeur($personneId));

    $outils = [];
    foreach (lignes('SELECT id FROM outils WHERE archive_le IS NULL ORDER BY nom') as $o) {
        $outils[] = outil_pour_formulaire((int)$o['id']);
    }

    // Dernière valeur de chaque liste d'options, par client (12 derniers mois).
    $optionsRecentes = [];
    foreach (lignes('SELECT t.client_id, o.liste_id, o.valeur_id FROM travaux_options o JOIN travaux t ON t.id = o.travail_id
                     WHERE t.client_id IS NOT NULL AND o.valeur_id IS NOT NULL AND t.archive_le IS NULL AND t.date_debut >= ?
                     ORDER BY t.date_debut', [date('Y-m-d', strtotime('-12 months'))]) as $r) {
        $optionsRecentes[$r['client_id']][$r['liste_id']] = (int)$r['valeur_id'];
    }

    $envoyes = array_map(fn($t) => [
        'type' => 'travail', 'uuid' => $t['uuid'], 'client' => $t['client_nom'], 'outil' => $t['outil_nom'], 'date_debut' => $t['date_debut'],
        'date_fin' => $t['date_fin'], 'statut' => $t['statut'], 'envoye_le' => $t['envoye_le'],
    ], lignes('SELECT t.uuid, t.date_debut, t.date_fin, t.statut, t.envoye_le, c.nom AS client_nom, o.nom AS outil_nom
               FROM travaux t LEFT JOIN clients c ON c.id = t.client_id LEFT JOIN outils o ON o.id = t.outil_id
               WHERE t.ouvrier_id = ? AND t.source = \'mobile\' AND t.envoye_le >= ? AND t.archive_le IS NULL
               ORDER BY t.envoye_le DESC LIMIT 100', [$personneId, date('Y-m-d H:i:s', strtotime('-7 days'))]));

    // Fiche 10 : les prestations envoyées rejoignent la même liste.
    if (table_existe('releves')) {
        require_once MIA_RACINE . '/app/lib/releves.php';
        $envoyes = array_merge($envoyes, releves_envoyes($personneId));
        usort($envoyes, fn($a, $b) => strcmp((string)$b['envoye_le'], (string)$a['envoye_le']));
    }

    // Fiche 11 : entretiens et pleins (types, plan, compteurs, citernes) et ce qui a été envoyé.
    $entretiens = [];
    if (table_existe('pleins')) {
        require_once MIA_RACINE . '/app/lib/entretiens.php';
        $envoyes = array_merge($envoyes, entretiens_pleins_envoyes($personneId));
        usort($envoyes, fn($a, $b) => strcmp((string)$b['envoye_le'], (string)$a['envoye_le']));
        $entretiens = listes_mobile_entretiens($personneId);
    }
    // Fiche 12 : devis préparés par ce chauffeur.
    if (table_existe('devis') && !empty($u['peut_devis'])) {
        require_once MIA_RACINE . '/app/lib/devis.php';
        $envoyes = array_merge($envoyes, devis_envoyes($personneId));
        usort($envoyes, fn($a, $b) => strcmp((string)$b['envoye_le'], (string)$a['envoye_le']));
    }

    return [
        'genere_le' => date('c'),
        'moi' => ['prenom' => $u['prenom'], 'peut_devis' => (bool)$u['peut_devis']],
        'clients' => $clients, 'clients_recents' => $recents, 'parcelles' => $parcelles,
        'tracteurs' => $tracteurs, 'outils' => $outils, 'produits' => produits_pour_mobile(),
        'options_recentes' => (object)$optionsRecentes, 'envoyes' => $envoyes,
        'arrets' => ARRETS,
        'charge' => charge_mobile(),
        'planning' => planning_pour_mobile($u),
    ] + $entretiens;
}

/** Lit « 2026-12-04 08:15 » ou « 2026-12-04T08:15 ». */
function lire_date_heure($v): ?string
{
    if (!is_string($v)) return null;
    $v = str_replace('T', ' ', trim($v));
    if (!preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{2}):(\d{2})(?::\d{2})?$/', $v, $m)) return null;
    if (!checkdate((int)substr($m[1], 5, 2), (int)substr($m[1], 8, 2), (int)substr($m[1], 0, 4))) return null;
    if ((int)$m[2] > 23 || (int)$m[3] > 59) return null;
    return "{$m[1]} {$m[2]}:{$m[3]}:00";
}

function minutes_positives($v): int
{
    return max(0, min(24 * 60, (int)$v));
}

function id_ou_null($v): ?int
{
    return is_numeric($v) && (int)$v > 0 ? (int)$v : null;
}

/** Retrouve un client ou une parcelle « nouveau » créé hors réseau par son numéro unique. */
function id_par_uuid(string $table, $uuid): ?int
{
    if (!uuid_valide($uuid)) return null;
    $id = valeur("SELECT id FROM $table WHERE uuid = ?", [$uuid]);
    return $id ? (int)$id : null;
}

/**
 * Contrôle avant envoi (cahier 4.5). Renvoie la liste de ce qui manque, en mots simples.
 * La même règle tourne sur le téléphone (assets/mobile.js, fonction manques).
 */
function manques_travail(array $t, ?array $outil): array
{
    $m = [];
    if (!$t['client_id']) $m[] = 'client';
    if (!$t['outil_id'] || !$outil) $m[] = 'outil';
    if (!$t['date_debut']) $m[] = 'début';
    if (!$t['date_fin']) $m[] = 'fin';
    if ($t['date_debut'] && $t['date_fin'] && $t['date_fin'] <= $t['date_debut']) $m[] = 'la fin est avant le début';
    if ($outil) {
        $valeurs = array_column($t['quantites'], 'valeur', 'quantite_id');
        foreach ($outil['quantites'] as $q) {
            if ($q['obligatoire'] && (!isset($valeurs[$q['id']]) || $valeurs[$q['id']] === null || $valeurs[$q['id']] <= 0)) $m[] = 'quantité ' . $q['unite'];
        }
        $choix = array_column($t['options'], 'valeur_id', 'liste_id');
        foreach ($outil['listes'] as $l) {
            if ($l['obligatoire'] && empty($choix[$l['id']])) $m[] = mb_strtolower($l['libelle']);
        }
    }
    return $m;
}

/**
 * Reçoit un travail envoyé par le téléphone.
 * Renvoie ['ok' => true, 'id' => …, 'deja' => bool] ou ['ok' => false, 'manque' => […]] / ['ok' => false, 'erreur' => '…'].
 */
function recevoir_travail(array $e, array $u): array
{
    if (!uuid_valide($e['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    $deja = valeur('SELECT id FROM travaux WHERE uuid = ?', [$e['uuid']]);
    if ($deja) return ['ok' => true, 'id' => (int)$deja, 'deja' => true];   // règle 6 : pas de doublon

    $clientId = id_ou_null($e['client_id'] ?? null) ?? id_par_uuid('clients', $e['client_uuid'] ?? null);
    if ($clientId && !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$clientId])) $clientId = null;
    // Un client fusionné entre-temps : on suit la fusion.
    if ($clientId && ($vers = valeur('SELECT fusionne_dans_id FROM clients WHERE id = ?', [$clientId]))) $clientId = (int)$vers;
    $outilId = id_ou_null($e['outil_id'] ?? null);
    $outil = $outilId ? outil_pour_formulaire($outilId) : null;
    $tracteurId = id_ou_null($e['tracteur_id'] ?? null);
    if ($tracteurId && !valeur('SELECT COUNT(*) FROM tracteurs WHERE id = ?', [$tracteurId])) $tracteurId = null;

    $t = [
        'client_id' => $clientId, 'outil_id' => $outil ? $outilId : null, 'tracteur_id' => $tracteurId,
        'date_debut' => lire_date_heure($e['date_debut'] ?? null), 'date_fin' => lire_date_heure($e['date_fin'] ?? null),
        'quantites' => [], 'options' => [],
    ];
    $qParId = $outil ? array_column($outil['quantites'], null, 'id') : [];
    foreach ((array)($e['quantites'] ?? []) as $q) {
        $qid = id_ou_null($q['quantite_id'] ?? null);
        if (!$qid || !isset($qParId[$qid])) continue;
        $v = is_numeric($q['valeur'] ?? null) ? round((float)$q['valeur'], 2) : null;
        $t['quantites'][] = ['quantite_id' => $qid, 'valeur' => $v];
    }
    $lParId = $outil ? array_column($outil['listes'], null, 'id') : [];
    foreach ((array)($e['options'] ?? []) as $o) {
        $lid = id_ou_null($o['liste_id'] ?? null);
        $vid = id_ou_null($o['valeur_id'] ?? null);
        if (!$lid || !$vid || !isset($lParId[$lid])) continue;
        $val = valeur('SELECT libelle FROM outils_valeurs WHERE id = ? AND liste_id = ?', [$vid, $lid]);
        if ($val === null || $val === false) continue;
        $t['options'][] = ['liste_id' => $lid, 'valeur_id' => $vid, 'libelle' => mb_substr((string)($o['libelle'] ?? $val), 0, 60) ?: $val];
    }

    $manque = manques_travail($t, $outil);
    if ($manque) return ['ok' => false, 'manque' => $manque];

    $arrets = [];
    foreach (array_keys(ARRETS) as $k) $arrets[$k . '_min'] = minutes_positives($e[$k . '_min'] ?? 0);
    $duree = (int)round((strtotime($t['date_fin']) - strtotime($t['date_debut'])) / 60) - $arrets['pause_min'];   // règle 3
    if ($duree > 24 * 60) return ['ok' => false, 'manque' => ['heures : plus de 24 heures']];
    $compteur = fn($k) => is_numeric($e[$k] ?? null) && (float)$e[$k] >= 0 ? round((float)$e[$k], 1) : null;

    return transaction(function () use ($e, $u, $t, $outil, $arrets, $duree, $compteur, $qParId, $lParId) {
        $facture = valeur('SELECT client_facture_id FROM clients WHERE id = ?', [$t['client_id']]);
        $id = inserer('travaux', [
            'uuid' => strtolower($e['uuid']), 'statut' => 'a_valider', 'ouvrier_id' => (int)$u['personne_id'],
            'client_id' => $t['client_id'], 'client_facture_id' => $facture ? (int)$facture : null,
            'tracteur_id' => $t['tracteur_id'], 'outil_id' => $t['outil_id'],
            'date_debut' => $t['date_debut'], 'date_fin' => $t['date_fin'], 'duree_min' => max(0, $duree),
            'compteur_debut' => $compteur('compteur_debut'), 'compteur_fin' => $compteur('compteur_fin'),
            'remarque' => mb_substr(trim((string)($e['remarque'] ?? '')), 0, 5000) ?: null,
            'source' => 'mobile', 'envoye_le' => date('Y-m-d H:i:s'), 'cree_par' => (int)$u['id'], 'cree_le' => date('Y-m-d H:i:s'),
        ] + $arrets);
        // Règle 8 : on copie l'unité, le libellé, la surface et la culture tels qu'ils étaient.
        foreach ($t['quantites'] as $q) {
            $def = $qParId[$q['quantite_id']];
            $pos = (int)valeur('SELECT position FROM outils_quantites WHERE id = ?', [$q['quantite_id']]);
            inserer('travaux_quantites', ['travail_id' => $id, 'quantite_id' => $q['quantite_id'], 'position' => $pos,
                'unite' => $def['unite'], 'type' => $def['type'], 'valeur' => $q['valeur']]);
        }
        foreach ($t['options'] as $o) {
            inserer('travaux_options', ['travail_id' => $id, 'liste_id' => $o['liste_id'], 'valeur_id' => $o['valeur_id'],
                'libelle' => $o['libelle'], 'liste_libelle' => $lParId[$o['liste_id']]['libelle']]);
        }
        $vues = [];
        foreach ((array)($e['parcelles'] ?? []) as $p) {
            $pid = id_ou_null($p['parcelle_id'] ?? null) ?? id_par_uuid('parcelles', $p['parcelle_uuid'] ?? null);
            if (!$pid || isset($vues[$pid])) continue;
            $pa = ligne('SELECT id, surface_ha FROM parcelles WHERE id = ?', [$pid]);
            if (!$pa) continue;
            $vues[$pid] = true;
            $surface = is_numeric($p['surface_ha'] ?? null) && (float)$p['surface_ha'] > 0 ? (float)$p['surface_ha'] : (float)$pa['surface_ha'];
            $culture = isset($p['culture']) && is_string($p['culture']) ? mb_substr($p['culture'], 0, 80) : null;
            if ($culture === null) {
                $culture = valeur('SELECT tc.nom FROM assolements_parcelles ap JOIN assolements a ON a.id = ap.assolement_id JOIN types_cultures tc ON tc.id = a.type_culture_id
                                   WHERE ap.parcelle_id = ? AND a.archive_le IS NULL AND ? BETWEEN a.debut AND a.fin ORDER BY a.debut DESC LIMIT 1', [$pid, substr($t['date_debut'], 0, 10)]) ?: null;
            }
            inserer('travaux_parcelles', ['travail_id' => $id, 'parcelle_id' => $pid, 'surface_ha' => $surface, 'culture' => $culture]);
        }
        $vus = [];
        foreach ((array)($e['produits'] ?? []) as $p) {
            $prid = id_ou_null($p['produit_id'] ?? null);
            if (!$prid || isset($vus[$prid])) continue;
            $pr = ligne('SELECT id, unite_dosage FROM produits WHERE id = ?', [$prid]);
            if (!$pr) continue;
            $vus[$prid] = true;
            $dose = is_numeric($p['dose'] ?? null) && (float)$p['dose'] >= 0 ? (float)$p['dose'] : null;
            $total = is_numeric($p['total'] ?? null) && (float)$p['total'] >= 0 ? round((float)$p['total'], 2) : null;
            inserer('travaux_produits', ['travail_id' => $id, 'produit_id' => $prid, 'dose' => $dose, 'unite_dosage' => $pr['unite_dosage'], 'total' => $total]);
        }
        noter_historique('travail', $id, 'creation', null, null, 'envoyé du mobile');
        if (id_ou_null($e['planning_id'] ?? null) && table_existe('planning')) {   // fiche 15 : travail commencé depuis le planning
            require_once MIA_RACINE . '/app/lib/planning.php';
            lier_travail_chantier($id, id_ou_null($e['planning_id']), (int)$u['personne_id']);
        }
        calculer_lignes($id);   // fiche 9 : lignes proposées dès l'arrivée
        return ['ok' => true, 'id' => $id, 'deja' => false];
    });
}

/** Client « nouveau » créé par un chauffeur (peut-être hors réseau). */
function recevoir_client_nouveau(array $d): array
{
    if (!uuid_valide($d['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    if ($id = id_par_uuid('clients', $d['uuid'])) return ['ok' => true, 'id' => $id, 'deja' => true];
    $nom = mb_substr(trim((string)($d['nom'] ?? '')), 0, 100);
    if ($nom === '') return ['ok' => false, 'erreur' => 'Le nom est obligatoire.'];
    require_once MIA_RACINE . '/app/lib/clients.php';
    $id = creer_client([
        'nom' => $nom, 'nom_facturation' => $nom,
        'localite' => mb_substr(trim((string)($d['localite'] ?? '')), 0, 100) ?: null,
        'gsm' => mb_substr(trim((string)($d['telephone'] ?? '')), 0, 30) ?: null,
        'uuid' => strtolower($d['uuid']),
    ], true);
    return ['ok' => true, 'id' => $id, 'deja' => false];
}

/** Parcelle « nouvelle » créée par un chauffeur. */
function recevoir_parcelle_nouvelle(array $d): array
{
    if (!uuid_valide($d['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    if ($id = id_par_uuid('parcelles', $d['uuid'])) return ['ok' => true, 'id' => $id, 'deja' => true];
    $clientId = id_ou_null($d['client_id'] ?? null) ?? id_par_uuid('clients', $d['client_uuid'] ?? null);
    if (!$clientId || !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$clientId])) return ['ok' => false, 'erreur' => 'client_inconnu'];
    $nom = mb_substr(trim((string)($d['nom'] ?? '')), 0, 100);
    $surface = is_numeric($d['surface_ha'] ?? null) ? (float)$d['surface_ha'] : 0;
    if ($nom === '' || $surface <= 0) return ['ok' => false, 'erreur' => 'Nom et surface obligatoires.'];
    // Nom unique chez le client (fiche 2) : on ajoute un chiffre si besoin, sans bloquer le chauffeur.
    if (nom_parcelle_pris($clientId, $nom)) $nom = nom_parcelle_libre($clientId, $nom);
    $id = creer_parcelle(['client_id' => $clientId, 'nom' => $nom, 'surface_ha' => $surface, 'uuid' => strtolower($d['uuid'])], true);
    return ['ok' => true, 'id' => $id, 'deja' => false];
}

/** Photo d'un travail déjà reçu (règle 7 : elle part après le travail). */
function recevoir_photo(string $travailUuid, string $photoUuid, ?array $f, array $u): array
{
    if (!uuid_valide($travailUuid) || !uuid_valide($photoUuid)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    $t = ligne('SELECT id, ouvrier_id FROM travaux WHERE uuid = ?', [$travailUuid]);
    if (!$t) return ['ok' => false, 'erreur' => 'travail_inconnu'];
    if ((int)$t['ouvrier_id'] !== (int)$u['personne_id']) return ['ok' => false, 'erreur' => 'Ce travail n\'est pas le vôtre.'];
    if (valeur('SELECT COUNT(*) FROM travaux_photos WHERE uuid = ?', [$photoUuid])) return ['ok' => true, 'deja' => true];
    if ((int)valeur('SELECT COUNT(*) FROM travaux_photos WHERE travail_id = ?', [$t['id']]) >= PHOTOS_MAX) return ['ok' => false, 'erreur' => 'Déjà 5 photos.'];
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) return ['ok' => false, 'erreur' => 'Photo non reçue.'];
    if ($f['size'] > PHOTO_TAILLE_MAX) return ['ok' => false, 'erreur' => 'Photo trop lourde.'];
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) return ['ok' => false, 'erreur' => 'Ce n\'est pas une photo.'];
    $chemin = 'travail/' . date('Y/m') . '/' . strtolower($photoUuid) . '.' . $ext;
    $complet = MIA_RACINE . '/fichiers/' . $chemin;
    if (!is_dir(dirname($complet)) && !mkdir(dirname($complet), 0750, true)) return ['ok' => false, 'erreur' => 'Impossible d\'enregistrer.'];
    if (!move_uploaded_file($f['tmp_name'], $complet)) return ['ok' => false, 'erreur' => 'Impossible d\'enregistrer.'];
    inserer('travaux_photos', ['travail_id' => $t['id'], 'uuid' => strtolower($photoUuid), 'chemin' => $chemin, 'prise_le' => date('Y-m-d H:i:s')]);
    return ['ok' => true, 'deja' => false];
}

/** Fiche 14 : la charge du jour pour le petit curseur de l'accueil mobile (null sans planning). */
function charge_mobile(): ?array
{
    if (!table_existe('travaux')) return null;
    require_once MIA_RACINE . '/app/lib/accueil.php';
    if (!planning_existe()) return null;
    $c = charge_jour(date('Y-m-d'));
    [$o, $r] = seuils_charge();
    return ['orange' => min(100, $o), 'rouge' => min(100, $r), 'pct' => $c['pct'], 'couleur' => $c['couleur'], 'roulent' => $c['roulent'], 'total' => $c['total']];
}

/** Fiche 15 : les chantiers des 7 prochains jours pour le téléphone. */
function planning_pour_mobile(array $u): array
{
    if (!table_existe('planning')) return [];
    require_once MIA_RACINE . '/app/lib/planning.php';
    return planning_mobile($u);
}
