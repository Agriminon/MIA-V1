<?php
// Fiche 19 : exports Excel (CSV lisible par Excel) des listes. On n'exporte que ce qu'on peut consulter, et chaque export est noté.
declare(strict_types=1);

/** Bouton « Exporter (Excel) » : la même liste, avec les filtres en cours. */
function bouton_export(string $libelle = 'Exporter (Excel)'): string
{
    $q = $_GET; unset($q['format']); $q['format'] = 'csv';
    return '<a class="bouton bouton-export" href="index.php?' . e(http_build_query($q)) . '">' . e($libelle) . '</a>';
}

function demande_export(): bool
{
    return ($_GET['format'] ?? '') === 'csv';
}

/**
 * Envoie le fichier et arrête la page. $colonnes : titre => clé de la ligne ou fonction(ligne).
 * Règle 2 : une ligne par élément, des colonnes en clair.
 */
function exporter_csv(string $nom, array $colonnes, array $lignes): never
{
    noter_historique('export', 0, 'export', $nom, null, count($lignes) . ' ligne(s)');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9-]/', '-', normaliser($nom)) . '-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");   // pour qu'Excel lise les accents
    fputcsv($o, array_keys($colonnes), ';');
    foreach ($lignes as $l) {
        $ligne = [];
        foreach ($colonnes as $c) {
            $v = is_callable($c) ? $c($l) : ($l[$c] ?? '');
            $ligne[] = is_float($v) ? nombre_fr($v) : (string)$v;
        }
        fputcsv($o, $ligne, ';');
    }
    exit;
}

/** Colonnes de chaque liste. */
function colonnes_export(string $liste): array
{
    $n = fn($k, $d = 2) => fn($l) => $l[$k] === null || $l[$k] === '' ? '' : nombre_fr((float)$l[$k], $d);
    $dt = fn($k) => fn($l) => $l[$k] ? date_fr($l[$k]) : '';
    $h = fn($k) => fn($l) => $l[$k] === null ? '' : nombre_fr((int)$l[$k] / 60);
    return match ($liste) {
        'clients' => ['N° client' => fn($l) => valeur('SELECT numero_client FROM clients WHERE id = ?', [$l['id']]), 'Nom' => 'nom', 'Localité' => 'localite',
            'Téléphone' => 'telephone', 'Type TVA' => 'type_tva_libelle', 'Parcelles' => 'nb_parcelles', 'Hectares' => $n('ha_parcelles'), 'Dernier travail' => $dt('dernier_travail'),
            'Nouveau' => fn($l) => $l['nouveau'] ? 'oui' : '', 'Archivé le' => $dt('archive_le')],
        'personnel' => ['Prénom' => 'prenom', 'Nom' => 'nom', 'Initiales' => 'initiales', 'Fonction' => 'fonction', 'Téléphone' => 'telephone',
            'Accès' => fn($l) => $l['utilisateur_id'] ? (ROLES[$l['role']] ?? $l['role']) . ($l['actif'] ? '' : ' (désactivé)') : '', 'Dernière connexion' => $dt('derniere_connexion'), 'Archivé le' => $dt('archive_le')],
        'tracteurs' => ['Nom' => 'nom', 'Marque' => 'marque_nom', 'Modèle' => 'modele', 'Année' => 'annee', 'Compteur (h)' => $n('compteur_h', 1), 'État' => 'etat',
            'Heures dispo par jour' => $n('heures_dispo_jour', 1), 'Boîtier' => 'boitier_id', 'Dernier travail' => $dt('dernier_travail'), 'Dernier chauffeur' => 'dernier_chauffeur', 'Archivé le' => $dt('archive_le')],
        'outils' => ['Nom' => 'nom', 'Type de travail' => 'type_travail', 'Unités' => fn($l) => is_array($l['unites']) ? implode(', ', $l['unites']) : (string)$l['unites'], 'Prix de base' => $n('prix1'), 'Unité du prix' => 'unite1',
            'TVA réelle %' => $n('tva_reelle', 0), 'TVA forfait %' => $n('tva_forfait', 0), 'Statistiques seulement' => fn($l) => $l['stats_seulement'] ? 'oui' : '', 'Archivé le' => $dt('archive_le')],
        'parcelles' => ['Client' => 'client_nom', 'Parcelle' => 'nom', 'Numéro' => 'numero', 'Surface (ha)' => $n('surface_ha', 2), 'Culture actuelle' => 'culture_nom',
            'Contour' => fn($l) => $l['a_contour'] ? 'oui' : 'non', 'Nouvelle' => fn($l) => $l['nouveau'] ? 'oui' : ''],
        'assolements' => ['Client' => 'client_nom', 'Culture' => 'culture_nom', 'Du' => $dt('debut'), 'Au' => $dt('fin'), 'Parcelles' => 'parcelles_noms', 'Surface (ha)' => $n('surface'), 'Commentaire' => 'commentaire'],
        'produits' => ['Catégorie' => 'categorie_nom', 'Produit' => 'nom', 'Code' => 'code', 'Unité de dosage' => 'unite_dosage', 'Unité de stockage' => 'unite_stock',
            'Prix de vente' => $n('prix_vente'), 'TVA %' => $n('tva', 0), 'Facturé' => fn($l) => $l['facture'] ? 'oui' : 'non', 'Stock' => fn($l) => $l['suivre_stock'] ? nombre_fr((float)$l['stock_actuel']) : 'non suivi',
            'Seuil de réappro' => $n('seuil_reappro'), 'Emplacement' => 'emplacement'],
        'mouvements' => ['Date' => $dt('date'), 'Produit' => 'produit_nom', 'Quantité' => $n('quantite'), 'Unité' => 'unite_stock', 'Prix d\'achat' => $n('prix_achat'),
            'Fournisseur' => 'fournisseur_nom', 'Destinataire' => 'destinataire', 'Lot' => 'lot', 'Motif' => 'motif', 'Commentaire' => 'commentaire', 'Par' => 'auteur'],
        'travaux' => ['N° de bon' => 'id', 'Date' => fn($l) => $l['date_debut'] ? date_fr($l['date_debut'], true) : '', 'Client' => 'client_nom', 'Travail' => 'outil_nom', 'Tracteur' => 'tracteur_nom',
            'Ouvrier' => 'ouvrier_initiales', 'Durée (h)' => $h('duree_min'), 'Quantité' => 'quantite1', 'Statut' => fn($l) => ['a_valider' => 'À valider', 'valide' => 'Validé', 'planifie' => 'Planifié'][$l['statut']] ?? $l['statut'],
            'Facturation' => fn($l) => $l['statut_facturation'] ? (STATUTS_FACTURATION[$l['statut_facturation']] ?? '') : '', 'Remarque' => 'remarque'],
        'releves' => ['Date' => $dt('date'), 'Ouvrier' => fn($l) => trim($l['prenom'] . ' ' . $l['ouvrier_nom']), 'Type' => 'type_nom', 'Début' => fn($l) => substr((string)$l['debut'], -8, 5),
            'Fin' => fn($l) => substr((string)$l['fin'], -8, 5), 'Durée (h)' => $h('duree_min'), 'Pause (h)' => $h('pause_min'), 'Panne (h)' => $h('panne_min'), 'Entretien (h)' => $h('entretien_min'),
            'Attente (h)' => $h('attente_min'), 'Déplacement (h)' => $h('deplacement_min'), 'Km' => 'km', 'Commentaire' => 'commentaire'],
        default => [],
    };
}
