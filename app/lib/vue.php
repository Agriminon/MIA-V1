<?php
// Affichage des pages dans la mise en page Manager ou Mobile.
declare(strict_types=1);

/**
 * Affiche une vue (fichier dans app/vues) dans la mise en page choisie.
 * $donnees['mise_en_page'] : 'manager' (par défaut), 'mobile' ou 'simple'.
 */
function page(string $vue, array $donnees = []): void
{
    $miseEnPage = $donnees['mise_en_page'] ?? (moi() && moi()['role'] !== 'chauffeur' ? 'manager' : 'simple');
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
    return [
        ['cle' => 'accueil',    'titre' => 'Accueil',                 'page' => 'accueil'],
        ['cle' => 'travaux',    'titre' => 'Travaux',                 'page' => 'travaux', 'badge' => $aValider],
        ['cle' => 'planning',   'titre' => 'Planning',                'page' => 'planning'],
        ['cle' => 'clients',    'titre' => 'Clients et parcelles',    'page' => 'clients'],
        ['cle' => 'materiel',   'titre' => 'Matériel',                'page' => 'materiel'],
        ['cle' => 'personnel',  'titre' => 'Personnel et heures',     'page' => 'personnel'],
        ['cle' => 'stocks',     'titre' => 'Stocks',                  'page' => 'stocks'],
        ['cle' => 'proforma',   'titre' => 'Pro forma et devis',      'page' => 'proforma'],
        ['cle' => 'documents',  'titre' => 'Documents',               'page' => 'documents'],
        ['cle' => 'precision',  'titre' => 'Agriculture de précision', 'page' => null, 'bientot' => true],
    ];
}

/** Petit badge « nouveau » / « archivé ». */
function etiquette(string $texte, string $genre = 'nouveau'): string
{
    return '<span class="etiquette etiquette-' . e($genre) . '">' . e($texte) . '</span>';
}
