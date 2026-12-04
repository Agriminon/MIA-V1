<header class="entete">
  <div>
    <p class="date-du-jour"><?= e(jour_fr()) ?></p>
    <h1>Bonjour <?= e(moi()['prenom']) ?></h1>
  </div>
  <div class="entete-actions">
    <form method="get" action="<?= e(url('')) ?>" role="search" class="recherche-boite" data-recherche-globale="<?= e(url('recherche', ['format' => 'json'])) ?>">
      <input type="hidden" name="p" value="recherche">
      <label class="cache" for="recherche-globale">Rechercher</label>
      <input id="recherche-globale" name="q" class="recherche" placeholder="Rechercher un client, une parcelle, un bon…" autocomplete="off" minlength="2" aria-controls="recherche-resultats" aria-expanded="false">
      <div id="recherche-resultats" class="recherche-resultats" hidden></div>
    </form>
    <?php if (table_existe('conversations')): ?><a class="bouton bouton-jaune bouton-contour" href="<?= e(url('mia')) ?>">Demander à Mia</a><?php endif; ?>
  </div>
</header>
<?php
// Charge prévue (cahier 4.7)
$c0 = $charges[0] ?? null;
$couleurs = ['vert' => '#6FCF73', 'orange' => '#FFB020', 'rouge' => '#FF5A5F', 'gris' => '#B9BAB3'];
[$sO, $sR] = seuils_charge();
?>
<a class="charge" href="<?= e(url('planning', ['date' => date('Y-m-d')])) ?>" aria-label="Charge de travail prévue">
  <div class="charge-jour">
    <div class="charge-titre"><span>Charge prévue aujourd'hui</span><strong style="color:<?= $c0 ? $couleurs[$c0['couleur']] : '#B9BAB3' ?>"><?= $c0 ? (int)$c0['pct'] . ' %' : '–' ?></strong></div>
    <div class="charge-barre" style="background:linear-gradient(90deg,#6FCF73 0%,#6FCF73 <?= $sO ?>%,#FFB020 <?= $sO ?>%,#FFB020 <?= $sR ?>%,#FF5A5F <?= $sR ?>%,#FF5A5F 100%)">
      <?php if ($c0): ?><span class="charge-curseur" style="left:<?= min(100, $c0['pct']) ?>%"></span><?php endif; ?>
    </div>
    <p class="charge-phrase"><?php if (!$c0): ?>Pas encore de planning.<?php else: ?><?= e(nombre_fr($c0['heures'], $c0['heures'] == (int)$c0['heures'] ? 0 : 1)) ?> h de travail prévues · <?= (int)$c0['roulent'] ?> <?= $c0['roulent'] > 1 ? 'tracteurs' : 'tracteur' ?> sur la route sur <?= (int)$c0['total'] ?> (<?= e(nombre_fr($c0['dispo'], $c0['dispo'] == (int)$c0['dispo'] ? 0 : 1)) ?> h disponibles)<?php endif; ?></p>
  </div>
  <?php if ($charges): ?>
  <div class="charge-semaine">
    <?php foreach (array_slice($charges, 1) as $j): ?>
      <div><p><?= e(jour_semaine($j['date'])) ?></p><strong style="color:<?= $couleurs[$j['couleur']] ?>"><?= (int)$j['pct'] ?> %</strong></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</a>
<div data-en-direct="30">
<?= rendre('manager/accueil_blocs', ['compteurs' => $compteurs, 'travaux' => $travaux, 'alertes' => $alertes]) ?>
</div>
