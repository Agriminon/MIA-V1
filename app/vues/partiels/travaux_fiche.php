<?php require_once MIA_RACINE . '/app/lib/travaux_bureau.php'; /** @var array $travaux */ ?>
<section class="carte">
  <h2>Travaux</h2>
  <?php if (!$travaux): ?><p class="vide">Aucun travail pour l'instant.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau tableau-travaux">
    <thead><tr><th>Début</th><th>Outil</th><th class="nombre">Quantité</th><th>Client</th><th>Ouvrier</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($travaux as $t): $lien = url('travail', ['id' => $t['id']]); ?>
      <tr class="cliquable" data-lien="<?= e($lien) ?>">
        <td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(debut_court($t['date_debut'])) ?></a></td>
        <td><strong><?= e($t['outil_nom']) ?></strong><?= $t['tracteur_nom'] ? '<br><span class="doux">' . e($t['tracteur_nom']) . '</span>' : '' ?></td>
        <td class="nombre"><?= e(quantite_fr($t['quantite1'])) ?></td>
        <td><?= e($t['client_nom']) ?></td>
        <td><?= e($t['ouvrier_initiales'] ?: $t['ouvrier_prenom']) ?></td>
        <td><?= $t['statut'] === 'valide' ? etiquette('validé', 'ok') . ($t['statut_facturation'] ? ' <span class="doux">' . e(STATUTS_FACTURATION[$t['statut_facturation']]) . '</span>' : '') : etiquette('à valider') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (count($travaux) >= 200): ?><p class="doux">Les 200 derniers travaux.</p><?php endif; ?>
  <?php endif; ?>
</section>
