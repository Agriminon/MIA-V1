<?php require_once MIA_RACINE . '/app/lib/produits.php'; $params = array_filter(['q' => $q, 'categorie' => $categorie, 'filtre' => $filtre === 'archives' ? 'archives' : null]); ?>
<?php if (!$produits): ?><p class="vide">Aucun produit ici.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr>
    <th><?= colonne_triable('Catégorie', 'categorie', 'stocks', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Nom', 'nom', 'stocks', $params, $tri, $sens) ?></th>
    <th>Unité de dosage</th>
    <th>Unité de stockage</th>
    <th class="nombre"><?= colonne_triable('Prix de vente', 'prix', 'stocks', $params, $tri, $sens) ?></th>
    <th class="nombre">TVA</th>
    <th class="nombre">Stock</th>
  </tr></thead>
  <tbody>
  <?php foreach ($produits as $p): ?>
    <tr class="cliquable" data-lien="<?= e(url('produit', ['id' => $p['id']])) ?>">
      <td><?= pastille_categorie($p['categorie_nom'], $p['categorie_couleur']) ?></td>
      <td><a href="<?= e(url('produit', ['id' => $p['id']])) ?>"><strong><?= e($p['nom']) ?></strong></a>
        <?= $p['code'] ? '<span class="doux">' . e($p['code']) . '</span>' : '' ?>
        <?= !$p['visible_mobile'] ? etiquette('bureau seulement', 'archive') : '' ?></td>
      <td><?= e($p['unite_dosage']) ?></td>
      <td><?= e($p['unite_stock']) ?></td>
      <td class="nombre"><?= $p['facture'] ? ($p['prix_vente'] !== null ? e(nombre_fr($p['prix_vente'])) . ' €/' . e($p['unite_stock']) : '') : '<span class="doux">non facturé</span>' ?></td>
      <td class="nombre"><?= $p['facture'] && $p['tva'] !== null ? e(nombre_fr($p['tva'], 0)) . ' %' : '' ?></td>
      <td class="nombre"><?php if (!table_existe('stock_mouvements')): ?><span class="doux">—</span><?php elseif (!$p['suivre_stock']): ?><span class="doux">non suivi</span><?php else: require_once MIA_RACINE . '/app/lib/stocks.php'; $et = etat_stock($p); ?>
        <span class="stock stock-<?= $et ?>"><?= $et !== 'vert' ? '<span class="pastille pastille-' . $et . '"></span> ' : '' ?><?= e(stock_fr($p)) ?></span><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
