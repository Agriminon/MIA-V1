<?php require_once MIA_RACINE . '/app/lib/produits.php'; $v = $valeurs; ?>
<header class="entete"><h1>Stocks</h1></header>
<?= sous_menu_stocks('produits-categories') ?>
<div class="infos">
<section class="carte">
  <p class="aide">L'ordre est celui des gros boutons sur le téléphone du chauffeur.</p>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th class="nombre">Ordre</th><th>Catégorie</th><th class="nombre">Produits</th><th></th></tr></thead><tbody>
  <?php foreach ($categories as $c): ?>
    <tr<?= $c['archive_le'] ? ' class="doux"' : '' ?>>
      <td class="nombre"><?= (int)$c['ordre'] ?></td>
      <td><?= pastille_categorie($c['nom'], $c['couleur']) ?> <?= $c['archive_le'] ? etiquette('archivée', 'archive') : '' ?></td>
      <td class="nombre"><a href="<?= e(url('stocks', ['categorie' => $c['id']])) ?>"><?= (int)$c['nb_produits'] ?></a></td>
      <td class="boutons">
        <?php if (peut('produits', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('produits-categories', ['id' => $c['id']])) ?>">Modifier</a><?php endif; ?>
        <?php if (peut('produits', 'supprimer')): ?>
          <form method="post"<?= $c['archive_le'] ? '' : ' data-confirmer="Archiver cette catégorie ?"' ?>><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="<?= $c['archive_le'] ? 'desarchiver' : 'archiver' ?>"><button class="bouton bouton-petit"><?= $c['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php if (peut('produits', !empty($v['id']) ? 'modifier' : 'ajouter')): ?>
<form method="post" class="carte formulaire">
  <h2><?= !empty($v['id']) ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h2>
  <?= champ_csrf() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="id" value="<?= (int)($v['id'] ?? 0) ?>">
  <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="60"']) ?>
  <?= champ('ordre', 'Ordre', $v, $erreurs, ['requis' => true, 'attrs' => 'inputmode="numeric"', 'aide' => 'Plus petit = plus haut sur le mobile.']) ?>
  <?= champ('couleur', 'Couleur', $v, $erreurs, ['type' => 'color', 'aide' => 'Pour reconnaître le bouton avec des gants.']) ?>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><?php if (!empty($v['id'])): ?><a class="bouton" href="<?= e(url('produits-categories')) ?>">Annuler</a><?php endif; ?></div>
</form>
<?php endif; ?>
</div>
