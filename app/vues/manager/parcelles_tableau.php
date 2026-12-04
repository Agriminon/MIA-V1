<?php
require_once MIA_RACINE . '/app/lib/parcelles.php';
$params = array_filter(['q' => $q, 'client_id' => $filtres['client_id'], 'culture_id' => $filtres['culture_id'], 'statut' => $filtres['statut'] !== 'actives' ? $filtres['statut'] : null]);
$total = array_sum(array_column($parcelles, 'surface_ha'));
?>
<?php if (!$parcelles): ?>
  <p class="vide">Aucune parcelle ici.</p>
<?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr>
    <th><?= colonne_triable('Client', 'client', 'parcelles', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Nom', 'nom', 'parcelles', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Numéro', 'numero', 'parcelles', $params, $tri, $sens) ?></th>
    <th class="nombre"><?= colonne_triable('Surface (ha)', 'surface', 'parcelles', $params, $tri, $sens) ?></th>
    <th><?= colonne_triable('Culture actuelle', 'culture', 'parcelles', $params, $tri, $sens) ?></th>
    <th>Contour</th>
  </tr></thead>
  <tbody>
  <?php foreach ($parcelles as $p): ?>
    <tr class="cliquable" data-lien="<?= e(url('parcelle', ['id' => $p['id']])) ?>">
      <td><a href="<?= e(url('client', ['id' => $p['client_id'], 'onglet' => 'parcelles'])) ?>"><?= e($p['client_nom']) ?></a></td>
      <td><a href="<?= e(url('parcelle', ['id' => $p['id']])) ?>"><strong><?= e($p['nom']) ?></strong></a> <?= $p['nouveau'] ? etiquette('nouveau') : '' ?></td>
      <td><?= e($p['numero']) ?></td>
      <td class="nombre"><?= e(nombre_fr($p['surface_ha'])) ?></td>
      <td><?= pastille_culture($p['culture_nom'], $p['culture_couleur']) ?></td>
      <td><?= $p['a_contour'] ? 'oui' : 'non' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><td colspan="3"><strong><?= count($parcelles) ?> parcelles</strong></td><td class="nombre"><strong><?= e(nombre_fr($total)) ?></strong></td><td colspan="2"></td></tr></tfoot>
</table></div>
<?php endif; ?>
