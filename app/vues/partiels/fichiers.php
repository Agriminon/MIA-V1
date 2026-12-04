<?php /** @var array $fichiers @var string $module */ ?>
<section class="carte">
  <h2>Fichiers</h2>
  <?php if (peut($module, 'modifier')): ?>
  <form method="post" enctype="multipart/form-data" class="boutons">
    <?= champ_csrf() ?><input type="hidden" name="action" value="envoyer_fichier">
    <label class="cache" for="fichier-envoi">Fichier</label>
    <input id="fichier-envoi" type="file" name="fichier" required>
    <button class="bouton bouton-jaune">Ajouter le fichier</button>
  </form>
  <p class="aide">PDF, photos, Word, Excel, KML. 20 Mo maximum.</p>
  <?php endif; ?>
  <?php if (!$fichiers): ?><p class="vide">Pas encore de fichier.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Fichier</th><th>Ajouté le</th><th>Par</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($fichiers as $f): ?>
      <tr>
        <td><a href="<?= e(url('fichier', ['id' => $f['id']])) ?>"><?= e($f['nom_origine']) ?></a> <span class="doux"><?= e(nombre_fr($f['taille'] / 1024, 0)) ?> Ko</span></td>
        <td><?= e(date_fr($f['cree_le'], true)) ?></td>
        <td><?= e($f['auteur'] ?? '') ?></td>
        <td><?php if (peut($module, 'supprimer')): ?><form method="post" data-confirmer="Archiver ce fichier ?"><?= champ_csrf() ?><input type="hidden" name="action" value="archiver_fichier"><input type="hidden" name="fichier_id" value="<?= (int)$f['id'] ?>"><button class="bouton bouton-petit">Archiver</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
