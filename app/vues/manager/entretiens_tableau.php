<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; ?>
<?php if ($onglet === 'a_faire'): ?>
  <?php if (!$a_faire): ?><p class="vide">Rien à faire pour l'instant. Ajoutez un plan d'entretien sur la fiche d'un tracteur ou d'un outil (onglet Entretiens).</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th></th><th>Matériel</th><th>Entretien</th><th>Fréquence</th><th>Dernier fait</th><th>Prochain</th><th></th></tr></thead><tbody>
    <?php foreach ($a_faire as $p): $et = $p['etat']; $lien = materiel_url($p['materiel_type'], (int)$p['materiel_id']); ?>
      <tr class="cliquable" data-lien="<?= e($lien) ?>">
        <td><?= pastille_echeance($et['couleur']) ?></td>
        <td class="sans-retour"><a href="<?= e($lien) ?>"><?= e($p['materiel_nom']) ?></a> <span class="doux"><?= e(MATERIEL_TYPES[$p['materiel_type']]) ?></span></td>
        <td><?= e($p['type_nom']) ?></td>
        <td class="doux"><?= e(texte_frequence($p)) ?></td>
        <td><?= e(date_fr($et['dernier_date'])) ?><?= $et['dernier_compteur'] !== null ? ' <span class="doux">à ' . e(nombre_fr($et['dernier_compteur'], 0)) . ' h</span>' : '' ?></td>
        <td><strong<?= $et['couleur'] === 'rouge' ? ' class="manque"' : '' ?>><?= e($et['texte']) ?></strong></td>
        <td><?php if (peut('entretiens', 'ajouter')): ?><a class="bouton bouton-petit" href="<?= e(url('entretien', ['materiel' => $p['materiel_type'] . ':' . $p['materiel_id'], 'type_id' => $p['type_id']])) ?>">Encoder</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
<?php elseif (!$entretiens): ?><p class="vide"><?= $onglet === 'a_valider' ? 'Aucun entretien à valider.' : 'Aucun entretien ici.' ?></p>
<?php else: ?>
<div class="tableau-boite"><table class="tableau tableau-travaux">
  <thead><tr><th>Date</th><th>Matériel</th><th>Entretien</th><th>Qui</th><th class="nombre">Compteur</th><th>Produits</th><th class="nombre">Coût</th><th>Remarque</th></tr></thead>
  <tbody>
  <?php foreach ($entretiens as $x): $lien = url('entretien', ['id' => $x['id']]); ?>
    <tr class="cliquable" data-lien="<?= e($lien) ?>">
      <td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(jour_court($x['date'])) ?></a><?= $x['debut'] ? ' <span class="doux">' . e(date('H:i', strtotime($x['debut']))) . '</span>' : '' ?></td>
      <td><?= e($x['materiel_nom']) ?></td>
      <td><?= e($x['type_nom']) ?><?= !$x['plan_id'] ? '' : ' <span class="doux" title="Fait partie du plan d\'entretien">· plan</span>' ?></td>
      <td><?= e($x['prenom'] ?? '') ?> <span class="doux"><?= e($x['initiales'] ?? '') ?></span></td>
      <td class="nombre"><?= $x['compteur'] !== null ? e(nombre_fr($x['compteur'], 0)) . ' h' : '' ?></td>
      <td class="doux"><?= e(mb_strimwidth((string)$x['produits_noms'], 0, 50, '…')) ?></td>
      <td class="nombre"><?= $x['cout'] !== null ? e(nombre_fr($x['cout'], 2)) . ' €' : '' ?></td>
      <td class="doux"><?= e(mb_strimwidth((string)$x['remarque'], 0, 50, '…')) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
