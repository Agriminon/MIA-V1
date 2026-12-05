<?php
// Fiche 12 : devis dicté par un chauffeur (ou créé au bureau), relu et complété au bureau avant d'aller au client.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/facturation.php';
require_once MIA_RACINE . '/app/lib/travaux.php';
require_once MIA_RACINE . '/app/lib/releves.php';   // noter_changements_travail_generique, jour_court

const STATUTS_DEVIS = ['recu' => 'Reçu du chauffeur', 'brouillon' => 'Brouillon', 'envoye' => 'Envoyé', 'accepte' => 'Accepté', 'refuse' => 'Refusé'];

function devis_un(int $id): ?array
{
    return ligne('SELECT d.*, c.nom AS client_nom, c.type_tva, c.localite, p.prenom AS auteur_prenom, p.nom AS auteur_nom
                  FROM devis d LEFT JOIN clients c ON c.id = d.client_id LEFT JOIN personnel p ON p.id = d.auteur_id WHERE d.id = ?', [$id]);
}

function lignes_devis(int $id): array
{
    return lignes('SELECT * FROM devis_lignes WHERE devis_id = ? ORDER BY ordre, id', [$id]);
}

function validite_devis_jours(): int
{
    return max(1, (int)(valeur("SELECT valeur FROM parametres WHERE cle = 'devis_validite_jours'") ?? 30));
}

/** D-2026-001, D-2026-002… (un compteur par année). */
function prochain_numero_devis(): string
{
    $an = date('Y');
    $dernier = valeur("SELECT MAX(CAST(SUBSTRING(numero, 8) AS UNSIGNED)) FROM devis WHERE numero LIKE ?", ["D-$an-%"]);
    return sprintf('D-%s-%03d', $an, (int)$dernier + 1);
}

/** Reçoit un devis envoyé par un chauffeur autorisé. */
function recevoir_devis(array $e, array $u): array
{
    if (empty($u['peut_devis'])) return ['ok' => false, 'erreur' => "Vous n'avez pas le droit de préparer un devis."];
    if (!uuid_valide($e['uuid'] ?? null)) return ['ok' => false, 'erreur' => 'Numéro unique manquant.'];
    $deja = valeur('SELECT id FROM devis WHERE uuid = ?', [$e['uuid']]);
    if ($deja) return ['ok' => true, 'id' => (int)$deja, 'deja' => true];
    $clientId = id_ou_null($e['client_id'] ?? null) ?? id_par_uuid('clients', $e['client_uuid'] ?? null);
    $texte = mb_substr(trim((string)($e['texte'] ?? '')), 0, 5000);
    $m = [];
    if (!$clientId || !valeur('SELECT COUNT(*) FROM clients WHERE id = ?', [$clientId])) $m[] = 'client';
    if ($texte === '') $m[] = 'travail';
    if ($m) return ['ok' => false, 'manque' => $m];
    $prix = is_numeric($e['prix_global'] ?? null) && (float)$e['prix_global'] >= 0 ? round((float)$e['prix_global'], 2) : null;
    $id = inserer('devis', [
        'uuid' => strtolower($e['uuid']), 'client_id' => $clientId, 'auteur_id' => (int)$u['personne_id'], 'source' => 'mobile',
        'texte_chauffeur' => $texte, 'prix_global' => $prix, 'remarque' => mb_substr(trim((string)($e['remarque'] ?? '')), 0, 5000) ?: null,
        'statut' => 'recu', 'date' => date('Y-m-d'), 'envoye_le' => date('Y-m-d H:i:s'), 'cree_par' => (int)$u['id'], 'cree_le' => date('Y-m-d H:i:s'),
    ]);
    noter_historique('devis', $id, 'creation', null, null, 'envoyé du mobile');
    return ['ok' => true, 'id' => $id, 'deja' => false];
}

/** Devis envoyés ces 7 derniers jours par ce chauffeur (liste « Envoyés » du mobile). */
function devis_envoyes(int $personneId): array
{
    return array_map(fn($d) => ['type' => 'devis', 'uuid' => $d['uuid'], 'client' => 'Devis ' . ($d['client_nom'] ?? ''), 'outil' => mb_strimwidth((string)$d['texte_chauffeur'], 0, 40, '…'),
        'date_debut' => substr($d['cree_le'], 0, 16), 'date_fin' => null, 'statut' => $d['statut'] === 'recu' ? 'a_valider' : 'valide', 'envoye_le' => $d['cree_le']],
        lignes("SELECT d.*, c.nom AS client_nom FROM devis d LEFT JOIN clients c ON c.id = d.client_id
                WHERE d.auteur_id = ? AND d.source = 'mobile' AND d.cree_le >= ? AND d.archive_le IS NULL ORDER BY d.cree_le DESC LIMIT 30",
            [$personneId, date('Y-m-d H:i:s', strtotime('-7 days'))]));
}

function chercher_devis(array $f): array
{
    $statut = $f['statut'] ?? '';
    $where = [$statut === 'archives' ? 'd.archive_le IS NOT NULL' : 'd.archive_le IS NULL'];
    $params = [];
    if (isset(STATUTS_DEVIS[$statut])) { $where[] = 'd.statut = ?'; $params[] = $statut; }
    if (!empty($f['client_id'])) { $where[] = 'd.client_id = ?'; $params[] = (int)$f['client_id']; }
    if (!empty($f['q'])) { $where[] = '(d.numero LIKE ? OR c.nom LIKE ? OR d.texte_chauffeur LIKE ?)'; $q = '%' . $f['q'] . '%'; array_push($params, $q, $q, $q); }
    return lignes("SELECT d.*, c.nom AS client_nom, p.prenom AS auteur_prenom,
                          (SELECT SUM(l.total_ht) FROM devis_lignes l WHERE l.devis_id = d.id) AS total_ht
                   FROM devis d LEFT JOIN clients c ON c.id = d.client_id LEFT JOIN personnel p ON p.id = d.auteur_id
                   WHERE " . implode(' AND ', $where) . " ORDER BY d.statut = 'recu' DESC, d.date DESC, d.id DESC LIMIT 500", $params);
}

function nb_devis_recus(): int
{
    return table_existe('devis') ? (int)valeur("SELECT COUNT(*) FROM devis WHERE statut = 'recu' AND archive_le IS NULL") : 0;
}

/** Ligne proposée à partir du prix global du chauffeur (« Mia propose une ligne »). */
function ligne_proposee(array $d): ?array
{
    if ($d['prix_global'] === null) return null;
    $premiere = trim(strtok((string)$d['texte_chauffeur'], "\n") ?: 'Travaux agricoles');
    return ['description' => mb_substr($premiere, 0, 500), 'quantite' => 1, 'unite' => 'forfait', 'prix_unitaire' => (float)$d['prix_global'],
        'tva_code' => tva_proposee((string)($d['type_tva'] ?? 'reelle'), 'outil', null, null)];
}

function devis_depuis_post(): array
{
    $date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST[$k] ?? '')) ? $_POST[$k] : null;
    $lignes = [];
    $codes = tva_codes();
    foreach ((array)($_POST['l_description'] ?? []) as $i => $desc) {
        $desc = mb_substr(trim((string)$desc), 0, 500);
        if ($desc === '') continue;
        $q = lire_nombre($_POST['l_quantite'][$i] ?? '') ?? 1.0;
        $pu = lire_nombre($_POST['l_prix'][$i] ?? '') ?? 0.0;
        $tva = (string)($_POST['l_tva'][$i] ?? '21');
        $lignes[] = ['ordre' => count($lignes) + 1, 'description' => $desc, 'quantite' => round($q, 2), 'unite' => mb_substr(trim((string)($_POST['l_unite'][$i] ?? '')), 0, 20) ?: null,
            'prix_unitaire' => round($pu, 2), 'tva_code' => isset($codes[$tva]) ? $tva : '21', 'total_ht' => total_ligne($q, $pu, 0)];
    }
    return [
        'client_id' => post_entier('client_id'), 'date' => $date('date') ?? date('Y-m-d'), 'valable_jusqu_au' => $date('valable_jusqu_au'),
        'remarque' => post_texte('remarque', 5000), 'lignes' => $lignes,
    ];
}

function resume_devis(int $id): array
{
    $d = devis_un($id);
    if (!$d) return [];
    $l = lignes_devis($id);
    return ['Client' => $d['client_nom'], 'Date' => date_fr($d['date']), 'Valable jusqu\'au' => date_fr($d['valable_jusqu_au']), 'Remarque' => $d['remarque'],
        'Lignes' => implode(' ; ', array_map(fn($x) => $x['description'] . ' ' . nombre_fr($x['quantite'], 2) . ' × ' . nombre_fr($x['prix_unitaire'], 2), $l)) ?: null,
        'Total HT' => nombre_fr(array_sum(array_column($l, 'total_ht')), 2)];
}

/** Enregistre ; un devis « reçu » ou nouveau devient « brouillon » et reçoit son numéro. */
function enregistrer_devis(array $d, ?int $id): int
{
    return transaction(function () use ($d, $id) {
        $lignes = $d['lignes'];
        unset($d['lignes']);
        $avant = $id ? resume_devis($id) : [];
        $actuel = $id ? devis_un($id) : null;
        if (!$d['valable_jusqu_au']) $d['valable_jusqu_au'] = date('Y-m-d', strtotime($d['date'] . ' +' . validite_devis_jours() . ' days'));
        if ($id) {
            mettre_a_jour('devis', $id, $d);
            requete('UPDATE devis SET version = version + 1 WHERE id = ?', [$id]);
            requete('DELETE FROM devis_lignes WHERE devis_id = ?', [$id]);
        } else {
            $id = inserer('devis', $d + ['statut' => 'brouillon', 'source' => 'bureau', 'auteur_id' => moi()['personne_id'] ?? null, 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
            noter_historique('devis', $id, 'creation', null, null, 'créé au bureau');
        }
        foreach ($lignes as $l) inserer('devis_lignes', ['devis_id' => $id] + $l);
        if (!$actuel || $actuel['statut'] === 'recu' || !$actuel['numero']) {
            $num = $actuel['numero'] ?? null ?: prochain_numero_devis();
            requete("UPDATE devis SET numero = ?, statut = IF(statut = 'recu', 'brouillon', statut) WHERE id = ?", [$num, $id]);
            if ($actuel && $actuel['statut'] === 'recu') noter_historique('devis', $id, 'modification', 'statut', 'Reçu du chauffeur', 'Brouillon ' . $num);
        }
        if ($avant) noter_changements_travail_generique('devis', $id, $avant, resume_devis($id));
        return $id;
    });
}

/** Changement de statut (règle 1 : seul le bureau envoie ; on n'envoie pas un devis vide). Renvoie une erreur ou null. */
function changer_statut_devis(int $id, string $nouveau): ?string
{
    $d = devis_un($id);
    $permis = ['brouillon' => ['envoye'], 'envoye' => ['accepte', 'refuse', 'brouillon'], 'accepte' => ['envoye'], 'refuse' => ['envoye'], 'recu' => []];
    if (!in_array($nouveau, $permis[$d['statut']] ?? [], true)) return 'Ce changement de statut n\'est pas possible.';
    if ($nouveau === 'envoye' && !lignes_devis($id)) return 'Ajoutez au moins une ligne avant de marquer le devis comme envoyé.';
    if ($nouveau === 'envoye' && !$d['client_id']) return 'Choisissez le client.';
    requete('UPDATE devis SET statut = ?, version = version + 1' . ($nouveau === 'envoye' ? ', envoye_le = NOW()' : '') . ' WHERE id = ?', [$nouveau, $id]);
    noter_historique('devis', $id, 'modification', 'statut', STATUTS_DEVIS[$d['statut']], STATUTS_DEVIS[$nouveau]);
    return null;
}

function etiquette_statut_devis(string $s): string
{
    return match ($s) {
        'recu' => etiquette('reçu du chauffeur'),
        'brouillon' => etiquette('brouillon', 'archive'),
        'envoye' => etiquette('envoyé', 'archive'),
        'accepte' => etiquette('accepté', 'ok'),
        'refuse' => etiquette('refusé', 'archive'),
        default => e($s),
    };
}

function sous_menu_proforma(string $actif): string
{
    $nb = nb_devis_recus();
    $html = '<nav class="filtres" aria-label="Pro forma et devis">';
    if (table_existe('factures') && peut('proforma')) {   // fiche 17
        $nbP = (int)valeur("SELECT COUNT(*) FROM factures WHERE type = 'pro_forma' AND statut = 'a_envoyer' AND archive_le IS NULL");
        $html .= '<a class="filtre' . ($actif === 'a_facturer' ? ' actif' : '') . '" href="' . e(url('proforma')) . '">Travaux à facturer</a>'
               . '<a class="filtre' . ($actif === 'pro_formas' ? ' actif' : '') . '" href="' . e(url('pro-formas')) . '">Pro forma' . ($nbP ? ' <span class="badge">' . $nbP . '</span>' : '') . '</a>';
    }
    if (peut('devis')) $html .= '<a class="filtre' . ($actif === 'devis' ? ' actif' : '') . '" href="' . e(url('devis-liste')) . '">Devis' . ($nb ? ' <span class="badge">' . $nb . '</span>' : '') . '</a>';
    return $html . '</nav>';
}

function historique_devis(int $id): array
{
    return lignes("SELECT h.*, COALESCE(p.initiales, p.prenom) AS qui FROM historique h
                   LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id LEFT JOIN personnel p ON p.id = u.personne_id
                   WHERE h.fiche = 'devis' AND h.fiche_id = ? ORDER BY h.le DESC, h.id DESC LIMIT 200", [$id]);
}
