<?php require_once MIA_RACINE . '/app/lib/exports.php'; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('personnel')) ?>">‹ Personnel</a></p><h1>Heures par ouvrier</h1></div><?= bouton_export() ?></header>
<section class="carte">
  <p class="aide">Relevés : heures pointées (relevés d'heures). Travaux : durée des travaux encodés. Un grand écart entre les deux mérite un coup d'œil.</p>
  <?php if (!$heures): ?><p class="vide">Aucune heure sur ces périodes.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th rowspan="2">Ouvrier</th><?php foreach ($periodes as [$lib, $du, $au]): ?><th colspan="2" class="nombre" title="<?= e(date_fr($du) . ' au ' . date_fr($au)) ?>"><?= e($lib) ?></th><?php endforeach; ?></tr>
      <tr><?php foreach ($periodes as $_): ?><th class="nombre">Relevés</th><th class="nombre">Travaux</th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($heures as $l): ?><tr><td><a href="<?= e(url('personne', ['id' => $l['id'], 'onglet' => 'statistiques'])) ?>"><?= e($l['nom']) ?></a></td>
      <?php foreach ($periodes as $k => $_): ?><td class="nombre"><?= e(heures_fr($l[$k . '_releves'])) ?></td><td class="nombre doux"><?= e(heures_fr($l[$k . '_travaux'])) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
