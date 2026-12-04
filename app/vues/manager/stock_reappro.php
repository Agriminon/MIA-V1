<header class="entete"><h1>Stocks</h1>
  <?php if ($liste): ?><a class="bouton bouton-jaune" href="<?= e(url('stock-reappro', array_filter(['tous' => $tous ? 1 : null, 'format' => 'csv']))) ?>">Exporter la liste</a><?php endif; ?></header>
<?= sous_menu_stocks('stock-reappro') ?>
<section class="carte">
  <nav class="filtres" aria-label="Filtres" style="margin-bottom:12px">
    <a class="filtre<?= !$tous ? ' actif' : '' ?>" href="<?= e(url('stock-reappro')) ?>">Sous le seuil de réappro</a>
    <a class="filtre<?= $tous ? ' actif' : '' ?>" href="<?= e(url('stock-reappro', ['tous' => 1])) ?>">Aussi sous l'avertissement</a>
  </nav>
  <?php if (!$liste): ?><p class="vide">Rien à commander. Les seuils se règlent sur la fiche de chaque produit (Modifier).</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Catégorie</th><th>Produit</th><th class="nombre">Stock</th><th class="nombre">Seuil de réappro</th><th class="nombre">Quantité conseillée</th><th>Emplacement</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($liste as $p): ?>
      <tr class="cliquable" data-lien="<?= e(url('produit', ['id' => $p['id'], 'onglet' => 'stock'])) ?>">
        <td><?= pastille_categorie($p['categorie_nom'], $p['categorie_couleur']) ?></td>
        <td><strong><?= e($p['nom']) ?></strong></td>
        <td class="nombre"><span class="stock stock-<?= $p['etat'] ?>"><span class="pastille pastille-<?= $p['etat'] ?>"></span> <?= e(stock_fr($p)) ?></span></td>
        <td class="nombre"><?= $p['seuil_reappro'] !== null ? e(nombre_court((float)$p['seuil_reappro'], 2)) : '<span class="doux">—</span>' ?></td>
        <td class="nombre"><strong><?= e(nombre_court($p['conseil'], 2)) ?> <?= e($p['unite_stock']) ?></strong></td>
        <td><?= e($p['emplacement'] ?? '') ?></td>
        <td><?php if (peut('produits', 'ajouter')): ?><a class="bouton bouton-petit" href="<?= e(url('stock-mouvement', ['type' => 'entree', 'produit' => $p['id']])) ?>">Entrée</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
