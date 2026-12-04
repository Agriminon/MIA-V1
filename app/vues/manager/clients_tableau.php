<?php $params = array_filter(['q' => $q, 'filtre' => $filtre !== 'actifs' ? $filtre : null]); ?>
<?php if (!$clients): ?>
  <p class="vide"><?= $q !== '' ? 'Aucun client ne correspond à « ' . e($q) . ' ».' : 'Aucun client ici.' ?></p>
<?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr>
    <th><?= colonne_triable('Nom', 'nom', 'clients', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Localité', 'localite', 'clients', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Téléphone', 'telephone', 'clients', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Type TVA', 'type_tva', 'clients', $params, $tri, $sens) ?></th>
    <th class="nombre"><?= colonne_triable('Parcelles', 'parcelles', 'clients', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Dernier travail', 'dernier_travail', 'clients', $params, $tri, $sens) ?></th>
  </tr></thead>
  <tbody>
  <?php foreach ($clients as $c): ?>
    <tr class="cliquable" data-lien="<?= e(url('client', ['id' => $c['id']])) ?>">
      <td><a href="<?= e(url('client', ['id' => $c['id']])) ?>"><strong><?= e($c['nom']) ?></strong></a>
        <?= $c['nouveau'] ? etiquette('nouveau') : '' ?></td>
      <td><?= e($c['localite']) ?></td>
      <td><?= e($c['telephone']) ?></td>
      <td><?= e($c['type_tva_libelle']) ?></td>
      <td class="nombre"><?= $c['nb_parcelles'] === null ? '' : (int)$c['nb_parcelles'] . ' · ' . e(nombre_fr($c['ha_parcelles'])) . ' ha' ?></td>
      <td><?= e(date_fr($c['dernier_travail'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if (count($clients) >= 200): ?><p class="aide">Seuls les 200 premiers sont affichés : affinez la recherche.</p><?php endif; ?>
<?php endif; ?>
