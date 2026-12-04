<?php require_once MIA_RACINE . '/app/lib/parcelles.php'; $total = array_sum(array_column($parcelles, 'surface_ha')); ?>
<section class="carte">
  <div class="boutons" style="justify-content:space-between;margin-bottom:10px">
    <h2 style="margin:0">Parcelles</h2>
    <div class="boutons">
      <?php if ($parcelles): ?><a class="bouton" href="<?= e(url('carte-kml', ['client_id' => $c['id']])) ?>">Exporter la carte</a><?php endif; ?>
      <?php if (peut('parcelles', 'ajouter')): ?>
        <a class="bouton bouton-jaune" href="<?= e(url('parcelle-modifier', ['client_id' => $c['id']])) ?>">Nouvelle parcelle</a>
        <a class="bouton" href="<?= e(url('assolement-modifier', ['client_id' => $c['id']])) ?>">Nouvel assolement</a>
      <?php endif; ?>
    </div>
  </div>
  <?php if (!$parcelles): ?><p class="vide">Ce client n'a pas encore de parcelle.</p><?php else: ?>
  <form method="get" action="<?= e(url('')) ?>">
    <input type="hidden" name="p" value="assolement-modifier"><input type="hidden" name="client_id" value="<?= (int)$c['id'] ?>">
    <div class="tableau-boite"><table class="tableau" data-total-ha>
      <thead><tr><th><span class="cache">Choisir</span></th><th>Parcelle</th><th>Numéro</th><th class="nombre">Surface (ha)</th></tr></thead>
      <tbody>
      <?php foreach ($parcelles as $p): ?>
        <tr>
          <td><input type="checkbox" name="parcelles[]" value="<?= (int)$p['id'] ?>" data-ha="<?= e($p['surface_ha']) ?>" aria-label="Choisir <?= e($p['nom']) ?>"></td>
          <td><a href="<?= e(url('parcelle', ['id' => $p['id']])) ?>"><strong><?= e($p['nom']) ?></strong></a> <?= $p['nouveau'] ? etiquette('nouveau') : '' ?><br><span class="doux"><?= pastille_culture($p['culture_nom'], $p['culture_couleur']) ?></span></td>
          <td><?= e($p['numero']) ?></td>
          <td class="nombre"><?= e(nombre_fr($p['surface_ha'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td></td><td><strong>Total</strong></td><td></td><td class="nombre"><strong><?= e(nombre_fr($total)) ?> ha</strong></td></tr></tfoot>
    </table></div>
    <?php if (peut('parcelles', 'ajouter')): ?>
    <p class="boutons"><button class="bouton">Créer un assolement pour ces parcelles</button> <span class="doux" data-total-coche></span></p>
    <?php endif; ?>
  </form>
  <?php endif; ?>
</section>
