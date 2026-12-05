<?php require_once MIA_RACINE . '/app/lib/statistiques.php'; [$du, $au] = periode_stats(); $stats = statistiques_fiche($fiche, $id, $du, $au);
$tot = ['nb' => 0] + array_fill_keys(array_keys(COLONNES_STATS), 0);
foreach ($stats as $s) foreach ($tot as $k => $_) $tot[$k] += (int)$s[$k];
$moisFr = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre']; ?>
<section class="carte">
  <form method="get" class="boutons">
    <?php foreach ($_GET as $k => $v): if (in_array($k, ['du', 'au'], true) || is_array($v)) continue; ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <label>Du <input type="date" name="du" value="<?= e($du) ?>"></label> <label>Au <input type="date" name="au" value="<?= e($au) ?>"></label>
    <button class="bouton">Afficher</button>
    <a class="bouton" href="<?= e(url('statistiques', ['fiche' => $fiche, 'id' => $id, 'du' => $du, 'au' => $au, 'format' => 'csv'])) ?>">Exporter (Excel)</a>
  </form>
  <p class="aide">Travaux validés seulement. Heures non facturées = durée des travaux « non facturables ».</p>
  <?php if (!$stats): ?><p class="vide">Aucun travail validé sur cette période.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Mois</th><th class="nombre">Travaux</th><?php foreach (COLONNES_STATS as $l): ?><th class="nombre"><?= e($l) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($stats as $s): ?><tr><td><?= e(ucfirst($moisFr[(int)substr($s['mois'], 5)]) . ' ' . substr($s['mois'], 0, 4)) ?></td><td class="nombre"><?= (int)$s['nb'] ?></td>
      <?php foreach (COLONNES_STATS as $k => $l): ?><td class="nombre"><?= e(heures_fr($s[$k])) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
    <tfoot><tr><td><strong>Total</strong></td><td class="nombre"><strong><?= $tot['nb'] ?></strong></td><?php foreach (COLONNES_STATS as $k => $l): ?><td class="nombre"><strong><?= e(heures_fr($tot[$k])) ?></strong></td><?php endforeach; ?></tr></tfoot>
  </table></div>
  <?php endif; ?>
</section>
