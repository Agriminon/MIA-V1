<?php if (!$mouvements): ?><p class="vide"><?= $type === 'sortie' ? 'Aucune sortie.' : 'Aucune entrée.' ?></p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr><th>Date</th><th>Produit</th><th class="nombre">Quantité</th>
    <?php if ($type === 'entree'): ?><th>Fournisseur</th><th class="nombre">Prix d'achat</th><?php else: ?><th>Motif</th><th>Destinataire</th><?php endif; ?>
    <th>Lot</th><th>Encodé par</th></tr></thead>
  <tbody>
  <?php foreach ($mouvements as $m): $lien = url('stock-mouvement', ['id' => $m['id']]); ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>">
      <td><a href="<?= e($lien) ?>"><?= e(date_fr($m['date'])) ?></a></td>
      <td><strong><?= e($m['produit_nom']) ?></strong><?= $m['archive_le'] ? ' ' . etiquette('archivé', 'archive') : '' ?></td>
      <td class="nombre"><?= e(nombre_court(abs((float)$m['quantite']))) ?> <?= e($m['unite_stock']) ?></td>
      <?php if ($type === 'entree'): ?>
        <td><?= e($m['fournisseur_nom'] ?? '') ?></td>
        <td class="nombre"><?= $m['prix_achat'] !== null ? e(nombre_fr((float)$m['prix_achat'], 2)) . ' €/' . e($m['unite_stock']) : '' ?></td>
      <?php else: ?><td><?= e($m['motif'] ?? '') ?></td><td><?= e($m['destinataire'] ?? '') ?></td><?php endif; ?>
      <td><?= e($m['lot'] ?? '') ?></td>
      <td class="doux"><?= e($m['auteur'] ?? '') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
