<?php require_once MIA_RACINE . '/app/lib/proforma.php'; ?>
<?php if (!$liste): ?><p class="vide">Aucune pro forma ici.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr><th>N°</th><th>Date</th><th>Client</th><th class="nombre">Travaux</th><th class="nombre">Total HT</th><th class="nombre">Total TVAC</th><th>Échéance</th><th>Statut</th></tr></thead>
  <tbody>
  <?php foreach ($liste as $p): $lien = url('pro-forma', ['id' => $p['id']]); ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>">
      <td><a href="<?= e($lien) ?>"><strong><?= (int)$p['id'] ?></strong></a></td>
      <td><?= e(date_fr($p['date'])) ?></td>
      <td><?= e($p['client_nom']) ?></td>
      <td class="nombre"><?= (int)$p['nb_travaux'] ?></td>
      <td class="nombre"><?= e(montant((float)$p['total_ht'])) ?> €</td>
      <td class="nombre"><?= e(montant((float)$p['total_ttc'])) ?> €</td>
      <td><?= e(date_fr($p['echeance'])) ?></td>
      <td><?= etiquette_statut_pro_forma($p) ?><?= $p['archive_le'] ? ' <span class="doux">' . e((string)$p['motif_archive']) . '</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
