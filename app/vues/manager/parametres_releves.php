<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Types de relevé d'heures</h1></div></header>
<div class="infos">
<section class="carte">
  <div class="tableau-boite"><table class="tableau"><thead><tr><th class="nombre">Ordre</th><th>Type</th><th class="nombre">Relevés</th><th></th></tr></thead><tbody>
  <?php foreach ($types as $t): $n = (int)valeur('SELECT COUNT(*) FROM releves WHERE type_id = ?', [$t['id']]); ?>
    <tr<?= $t['archive_le'] ? ' class="doux"' : '' ?>>
      <td class="nombre"><?= (int)$t['ordre'] ?></td>
      <td><?= e($t['nom']) ?> <?= $t['archive_le'] ? etiquette('archivé', 'archive') : '' ?></td>
      <td class="nombre"><?= $n ?: '' ?></td>
      <td class="boutons">
        <?php if (peut('parametres', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('parametres-releves', ['id' => $t['id']])) ?>">Modifier</a><?php endif; ?>
        <?php if (peut('parametres', 'supprimer') && $t['nom'] !== 'Travail'): ?>
          <form method="post"<?= $t['archive_le'] ? '' : ' data-confirmer="Archiver ce type ? Il ne sera plus proposé."' ?>><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="bouton bouton-petit" name="action" value="<?= $t['archive_le'] ? 'desarchiver' : 'archiver' ?>"><?= $t['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <p class="aide">Le type « Travail » est celui des relevés envoyés par le téléphone.</p>
</section>
<?php if (peut('parametres', !empty($v['id']) ? 'modifier' : 'ajouter')): ?>
<form method="post" class="carte formulaire">
  <h2><?= !empty($v['id']) ? 'Modifier le type' : 'Nouveau type' ?></h2>
  <?= champ_csrf() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="id" value="<?= (int)($v['id'] ?? 0) ?>">
  <div class="champ"><label for="nom">Nom <span class="requis">*</span></label><input id="nom" name="nom" maxlength="60" required value="<?= e($v['nom'] ?? '') ?>"></div>
  <div class="champ"><label for="ordre">Ordre dans la liste</label><input id="ordre" name="ordre" type="number" min="0" value="<?= (int)($v['ordre'] ?? 0) ?>"></div>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><?php if (!empty($v['id'])): ?><a class="bouton" href="<?= e(url('parametres-releves')) ?>">Annuler</a><?php endif; ?></div>
</form>
<?php endif; ?>
</div>
