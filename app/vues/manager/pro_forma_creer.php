<?php $ajout = peut('proforma', 'ajouter'); ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('proforma')) ?>">‹ Travaux à facturer</a></p>
  <h1>Pro forma pour <?= e($client['nom']) ?></h1></div></header>
<?php if (!$travaux): ?><section class="carte"><p class="vide">Plus aucun travail à facturer pour ce client.</p></section><?php else: ?>
<form method="post" class="carte" data-pro-forma-creer>
  <?= champ_csrf() ?><input type="hidden" name="client" value="<?= (int)$client['id'] ?>">
  <p class="aide">Tout est coché. Décochez ce qui doit attendre une prochaine pro forma. Les lignes de chaque travail sont copiées : vous pourrez les corriger sur la pro forma sans toucher au travail.</p>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th><input type="checkbox" checked aria-label="Tout cocher" data-tout-cocher></th><th>Date</th><th>Travail</th><th>Chez</th><th>Parcelles</th><th>Lignes</th><th class="nombre">Total HT</th></tr></thead>
    <tbody>
    <?php foreach ($travaux as $t): ?>
      <tr>
        <td><input type="checkbox" name="travaux[]" value="<?= (int)$t['id'] ?>" checked aria-label="Bon <?= (int)$t['id'] ?>" data-total="<?= e((string)$t['total']) ?>"></td>
        <td><?= e(date_fr($t['date_debut'])) ?></td>
        <td><a href="<?= e(url('travail', ['id' => $t['id']])) ?>"><?= e((string)$t['outil_nom']) ?></a> <span class="doux">bon <?= (int)$t['id'] ?></span></td>
        <td><?= $t['client_nom'] !== $client['nom'] ? e((string)$t['client_nom']) : '<span class="doux">même client</span>' ?></td>
        <td><?= e((string)$t['parcelles']) ?></td>
        <td><?php foreach ($t['lignes'] as $l): ?><div class="doux"><?= e($l['description']) ?> : <?= e(nombre_fr($l['quantite'], 2)) ?> <?= e((string)$l['unite']) ?> × <?= e(montant((float)$l['prix_unitaire'])) ?> €</div><?php endforeach; ?>
          <?= !$t['lignes'] ? etiquette('aucun prix', 'alerte') : '' ?></td>
        <td class="nombre"><?= e(montant((float)$t['total'])) ?> €</td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="6" class="nombre">Total coché</td><td class="nombre"><strong data-total-coche><?= e(montant(array_sum(array_column($travaux, 'total')))) ?> €</strong></td></tr></tfoot>
  </table></div>
  <?php if ($ajout): ?><div class="boutons"><button class="bouton bouton-jaune">Créer la pro forma</button></div><?php endif; ?>
</form>
<?php endif; ?>
