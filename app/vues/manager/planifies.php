<header class="entete">
  <div><p class="date-du-jour">Travaux</p><h1>Travaux planifiés</h1></div>
  <div class="entete-actions">
    <a class="bouton" href="<?= e(url('planning')) ?>">Voir le planning</a>
    <?php if (peut('travaux_planifies', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('chantier')) ?>">Nouveau chantier</a><?php endif; ?>
  </div>
</header>
<?= sous_menu_travaux('planifies', nb_a_valider()) ?>
<form class="filtres-travaux" method="get">
  <input type="hidden" name="p" value="planifies">
  <label>Du<input type="date" name="du" value="<?= e($du) ?>"></label>
  <label>Au<input type="date" name="au" value="<?= e($au) ?>"></label>
  <label>Ouvrier<select name="ouvrier"><option value="">Tous</option>
    <?php foreach ($ouvriers as $o): ?><option value="<?= $o['id'] ?>"<?= $ouvrier === $o['id'] ? ' selected' : '' ?>><?= e($o['nom']) ?></option><?php endforeach; ?></select></label>
  <button class="bouton">Filtrer</button>
</form>
<section class="carte">
<?php if (!$liste): ?><p class="vide">Aucun chantier sur cette période.</p><?php else: ?>
<div class="tableau-boite"><table class="tableau">
  <thead><tr><th>Date</th><th>Heures</th><th>Ouvrier</th><th>Client</th><th>Outil</th><th>Tracteur</th><th>Consignes</th><th>État</th></tr></thead>
  <tbody>
  <?php foreach ($liste as $c): $alerte = $conflits[(int)$c['id']] ?? null; ?>
    <tr class="cliquable" data-lien="<?= e(url('chantier', ['id' => $c['id']])) ?>">
      <td><a href="<?= e(url('chantier', ['id' => $c['id']])) ?>"><?= e(jour_semaine($c['date']) . ' ' . date('d/m', strtotime($c['date']))) ?></a></td>
      <td><?= e(substr($c['debut_prevu'], 0, 5) . '–' . substr($c['fin_prevue'], 0, 5)) ?></td>
      <td><span class="pastille" style="background:<?= e($c['ouvrier_couleur'] ?: '#B9BAB3') ?>"></span> <?= e($c['ouvrier_prenom']) ?></td>
      <td><?= e($c['client_nom']) ?><?= $c['client_nouveau'] ? ' ' . etiquette('nouveau') : '' ?></td>
      <td><?= e($c['outil_nom']) ?></td>
      <td><?= e($c['tracteur_nom'] ?? '—') ?><?= $c['tracteur_etat'] === 'atelier' ? ' ' . etiquette('atelier', 'orange') : '' ?></td>
      <td class="doux"><?= e(mb_strimwidth((string)$c['consignes'], 0, 60, '…')) ?></td>
      <td><?= $c['statut'] === 'fait' ? etiquette('fait', 'ok') : etiquette('prévu', 'orange') ?><?= $alerte ? ' <span title="' . e($alerte) . '">⚠</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
</section>
