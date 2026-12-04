<?php
// Fiche 19 (B) : statistiques des fiches client, ouvrier, tracteur, outil ; heures par ouvrier.
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/parcelles.php';   // date_valide

/** fiche => [module à consulter, condition SQL sur le travail t] */
const STATS_FICHES = [
    'client' => ['clients', '(t.client_id = :id OR t.client_facture_id = :id2)'],
    'personne' => ['personnel', 't.ouvrier_id = :id'],
    'tracteur' => ['tracteurs', 't.tracteur_id = :id'],
    'outil' => ['outils', 't.outil_id = :id'],
];

function periode_stats(): array
{
    $du = date_valide($_GET['du'] ?? null) ? $_GET['du'] : date('Y') . '-01-01';
    $au = date_valide($_GET['au'] ?? null) ? $_GET['au'] : date('Y') . '-12-31';
    return $au < $du ? [$au, $du] : [$du, $au];
}

/** Par mois : nombre de travaux et heures (travail, pause, panne, attente, déplacement, entretien, non facturées). Travaux validés seulement. */
function statistiques_fiche(string $fiche, int $id, string $du, string $au): array
{
    $cond = str_replace([':id2', ':id'], [(string)$id, (string)$id], STATS_FICHES[$fiche][1]);
    return lignes("SELECT DATE_FORMAT(t.date_debut, '%Y-%m') AS mois, COUNT(*) AS nb, SUM(COALESCE(t.duree_min, 0)) AS travail, SUM(t.pause_min) AS pause, SUM(t.panne_min) AS panne,
                          SUM(t.attente_min) AS attente, SUM(t.deplacement_min) AS deplacement, SUM(t.entretien_min) AS entretien,
                          SUM(CASE WHEN t.statut_facturation = 'non_facturable' THEN COALESCE(t.duree_min, 0) ELSE 0 END) AS non_facture
                   FROM travaux t WHERE $cond AND t.statut = 'valide' AND t.archive_le IS NULL AND DATE(t.date_debut) BETWEEN ? AND ?
                   GROUP BY mois ORDER BY mois", [$du, $au]);
}

const COLONNES_STATS = ['travail' => 'Travail', 'pause' => 'Pause', 'panne' => 'Panne', 'attente' => 'Attente', 'deplacement' => 'Déplacement', 'entretien' => 'Entretien', 'non_facture' => 'Non facturées'];

function heures_fr(int|float|string|null $min): string
{
    $m = (int)$min;
    return $m ? intdiv($m, 60) . ' h ' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT) : '';
}

/** Heures par ouvrier : cette semaine, semaine passée, ce mois, mois passé (relevés d'heures et travaux validés). */
function heures_par_ouvrier(): array
{
    $lundi = date('Y-m-d', strtotime('monday this week'));
    $periodes = [
        'semaine' => ['Cette semaine', $lundi, date('Y-m-d', strtotime($lundi . ' +6 days'))],
        'semaine_passee' => ['Semaine passée', date('Y-m-d', strtotime($lundi . ' -7 days')), date('Y-m-d', strtotime($lundi . ' -1 day'))],
        'mois' => ['Ce mois', date('Y-m-01'), date('Y-m-t')],
        'mois_passe' => ['Mois passé', date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))],
    ];
    $ouvriers = lignes('SELECT id, prenom, nom FROM personnel WHERE archive_le IS NULL ORDER BY prenom, nom');
    $res = [];
    foreach ($ouvriers as $o) {
        $l = ['nom' => trim($o['prenom'] . ' ' . $o['nom']), 'id' => (int)$o['id']];
        foreach ($periodes as $k => [, $du, $au]) {
            $l[$k . '_releves'] = table_existe('releves') ? (int)valeur('SELECT COALESCE(SUM(duree_min), 0) FROM releves WHERE ouvrier_id = ? AND archive_le IS NULL AND date BETWEEN ? AND ?', [$o['id'], $du, $au]) : 0;
            $l[$k . '_travaux'] = (int)valeur("SELECT COALESCE(SUM(duree_min), 0) FROM travaux WHERE ouvrier_id = ? AND statut <> 'planifie' AND archive_le IS NULL AND DATE(date_debut) BETWEEN ? AND ?", [$o['id'], $du, $au]);
        }
        $res[] = $l;
    }
    return [$periodes, array_values(array_filter($res, fn($l) => array_sum(array_slice($l, 2)) > 0))];
}
