<?php if (!$personnes): ?><p class="vide">Personne ici.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr><th>Nom</th><th>Initiales</th><th>Fonction</th><th>Accès à Mia</th><th>Dernière connexion</th></tr></thead>
  <tbody>
  <?php foreach ($personnes as $p): ?>
    <tr class="cliquable" data-lien="<?= e(url('personne', ['id' => $p['id']])) ?>">
      <td><span class="pastille" style="background:<?= e($p['couleur'] ?: '#B9BAB3') ?>" aria-hidden="true"></span> <a href="<?= e(url('personne', ['id' => $p['id']])) ?>"><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong></a></td>
      <td><?= e($p['initiales']) ?></td>
      <td><?= e($p['fonction']) ?></td>
      <td><?= $p['utilisateur_id'] ? e(ROLES[$p['role']] ?? $p['role']) . ($p['actif'] ? '' : ' ' . etiquette('désactivé', 'archive')) : '<span class="doux">aucun</span>' ?></td>
      <td><?= $p['derniere_connexion'] ? e(date_fr($p['derniere_connexion'])) : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
