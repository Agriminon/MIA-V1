<?php require_once MIA_RACINE . '/app/lib/outils_lib.php'; $params = array_filter(['q' => $q, 'filtre' => $filtre !== 'actifs' ? $filtre : null]); ?>
<?php if (!$outils): ?><p class="vide">Aucun outil ici.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr>
    <th><?= colonne_triable('Nom', 'nom', 'outils', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Type de travail', 'type', 'outils', $params, $tri, $sens) ?></th>
    <th>Quantités</th>
    <th class="nombre"><?= colonne_triable('Prix de base', 'prix', 'outils', $params, $tri, $sens) ?></th>
    <th class="nombre">Options</th>
    <th>Facturation</th>
  </tr></thead>
  <tbody>
  <?php foreach ($outils as $o): ?>
    <tr class="cliquable" data-lien="<?= e(url('outil', ['id' => $o['id']])) ?>">
      <td><a href="<?= e(url('outil', ['id' => $o['id']])) ?>"><strong><?= e($o['nom']) ?></strong></a></td>
      <td><?= e($o['type_travail']) ?></td>
      <td><?= e($o['unites']) ?: '<span class="doux">aucune</span>' ?></td>
      <td class="nombre"><?= e(prix_fr($o['prix1'] !== null ? (float)$o['prix1'] : null, $o['unite1'])) ?></td>
      <td class="nombre"><?= (int)$o['nb_listes'] ?: '' ?></td>
      <td><?= $o['stats_seulement'] ? '<span class="doux">statistiques seulement</span>' : 'oui' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
