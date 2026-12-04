<?php require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; $realises = $onglet !== 'a_valider'; ?>
<?php if (!$travaux): ?><p class="vide"><?= $onglet === 'a_valider' ? 'Aucun travail à valider. Les envois des chauffeurs arrivent ici tout seuls.' : 'Aucun travail ici.' ?></p><?php else: ?>
<p class="doux"><?= count($travaux) ?> <?= count($travaux) > 1 ? 'travaux' : 'travail' ?></p>
<div class="tableau-boite"><table class="tableau tableau-travaux">
  <thead><tr>
    <th>Début</th><th>Outil</th><th class="nombre">Quantité</th><th>Client</th><th>Ouvrier</th><th>Remarques</th>
    <?php if ($realises): ?><th>Validé le</th><th><?= $onglet === 'archives' ? 'Motif' : 'Facturation' ?></th><?php endif; ?>
  </tr></thead>
  <tbody>
  <?php foreach ($travaux as $t): $lien = url('travail', ['id' => $t['id']]); ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>" data-id="<?= (int)$t['id'] ?>">
      <td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(debut_court($t['date_debut'])) ?: '<span class="doux">sans date</span>' ?></a></td>
      <td><?php if ($t['outil_id']): ?><a href="<?= e(url('outil', ['id' => $t['outil_id']])) ?>"><strong><?= e($t['outil_nom']) ?></strong></a><?php else: ?><span class="manque">outil ?</span><?php endif; ?>
        <?php if ($t['tracteur_id']): ?><br><a class="doux" href="<?= e(url('tracteur', ['id' => $t['tracteur_id']])) ?>"><?= e($t['tracteur_nom']) ?></a><?php endif; ?></td>
      <td class="nombre"><?= e(quantite_fr($t['quantite1'])) ?></td>
      <td><?= $t['client_id'] ? e($t['client_nom']) : '<span class="manque">client ?</span>' ?> <?= $t['client_nouveau'] ? etiquette('nouveau') : '' ?></td>
      <td><?php if ($t['ouvrier_id']): ?><a href="<?= e(url('personne', ['id' => $t['ouvrier_id']])) ?>" title="<?= e($t['ouvrier_prenom']) ?>"><?= e($t['ouvrier_initiales'] ?: $t['ouvrier_prenom']) ?></a><?php endif; ?></td>
      <td class="doux"><?= e(mb_strimwidth((string)$t['remarque'], 0, 60, '…')) ?></td>
      <?php if ($realises): ?>
        <td><?= e(date_fr($t['valide_le'])) ?></td>
        <td><?= $onglet === 'archives' ? e($t['motif_archive']) : ($t['statut_facturation'] ? e(STATUTS_FACTURATION[$t['statut_facturation']]) : '') ?></td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
