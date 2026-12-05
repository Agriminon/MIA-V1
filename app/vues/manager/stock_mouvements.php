<header class="entete"><h1>Stocks</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('produits', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('stock-mouvement', ['type' => $type])) ?>"><?= $type === 'sortie' ? 'Nouvelle sortie' : 'Nouvelle entrée' ?></a><?php endif; ?></header>
<?= sous_menu_stocks($page) ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="filtres-travaux" role="search">
    <input type="hidden" name="p" value="<?= e($page) ?>"><?php if ($f['archives']): ?><input type="hidden" name="filtre" value="archives"><?php endif; ?>
    <label>Rechercher<input class="recherche" name="q" value="<?= e($f['q']) ?>" placeholder="Produit, lot, <?= $type === 'sortie' ? 'destinataire' : 'fournisseur' ?>…" autocomplete="off" data-recherche-auto="tableau-mouvements"></label>
    <label>Du<input type="date" name="du" value="<?= e($f['du']) ?>" onchange="this.form.submit()"></label>
    <label>Au<input type="date" name="au" value="<?= e($f['au']) ?>" onchange="this.form.submit()"></label>
    <nav class="filtres" aria-label="Filtres">
      <a class="filtre<?= !$f['archives'] ? ' actif' : '' ?>" href="<?= e(url($page)) ?>">Actives</a>
      <a class="filtre<?= $f['archives'] ? ' actif' : '' ?>" href="<?= e(url($page, ['filtre' => 'archives'])) ?>">Archivées</a>
    </nav>
  </form>
  <div id="tableau-mouvements"><?= rendre('manager/stock_mouvements_tableau', ['type' => $type, 'mouvements' => $mouvements]) ?></div>
</section>
