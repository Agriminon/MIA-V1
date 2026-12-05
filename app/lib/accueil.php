<?php
// Fiche 14 : accueil du Manager (compteurs, travaux à valider, à surveiller, charge prévue) et recherche de l'en-tête.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/travaux_bureau.php';

/** Seuils de couleur de la charge (Paramètres). */
function seuils_charge(): array
{
    $o = (int)(parametre('seuil_charge_orange', '70') ?? 70);
    $r = (int)(parametre('seuil_charge_rouge', '90') ?? 90);
    if ($o < 1 || $o > 200) $o = 70;
    if ($r <= $o || $r > 300) $r = max($o + 1, 90);
    return [$o, $r];
}

function couleur_charge(?int $pct): string
{
    if ($pct === null) return 'gris';
    [$o, $r] = seuils_charge();
    return $pct > $r ? 'rouge' : ($pct >= $o ? 'orange' : 'vert');
}

/** Le planning existe-t-il (au moins un chantier, fiche 15) ? Sinon l'accueil dit « Pas encore de planning ». */
function planning_existe(): bool
{
    return table_existe('planning') && (bool)valeur('SELECT COUNT(*) FROM planning WHERE archive_le IS NULL');
}

/**
 * Charge d'un jour (cahier 4.7) = heures de travail planifiées ÷ heures disponibles des tracteurs qui rouleront.
 * Tracteurs qui rouleront : en service (pas à l'atelier), avec au moins un chantier ce jour-là (fiche 15).
 */
function charge_jour(string $date): array
{
    $l = table_existe('planning') ? lignes("SELECT tracteur_id, duree_prevue_min AS minutes FROM planning WHERE archive_le IS NULL AND date = ?", [$date]) : [];
    $minutes = 0; $tracteurs = [];
    foreach ($l as $x) {
        $minutes += max(0, (int)$x['minutes']);
        if ($x['tracteur_id']) $tracteurs[(int)$x['tracteur_id']] = true;
    }
    $dispo = 0.0; $roulent = 0;
    if ($tracteurs) {
        foreach (lignes('SELECT id, heures_dispo_jour FROM tracteurs WHERE etat = \'service\' AND id IN (' . implode(',', array_keys($tracteurs)) . ')') as $t) {
            $roulent++;
            $dispo += (float)($t['heures_dispo_jour'] ?? 10);
        }
    }
    $heures = round($minutes / 60, 1);
    $pct = $dispo > 0 ? (int)round($heures / $dispo * 100) : ($heures > 0 ? 100 : 0);
    return ['date' => $date, 'heures' => $heures, 'dispo' => round($dispo, 1), 'roulent' => $roulent,
        'total' => (int)valeur('SELECT COUNT(*) FROM tracteurs WHERE archive_le IS NULL'),
        'pct' => $pct, 'couleur' => couleur_charge($pct)];
}

/** Aujourd'hui puis les 5 jours ouvrables suivants. Null tant qu'il n'y a pas de planning. */
function charges_semaine(): ?array
{
    if (!planning_existe()) return null;
    $jours = [charge_jour(date('Y-m-d'))];
    $d = time();
    while (count($jours) < 6) {
        $d = strtotime('+1 day', $d);
        if ((int)date('N', $d) >= 6) continue;   // samedi et dimanche : pas des jours ouvrables
        $jours[] = charge_jour(date('Y-m-d', $d));
    }
    return $jours;
}

function jour_semaine(string $date): string
{
    return ['', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'][(int)date('N', strtotime($date))];
}

/** Lignes « À surveiller » : entretiens (rouge, orange), stocks (fiche 16), factures (fiche 17), tracteurs à l'atelier (vert). */
function alertes_accueil(): array
{
    $a = [];
    if (table_existe('plans_entretien') && peut('entretiens')) {
        require_once MIA_RACINE . '/app/lib/entretiens.php';
        foreach (entretiens_a_faire() as $p) {
            $a[] = ['couleur' => $p['etat']['couleur'], 'url' => materiel_url($p['materiel_type'], (int)$p['materiel_id']),
                'gras' => $p['materiel_nom'], 'texte' => ' : ' . mb_strtolower($p['type_nom']) . ' ' . $p['etat']['texte']];
        }
    }
    // Fiche 16 : stocks sous un seuil. Factures échues : fiche 17.
    if (table_existe('stock_mouvements') && peut('produits')) {
        require_once MIA_RACINE . '/app/lib/stocks.php';
        foreach (produits_sous_seuil() as $p) {
            $a[] = ['couleur' => $p['etat'], 'url' => url('produit', ['id' => $p['id'], 'onglet' => 'stock']), 'gras' => $p['nom'],
                'texte' => ' : stock ' . stock_fr($p) . ($p['etat'] === 'rouge' ? ', à commander' : ', bientôt sous le seuil')];
        }
    }
    if (peut('tracteurs')) {
        $atelier = array_column(lignes("SELECT nom FROM tracteurs WHERE etat = 'atelier' AND archive_le IS NULL ORDER BY nom"), 'nom');
        if ($atelier) $a[] = ['couleur' => 'vert', 'url' => url('tracteurs', ['filtre' => 'atelier']),
            'gras' => count($atelier) . (count($atelier) > 1 ? ' tracteurs' : ' tracteur') . ' à l\'arrêt', 'texte' => ' (atelier) : ' . implode(', ', $atelier)];
    }
    if (table_existe('commandes')) {   // fiche 18 : commandes des clients, parcelles changées par un client
        require_once MIA_RACINE . '/app/lib/acces_client.php';
        $a = array_merge($a, alertes_acces_client());
    }
    $rang = ['rouge' => 0, 'orange' => 1, 'vert' => 2, 'gris' => 3];
    usort($a, fn($x, $y) => $rang[$x['couleur']] <=> $rang[$y['couleur']]);
    return $a;
}

/** Tout ce que montre l'accueil, selon les droits de la personne. */
function donnees_accueil(): array
{
    $c = [];
    if (peut('travaux_a_valider')) $c['a_valider'] = ['titre' => 'Travaux à valider', 'nb' => nb_a_valider(), 'url' => url('travaux'), 'alerte' => true];
    if (peut('travaux_realises')) $c['a_facturer'] = ['titre' => 'Travaux à facturer', 'url' => url('travaux', ['onglet' => 'realises', 'facturation' => 'a_facturer']),
        'nb' => (int)valeur("SELECT COUNT(*) FROM travaux WHERE statut = 'valide' AND statut_facturation = 'a_facturer' AND archive_le IS NULL")];
    if (peut('proforma')) $c['proforma'] = ['titre' => 'Pro forma à envoyer', 'url' => url('pro-formas', ['statut' => 'a_envoyer']),
        'nb' => table_existe('factures') ? (int)valeur("SELECT COUNT(*) FROM factures WHERE type = 'pro_forma' AND statut = 'a_envoyer' AND archive_le IS NULL") : 0];   // fiche 17
    if (table_existe('devis') && peut('devis')) {
        require_once MIA_RACINE . '/app/lib/devis.php';
        $c['devis'] = ['titre' => 'Devis reçus des chauffeurs', 'nb' => nb_devis_recus(), 'url' => url('devis-liste', ['statut' => 'recu'])];
    }
    $travaux = peut('travaux_a_valider') ? lignes("SELECT t.id, t.date_debut, t.remarque, o.nom AS outil_nom, tr.nom AS tracteur_nom, c.nom AS client_nom, c.nouveau AS client_nouveau,
                    p.initiales AS ouvrier_initiales, p.prenom AS ouvrier_prenom,
                    (SELECT CONCAT(REPLACE(FORMAT(q.valeur, 2), ',', ''), ' ', q.unite) FROM travaux_quantites q WHERE q.travail_id = t.id AND q.valeur IS NOT NULL ORDER BY q.position LIMIT 1) AS quantite1
             FROM travaux t LEFT JOIN outils o ON o.id = t.outil_id LEFT JOIN tracteurs tr ON tr.id = t.tracteur_id
             LEFT JOIN clients c ON c.id = t.client_id LEFT JOIN personnel p ON p.id = t.ouvrier_id
             WHERE t.statut = 'a_valider' AND t.archive_le IS NULL ORDER BY COALESCE(t.envoye_le, t.date_debut) DESC, t.id DESC LIMIT 5") : null;
    return ['compteurs' => $c, 'travaux' => $travaux, 'alertes' => alertes_accueil(), 'charges' => charges_semaine()];
}

/* ---------- Recherche de l'en-tête : clients, parcelles, travaux (5 au plus par groupe) ---------- */
function recherche_globale(string $q, int $max = 5): array
{
    $q = trim(mb_substr($q, 0, 100));
    $res = ['clients' => [], 'parcelles' => [], 'travaux' => []];
    if (mb_strlen($q) < 2) return $res;
    if (peut('clients')) {
        require_once MIA_RACINE . '/app/lib/clients.php';
        foreach (chercher_clients($q, 'actifs', 'nom', 'asc', $max) as $c) {
            $res['clients'][] = ['titre' => $c['nom'], 'detail' => (string)$c['localite'], 'url' => url('client', ['id' => $c['id']])];
        }
    }
    if (peut('parcelles') && table_existe('parcelles')) {
        require_once MIA_RACINE . '/app/lib/parcelles.php';
        foreach (chercher_parcelles($q, [], 'nom', 'asc', $max) as $p) {
            $res['parcelles'][] = ['titre' => $p['nom'], 'detail' => $p['client_nom'] . ' · ' . nombre_fr($p['surface_ha']) . ' ha', 'url' => url('parcelle', ['id' => $p['id']])];
        }
    }
    if ((peut('travaux_a_valider') || peut('travaux_realises')) && table_existe('travaux')) {
        $num = preg_match('/^(?:bon\s*)?#?\s*(\d+)$/iu', $q, $m) ? (int)$m[1] : 0;
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $l = lignes("SELECT t.id, t.date_debut, t.statut, c.nom AS client_nom, o.nom AS outil_nom FROM travaux t
                     LEFT JOIN clients c ON c.id = t.client_id LEFT JOIN outils o ON o.id = t.outil_id
                     WHERE t.archive_le IS NULL AND t.statut <> 'planifie' AND (t.id = ? OR c.nom LIKE ? OR c.surnoms LIKE ? OR c.nom_normalise LIKE ?)
                     ORDER BY t.id = ? DESC, t.date_debut DESC LIMIT " . (int)$max, [$num, $like, $like, '%' . normaliser($q) . '%', $num]);
        foreach ($l as $t) {
            if (!peut(module_travail(['statut' => $t['statut']] + $t))) continue;
            $res['travaux'][] = ['titre' => 'Bon ' . $t['id'] . ' · ' . ($t['client_nom'] ?? 'sans client'), 'detail' => trim(($t['outil_nom'] ?? '') . ' · ' . date_fr($t['date_debut']), ' ·'), 'url' => url('travail', ['id' => $t['id']])];
        }
    }
    return $res;
}
