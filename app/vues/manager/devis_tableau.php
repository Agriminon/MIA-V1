<?php require_once MIA_RACINE . '/app/lib/devis.php'; ?>
<?php if (!$devis): ?><p class="vide">Aucun devis ici.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau tableau-travaux">
  <thead><tr><th>Numéro</th><th>Date</th><th>Client</th><th>Demande</th><th>De</th><th class="nombre">Total HT</th><th>Statut</th></tr></thead>
  <tbody>
  <?php foreach ($devis as $d): $lien = url('devis', ['id' => $d['id']]); ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>">
      <td class="sans-retour"><a href="<?= e($lien) ?>"><?= $d['numero'] ? e($d['numero']) : '<span class="doux">à numéroter</span>' ?></a></td>
      <td><?= e(jour_court($d['date'])) ?></td>
      <td><?= e($d['client_nom'] ?? '') ?></td>
      <td class="doux"><?= e(mb_strimwidth((string)$d['texte_chauffeur'], 0, 60, '…')) ?></td>
      <td><?= e($d['auteur_prenom'] ?? '') ?><?= $d['source'] === 'mobile' ? ' <span class="doux">(mobile)</span>' : '' ?></td>
      <td class="nombre"><?= $d['total_ht'] !== null ? e(nombre_fr($d['total_ht'], 2)) . ' €' : ($d['prix_global'] !== null ? '<span class="doux">' . e(nombre_fr($d['prix_global'], 2)) . ' € ?</span>' : '') ?></td>
      <td><?= etiquette_statut_devis($d['statut']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
