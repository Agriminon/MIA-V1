<?php /** @var array $historique */ ?>
<section class="carte">
  <h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Quand</th><th>Qui</th><th>Quoi</th><th>Avant</th><th>Après</th></tr></thead>
    <tbody>
    <?php foreach ($historique as $h): ?>
      <tr>
        <td><?= e(date_fr($h['le'], true)) ?></td>
        <td><?= e($h['auteur'] ?? 'MIA') ?></td>
        <td><?= e($h['action']) ?><?= $h['champ'] ? ' · ' . e(libelle_champ($h['champ'])) : '' ?></td>
        <td class="doux"><?= e(mb_strimwidth((string)$h['ancienne_valeur'], 0, 80, '…')) ?></td>
        <td><?= e(mb_strimwidth((string)$h['nouvelle_valeur'], 0, 80, '…')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
