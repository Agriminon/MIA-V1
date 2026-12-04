<?php require_once MIA_RACINE . '/app/lib/parcelles.php'; $v = $valeurs; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Types de cultures</h1></div></header>
<div class="infos">
<section class="carte">
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Culture</th><th>Surnoms (dictée)</th><th></th></tr></thead><tbody>
  <?php foreach ($cultures as $c): ?>
    <tr<?= $c['archive_le'] ? ' class="doux"' : '' ?>>
      <td><?= pastille_culture($c['nom'], $c['couleur']) ?> <?= $c['archive_le'] ? etiquette('archivée', 'archive') : '' ?></td>
      <td class="doux"><?= e(str_replace("\n", ', ', (string)$c['surnoms'])) ?></td>
      <td class="boutons">
        <?php if (peut('parametres', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('parametres-cultures', ['id' => $c['id']])) ?>">Modifier</a><?php endif; ?>
        <?php if (peut('parametres', 'supprimer')): ?>
          <form method="post"<?= $c['archive_le'] ? '' : ' data-confirmer="Archiver cette culture ?"' ?>><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="<?= $c['archive_le'] ? 'desarchiver' : 'archiver' ?>"><button class="bouton bouton-petit"><?= $c['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php if (peut('parametres', !empty($v['id']) ? 'modifier' : 'ajouter')): ?>
<form method="post" class="carte formulaire">
  <h2><?= !empty($v['id']) ? 'Modifier la culture' : 'Nouvelle culture' ?></h2>
  <?= champ_csrf() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="id" value="<?= (int)($v['id'] ?? 0) ?>">
  <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="80"']) ?>
  <?= champ('couleur', 'Couleur', $v, $erreurs, ['type' => 'color', 'requis' => true]) ?>
  <?= champ('surnoms', 'Surnoms', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Un par ligne (« froment » = « blé »).']) ?>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><?php if (!empty($v['id'])): ?><a class="bouton" href="<?= e(url('parametres-cultures')) ?>">Annuler</a><?php endif; ?></div>
</form>
<?php endif; ?>
</div>
