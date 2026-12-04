<?php $modif = peut('produits', 'modifier'); ?>
<header class="entete"><h1>Stocks</h1></header>
<?= sous_menu_stocks('stock-inventaire') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="filtres-travaux">
    <input type="hidden" name="p" value="stock-inventaire">
    <label>Catégorie à compter<select name="categorie" onchange="this.form.submit()"><option value="">Choisir…</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $categorie === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></label>
  </form>
  <?php if (!$categorie): ?>
    <p class="vide">Choisissez une catégorie. Mia affiche le stock calculé, vous tapez le stock compté, Mia crée les corrections.</p>
    <?php if ($derniers): ?><h2>Derniers inventaires</h2><ul><?php foreach ($derniers as $d): ?><li><?= e(date_fr($d['date'])) ?> : <?= (int)$d['n'] ?> correction(s)</li><?php endforeach; ?></ul><?php endif; ?>
  <?php elseif (!$produits): ?><p class="vide">Aucun produit suivi en stock dans cette catégorie.</p>
  <?php else: ?>
  <form method="post" data-inventaire data-confirmer="Créer les corrections pour les écarts ?">
    <?= champ_csrf() ?><input type="hidden" name="categorie" value="<?= (int)$categorie ?>">
    <div class="tableau-boite"><table class="tableau">
      <thead><tr><th>Produit</th><th>Emplacement</th><th class="nombre">Stock calculé</th><th class="nombre">Stock compté</th><th class="nombre">Écart</th></tr></thead>
      <tbody>
      <?php foreach ($produits as $p): ?>
        <tr><td><strong><?= e($p['nom']) ?></strong></td><td><?= e($p['emplacement'] ?? '') ?></td>
          <td class="nombre" data-calcule="<?= e((float)$p['stock_actuel']) ?>"><?= e(stock_fr($p)) ?></td>
          <td class="nombre"><input class="champ-court" name="compte[<?= (int)$p['id'] ?>]" inputmode="decimal" placeholder="—" aria-label="Stock compté de <?= e($p['nom']) ?>"<?= $modif ? '' : ' disabled' ?>> <?= e($p['unite_stock']) ?></td>
          <td class="nombre" data-ecart></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="aide">Laissez vide ce que vous n'avez pas compté : rien ne change pour ce produit.</p>
    <?php if ($modif): ?><div class="grille-champs">
      <div class="champ"><label for="date">Date de l'inventaire</label><input id="date" type="date" name="date" value="<?= e(date('Y-m-d')) ?>"></div>
      <div class="champ"><label for="commentaire">Commentaire</label><input id="commentaire" name="commentaire" maxlength="500" placeholder="Inventaire de fin d'année"></div>
    </div><div class="boutons"><button class="bouton bouton-jaune">Créer les corrections</button></div><?php endif; ?>
  </form>
  <?php endif; ?>
</section>
