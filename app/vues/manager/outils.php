<header class="entete"><h1>Matériel</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('outils', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('outil-modifier')) ?>">Nouvel outil</a><?php endif; ?></header>
<?= sous_menu_materiel('outils') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="outils"><input type="hidden" name="filtre" value="<?= e($filtre) ?>">
    <label class="cache" for="recherche-outils">Rechercher</label>
    <input id="recherche-outils" class="recherche" name="q" value="<?= e($q) ?>" placeholder="Nom, type de travail, surnom…" autocomplete="off" data-recherche-auto="tableau-outils">
    <nav class="filtres" aria-label="Filtres">
      <a class="filtre<?= $filtre === 'actifs' ? ' actif' : '' ?>" href="<?= e(url('outils', array_filter(['q' => $q]))) ?>">Actifs</a>
      <a class="filtre<?= $filtre === 'archives' ? ' actif' : '' ?>" href="<?= e(url('outils', array_filter(['q' => $q, 'filtre' => 'archives']))) ?>">Archivés</a>
    </nav>
  </form>
  <div id="tableau-outils"><?= rendre('manager/outils_tableau', get_defined_vars()) ?></div>
</section>
