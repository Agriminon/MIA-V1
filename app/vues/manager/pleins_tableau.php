<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; ?>
<?php if (!$pleins): ?><p class="vide"><?= $onglet === 'a_valider' ? 'Aucun plein à valider.' : 'Aucun plein ici.' ?></p><?php else: ?>
<div class="tableau-boite"><table class="tableau tableau-travaux">
  <thead><tr><th>Date</th><th>Tracteur</th><th class="nombre">Litres</th><th>Citerne</th><th class="nombre">Compteur</th><th class="nombre" title="Litres ÷ heures depuis le plein précédent du même tracteur">Conso</th><th>Qui</th><th>Statut</th></tr></thead>
  <tbody>
  <?php foreach ($pleins as $p): $lien = url('plein', ['id' => $p['id']]); ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>">
      <td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(jour_court($p['date'])) ?></a></td>
      <td><?= e($p['tracteur_nom']) ?></td>
      <td class="nombre"><strong><?= e(nombre_fr($p['litres'], 0)) ?> L</strong></td>
      <td><?= e($p['citerne_nom'] ?? '') ?></td>
      <td class="nombre"><?= $p['compteur'] !== null ? e(nombre_fr($p['compteur'], 0)) . ' h' : '<span class="doux">—</span>' ?></td>
      <td class="nombre"><?= $p['conso_l_h'] !== null ? e(nombre_fr($p['conso_l_h'], 1)) . ' L/h' : '<span class="doux">—</span>' ?></td>
      <td><?= e($p['prenom'] ?? '') ?> <span class="doux"><?= e($p['initiales'] ?? '') ?></span></td>
      <td><?= $p['statut'] === 'valide' ? '<span class="doux">validé</span>' : etiquette('à valider') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if (!empty($totaux)): $cits = []; foreach ($totaux as $parC) $cits += array_flip(array_keys($parC)); $cits = array_keys($cits); sort($cits); ?>
  <h2 style="margin-top:20px">Litres par citerne et par mois</h2>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Mois</th><?php foreach ($cits as $c): ?><th class="nombre"><?= e($c) ?></th><?php endforeach; ?><th class="nombre">Total</th></tr></thead><tbody>
  <?php $mois = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin', '07' => 'juillet', '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
  foreach ($totaux as $m => $parC): ?><tr><td><?= e(ucfirst($mois[substr($m, 5, 2)]) . ' ' . substr($m, 0, 4)) ?></td><?php foreach ($cits as $c): ?><td class="nombre"><?= isset($parC[$c]) ? e(nombre_fr($parC[$c], 0)) . ' L' : '' ?></td><?php endforeach; ?><td class="nombre"><strong><?= e(nombre_fr(array_sum($parC), 0)) ?> L</strong></td></tr><?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php endif; ?>
