<?php require_once MIA_RACINE . '/app/lib/releves.php'; ?>
<?php if (!$releves): ?><p class="vide"><?= $onglet === 'a_valider' ? 'Aucun relevé à valider.' : 'Aucun relevé ici.' ?></p><?php else: ?>
<div class="tableau-boite"><table class="tableau tableau-travaux">
  <thead><tr><th>Date</th><th>Ouvrier</th><th>Type</th><th>Début</th><th>Fin</th><th class="nombre">Pause</th><th class="nombre">Durée</th><th class="nombre" title="Total des durées de ses travaux ce jour-là">Travaux ce jour</th><th>Commentaire</th></tr></thead>
  <tbody>
  <?php foreach ($releves as $r): $lien = url('releve', ['id' => $r['id']]); $ecart = $r['travaux_min'] !== null && $r['duree_min'] !== null && abs((int)$r['travaux_min'] - (int)$r['duree_min']) > 60; ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>">
      <td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(jour_court($r['date'])) ?></a></td>
      <td><?= e($r['prenom']) ?> <span class="doux"><?= e($r['initiales']) ?></span></td>
      <td><?= $r['type_nom'] === 'Travail' ? e($r['type_nom']) : etiquette($r['type_nom'], 'archive') ?></td>
      <td><?= $r['debut'] ? e(date('H:i', strtotime($r['debut']))) : '' ?></td>
      <td><?= $r['fin'] ? e(date('H:i', strtotime($r['fin']))) . (substr($r['fin'], 0, 10) > $r['date'] ? ' <span class="doux">+1 j</span>' : '') : '' ?></td>
      <td class="nombre"><?= (int)$r['pause_min'] ? (int)$r['pause_min'] . ' min' : '' ?></td>
      <td class="nombre"><strong><?= e(duree_fr($r['duree_min'] !== null ? (int)$r['duree_min'] : null)) ?></strong></td>
      <td class="nombre<?= $ecart ? ' manque' : ' doux' ?>"<?= $ecart ? ' title="Écart de plus d\'une heure avec les travaux encodés"' : '' ?>><?= $r['travaux_min'] !== null ? e(duree_fr((int)$r['travaux_min'])) : '—' ?></td>
      <td class="doux"><?= e(mb_strimwidth((string)$r['commentaire'], 0, 50, '…')) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if (!empty($totaux)): ?>
  <h2 style="margin-top:20px">Total des heures</h2>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Ouvrier</th><?php $typesVus = []; foreach ($totaux as $parType) $typesVus += array_flip(array_keys($parType)); $typesVus = array_keys($typesVus); foreach ($typesVus as $ty): ?><th class="nombre"><?= e($ty) ?></th><?php endforeach; ?><th class="nombre">Total</th></tr></thead><tbody>
  <?php foreach ($totaux as $nom => $parType): ?><tr><td><?= e($nom) ?></td><?php foreach ($typesVus as $ty): ?><td class="nombre"><?= isset($parType[$ty]) ? e(duree_fr($parType[$ty])) : '' ?></td><?php endforeach; ?><td class="nombre"><strong><?= e(duree_fr(array_sum($parType))) ?></strong></td></tr><?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php endif; ?>
