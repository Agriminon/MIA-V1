<?php require_once MIA_RACINE . '/app/lib/produits.php'; ?>
<header class="entete"><h1>Stocks</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('produits', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('produit-modifier', array_filter(['categorie' => $categorie]))) ?>">Nouveau produit</a><?php endif; ?></header>
<?= sous_menu_stocks('stocks') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="stocks"><input type="hidden" name="filtre" value="<?= e($filtre) ?>">
    <label class="cache" for="recherche-produits">Rechercher</label>
    <input id="recherche-produits" class="recherche" name="q" value="<?= e($q) ?>" placeholder="Nom, code, surnom…" autocomplete="off" data-recherche-auto="tableau-produits">
    <label class="cache" for="filtre-categorie">Catégorie</label>
    <select id="filtre-categorie" class="recherche" name="categorie" onchange="this.form.submit()">
      <option value="">Toutes les catégories</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $categorie === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nom']) ?> (<?= (int)$c['nb_produits'] ?>)</option><?php endforeach; ?>
    </select>
    <nav class="filtres" aria-label="Filtres">
      <a class="filtre<?= $filtre === 'actifs' ? ' actif' : '' ?>" href="<?= e(url('stocks', array_filter(['q' => $q, 'categorie' => $categorie]))) ?>">Actifs</a>
      <a class="filtre<?= $filtre === 'archives' ? ' actif' : '' ?>" href="<?= e(url('stocks', array_filter(['q' => $q, 'categorie' => $categorie, 'filtre' => 'archives']))) ?>">Archivés</a>
    </nav>
  </form>
  <div id="tableau-produits"><?= rendre('manager/produits_tableau', get_defined_vars()) ?></div>
</section>
