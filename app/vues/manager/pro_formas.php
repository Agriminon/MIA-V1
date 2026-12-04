<?php require_once MIA_RACINE . '/app/lib/devis.php'; ?>
<header class="entete"><h1>Pro forma et devis</h1>
  <a class="bouton" href="<?= e(url('pro-formas', array_filter($f) + ['format' => 'csv'])) ?>">Exporter (Excel)</a></header>
<?= sous_menu_proforma('pro_formas') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="pro-formas"><input type="hidden" name="statut" value="<?= e($f['statut']) ?>">
    <label class="cache" for="recherche-pf">Rechercher</label>
    <input id="recherche-pf" class="recherche" name="q" value="<?= e($f['q']) ?>" placeholder="Client ou numéro…" autocomplete="off" data-recherche-auto="tableau-pf">
    <nav class="filtres" aria-label="Statut">
      <a class="filtre<?= $f['statut'] === '' ? ' actif' : '' ?>" href="<?= e(url('pro-formas')) ?>">Toutes</a>
      <?php foreach (STATUTS_PRO_FORMA + ['archives' => 'Supprimées'] as $k => $l): ?>
        <a class="filtre<?= $f['statut'] === $k ? ' actif' : '' ?>" href="<?= e(url('pro-formas', ['statut' => $k])) ?>"><?= e($l) ?></a>
      <?php endforeach; ?>
    </nav>
  </form>
  <div id="tableau-pf"><?= rendre('manager/pro_formas_tableau', get_defined_vars()) ?></div>
</section>
