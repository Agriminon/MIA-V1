<header class="entete"><h1>Matériel</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('tracteurs', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('tracteur-modifier')) ?>">Nouveau tracteur</a><?php endif; ?></header>
<?= sous_menu_materiel('tracteurs') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="tracteurs"><input type="hidden" name="filtre" value="<?= e($filtre) ?>">
    <label class="cache" for="recherche-tracteurs">Rechercher</label>
    <input id="recherche-tracteurs" class="recherche" name="q" value="<?= e($q) ?>" placeholder="Nom, marque, surnom…" autocomplete="off" data-recherche-auto="tableau-tracteurs">
    <nav class="filtres" aria-label="Filtres">
      <?php foreach (['tous' => 'Tous', 'service' => 'En service', 'atelier' => "À l'atelier", 'archives' => 'Archivés'] as $k => $l): ?>
        <a class="filtre<?= $filtre === $k ? ' actif' : '' ?>" href="<?= e(url('tracteurs', array_filter(['q' => $q, 'filtre' => $k]))) ?>"><?= e($l) ?></a>
      <?php endforeach; ?>
    </nav>
  </form>
  <div id="tableau-tracteurs"><?= rendre('manager/tracteurs_tableau', get_defined_vars()) ?></div>
</section>
