<?php
// Fiche 14 : blocs de l'accueil qui se rafraîchissent seuls (compteurs, travaux à valider, à surveiller).
$pastilles = ['rouge' => '#E30514', 'orange' => '#FFB020', 'vert' => '#6FCF73', 'gris' => '#B0B0B0'];
?>
<?php if ($compteurs): ?>
<section class="compteurs" aria-label="Chiffres du jour">
  <?php foreach ($compteurs as $c): ?>
    <a class="compteur<?= !empty($c['alerte']) && $c['nb'] ? ' compteur-alerte' : '' ?><?= $c['nb'] ? '' : ' compteur-zero' ?>" href="<?= e($c['url']) ?>"><p><?= e($c['titre']) ?></p><strong><?= (int)$c['nb'] ?></strong></a>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<div class="accueil-colonnes">
  <?php if ($travaux !== null): ?>
  <section class="carte accueil-travaux">
    <div class="carte-titre"><h2>Travaux à valider</h2><a class="lien-rouge" href="<?= e(url('travaux')) ?>">Tout voir ›</a></div>
    <?php if (!$travaux): ?><p class="vide">Rien à valider.</p><?php else: ?>
    <div class="tableau-boite"><table class="tableau">
      <thead><tr><th>Début</th><th>Outil · tracteur</th><th>Quantité</th><th>Client</th><th>Ouvrier</th><th>Remarques</th></tr></thead>
      <tbody>
      <?php foreach ($travaux as $t): ?>
        <tr class="cliquable" data-lien="<?= e(url('travail', ['id' => $t['id']])) ?>" data-id="<?= (int)$t['id'] ?>">
          <td><a href="<?= e(url('travail', ['id' => $t['id']])) ?>"><?= e(debut_court($t['date_debut'])) ?></a></td>
          <td><strong><?= e($t['outil_nom'] ?? '—') ?></strong><br><span class="doux"><?= e($t['tracteur_nom'] ?? '—') ?></span></td>
          <td class="sans-coupure"><?= e(quantite_fr($t['quantite1'])) ?></td>
          <td><?= e($t['client_nom'] ?? '—') ?> <?= !empty($t['client_nouveau']) ? etiquette('nouveau') : '' ?></td>
          <td title="<?= e($t['ouvrier_prenom'] ?? '') ?>"><?= e($t['ouvrier_initiales'] ?? '') ?></td>
          <td class="doux"><?= e($t['remarque'] ? mb_strimwidth($t['remarque'], 0, 60, '…') : '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
  <aside class="accueil-cote">
    <section class="carte">
      <h2>À surveiller</h2>
      <?php if (!$alertes): ?><p class="vide">Rien à signaler.</p><?php else: ?>
      <ul class="liste-surveiller">
        <?php foreach (array_slice($alertes, 0, 6) as $a): ?>
          <li><span class="pastille" style="background:<?= $pastilles[$a['couleur']] ?? '#B0B0B0' ?>"></span><span class="cache"><?= e($a['couleur']) ?></span> <a href="<?= e($a['url']) ?>"><strong><?= e($a['gras']) ?></strong></a><?= e($a['texte']) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php if (count($alertes) > 6): ?><p><a href="<?= e(url('entretiens', ['onglet' => 'a_faire'])) ?>">et <?= count($alertes) - 6 ?> autre<?= count($alertes) - 6 > 1 ? 's' : '' ?></a></p><?php endif; ?>
      <?php endif; ?>
    </section>
    <section class="carte">
      <h2>Planning</h2>
      <p class="doux">Le planning géré par l'IA viendra ici : prochaine étape du projet.</p>
    </section>
  </aside>
</div>
