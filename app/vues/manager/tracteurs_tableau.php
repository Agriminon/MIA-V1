<?php require_once MIA_RACINE . '/app/lib/tracteurs.php'; $params = array_filter(['q' => $q, 'filtre' => $filtre]); ?>
<?php if (!$tracteurs): ?><p class="vide">Aucun tracteur ici.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr>
    <th><?= colonne_triable('Nom', 'nom', 'tracteurs', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Marque', 'marque', 'tracteurs', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Année', 'annee', 'tracteurs', $params, $tri, $sens) ?></th>
    <th class="nombre"><?= colonne_triable('Compteur (h)', 'compteur', 'tracteurs', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('État', 'etat', 'tracteurs', $params, $tri, $sens) ?></th>
    <th>Dernier chauffeur</th>
    <th><?= colonne_triable('Dernier travail', 'dernier_travail', 'tracteurs', $params, $tri, $sens) ?></th>
  </tr></thead>
  <tbody>
  <?php foreach ($tracteurs as $t): ?>
    <tr class="cliquable" data-lien="<?= e(url('tracteur', ['id' => $t['id']])) ?>">
      <td><a href="<?= e(url('tracteur', ['id' => $t['id']])) ?>"><strong><?= e($t['nom']) ?></strong></a> <span class="doux"><?= e(GENRES_TRACTEUR[$t['genre']] !== 'Tracteur' ? GENRES_TRACTEUR[$t['genre']] : '') ?></span></td>
      <td><?= e($t['marque_nom']) ?> <span class="doux"><?= e($t['modele']) ?></span></td>
      <td><?= e($t['annee']) ?></td>
      <td class="nombre"><?= $t['compteur_h'] !== null ? e(nombre_fr($t['compteur_h'], 0)) : '' ?></td>
      <td><?= $t['archive_le'] ? etiquette('archivé', 'archive') : pastille_etat($t['etat']) ?></td>
      <td><?= e($t['dernier_chauffeur']) ?></td>
      <td><?= e(date_fr($t['dernier_travail'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
