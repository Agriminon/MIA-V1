<?php
// Affichage des pages dans la mise en page Manager ou Mobile.
declare(strict_types=1);

/**
 * Affiche une vue (fichier dans app/vues) dans la mise en page choisie.
 * $donnees['mise_en_page'] : 'manager' (par défaut), 'mobile' ou 'simple'.
 */
function page(string $vue, array $donnees = []): void
{
    $role = moi()['role'] ?? null;
    $miseEnPage = $donnees['mise_en_page'] ?? ($role === 'client' ? 'client' : ($role && $role !== 'chauffeur' ? 'manager' : 'simple'));
    if ($vue === 'erreur' && $role === 'client') $miseEnPage = 'client';
    if ($vue === 'erreur' && moi() && moi()['role'] === 'chauffeur') $miseEnPage = 'mobile';
    $contenu = rendre($vue, $donnees);
    echo rendre('mise_en_page_' . $miseEnPage, $donnees + ['contenu' => $contenu]);
}

function rendre(string $vue, array $donnees = []): string
{
    $fichier = MIA_RACINE . '/app/vues/' . $vue . '.php';
    if (!is_file($fichier)) {
        throw new RuntimeException("Vue introuvable : $vue");
    }
    extract($donnees, EXTR_SKIP);
    ob_start();
    require $fichier;
    return (string)ob_get_clean();
}

/** Entrées du menu Manager, comme sur la maquette (+ Documents). */
function menu_manager(): array
{
    $aValider = 0;
    try {
        $aValider = (int)valeur("SELECT COUNT(*) FROM travaux WHERE statut = 'a_valider' AND archive_le IS NULL");
    } catch (Throwable) {
        // la table travaux arrive avec la fiche 7
    }
    $releves = 0;
    try {
        $releves = (int)valeur("SELECT COUNT(*) FROM releves WHERE statut = 'a_valider' AND archive_le IS NULL");
    } catch (Throwable) {
        // la table releves arrive avec la fiche 10
    }
    $materiel = 0;
    try {
        $materiel = (int)valeur("SELECT (SELECT COUNT(*) FROM entretiens WHERE statut = 'a_valider' AND archive_le IS NULL) + (SELECT COUNT(*) FROM pleins WHERE statut = 'a_valider' AND archive_le IS NULL)");
    } catch (Throwable) {
        // les tables entretiens et pleins arrivent avec la fiche 11
    }
    $devis = 0;
    try {
        $devis = (int)valeur("SELECT COUNT(*) FROM devis WHERE statut = 'recu' AND archive_le IS NULL");
    } catch (Throwable) {
        // la table devis arrive avec la fiche 12
    }
    return [
        ['cle' => 'accueil',    'titre' => 'Accueil',                 'page' => 'accueil'],
        ['cle' => 'travaux',    'titre' => 'Travaux',                 'page' => 'travaux', 'badge' => $aValider],
        ['cle' => 'planning',   'titre' => 'Planning',                'page' => 'planning'],
        ['cle' => 'clients',    'titre' => 'Clients et parcelles',    'page' => 'clients'],
        ['cle' => 'materiel',   'titre' => 'Matériel',                'page' => 'materiel', 'badge' => $materiel],
        ['cle' => 'personnel',  'titre' => 'Personnel et heures',     'page' => 'personnel', 'badge' => $releves],
        ['cle' => 'stocks',     'titre' => 'Stocks',                  'page' => 'stocks'],
        ['cle' => 'proforma',   'titre' => 'Pro forma et devis',      'page' => 'proforma', 'badge' => $devis],
        ['cle' => 'documents',  'titre' => 'Documents',               'page' => 'documents'],
        ['cle' => 'precision',  'titre' => 'Agriculture de précision', 'page' => null, 'bientot' => true],
    ];
}

/** Petit badge « nouveau » / « archivé ». */
function etiquette(string $texte, string $genre = 'nouveau'): string
{
    return '<span class="etiquette etiquette-' . e($genre) . '">' . e($texte) . '</span>';
}

/** En-tête de colonne qui change le tri au clic. */
function colonne_triable(string $libelle, string $cle, string $page, array $params, string $triActuel, string $sens): string
{
    $nouveauSens = ($triActuel === $cle && $sens === 'asc') ? 'desc' : 'asc';
    $fleche = $triActuel === $cle ? ($sens === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="' . e(url($page, ['tri' => $cle, 'sens' => $nouveauSens] + $params)) . '">' . e($libelle) . $fleche . '</a>';
}

/** Sous-onglets « Clients | Parcelles » du menu Clients et parcelles. */
function sous_menu_clients(string $actif): string
{
    $html = '<nav class="filtres" aria-label="Clients et parcelles">';
    foreach (['clients' => 'Clients', 'parcelles' => 'Parcelles', 'assolements' => 'Assolements'] as $p => $t) {
        if ($p !== 'clients' && !table_existe('parcelles')) continue;
        $html .= '<a class="filtre' . ($actif === $p ? ' actif' : '') . '" href="' . e(url($p)) . '">' . e($t) . '</a>';
    }
    return $html . '</nav>';
}

/** Sous-onglets du menu Matériel. */
function sous_menu_materiel(string $actif): string
{
    $html = '<nav class="filtres" aria-label="Matériel">';
    $pages = ['tracteurs' => 'Tracteurs', 'outils' => 'Outils', 'entretiens' => 'Entretiens', 'pleins' => 'Pleins', 'localisations' => 'Localisations'];
    foreach ($pages as $p => $t) {
        if ($p === 'outils' && !table_existe('outils')) continue;
        if (in_array($p, ['entretiens', 'pleins'], true) && (!table_existe($p) || !peut($p))) continue;
        if ($p === 'localisations' && (!table_existe('boitiers') || !peut('tracteurs'))) continue;   // fiche 19
        $nb = 0;
        if ($p === 'entretiens' || $p === 'pleins') $nb = (int)valeur("SELECT COUNT(*) FROM $p WHERE statut = 'a_valider' AND archive_le IS NULL");
        $html .= '<a class="filtre' . ($actif === $p ? ' actif' : '') . '" href="' . e(url($p)) . '">' . e($t) . ($nb ? ' <span class="badge">' . $nb . '</span>' : '') . '</a>';
    }
    return $html . '</nav>';
}
