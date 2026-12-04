<header class="entete"><h1>Personnel et heures</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?><a class="bouton" href="<?= e(url('statistiques')) ?>">Heures par ouvrier</a>
  <?php if (peut('personnel', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('personne-modifier')) ?>">Nouvelle personne</a><?php endif; ?></header>
<?php if (table_existe('releves')) { require_once MIA_RACINE . '/app/lib/releves.php'; echo sous_menu_personnel('personnel'); } ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="personnel"><input type="hidden" name="filtre" value="<?= e($filtre) ?>">
    <label class="cache" for="recherche-personnel">Rechercher</label>
    <input id="recherche-personnel" class="recherche" name="q" value="<?= e($q) ?>" placeholder="Prénom, nom, initiales…" autocomplete="off" data-recherche-auto="tableau-personnel">
    <nav class="filtres" aria-label="Filtres">
      <a class="filtre<?= $filtre === 'actifs' ? ' actif' : '' ?>" href="<?= e(url('personnel', array_filter(['q' => $q]))) ?>">Actifs</a>
      <a class="filtre<?= $filtre === 'archives' ? ' actif' : '' ?>" href="<?= e(url('personnel', array_filter(['q' => $q, 'filtre' => 'archives']))) ?>">Archivés</a>
    </nav>
  </form>
  <div id="tableau-personnel"><?= rendre('manager/personnel_tableau', get_defined_vars()) ?></div>
</section>
