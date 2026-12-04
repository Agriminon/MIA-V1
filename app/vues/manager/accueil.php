<header class="entete">
  <div>
    <p class="date-du-jour"><?= e(jour_fr()) ?></p>
    <h1>Bonjour <?= e(moi()['prenom']) ?></h1>
  </div>
  <div class="entete-actions">
    <form method="get" action="<?= e(url('')) ?>" role="search">
      <input type="hidden" name="p" value="recherche">
      <label class="cache" for="recherche-globale">Rechercher</label>
      <input id="recherche-globale" name="q" class="recherche" placeholder="Rechercher un client, une parcelle, un bon…" disabled title="Arrive avec la fiche 14">
    </form>
    <?php if (table_existe('conversations')): ?><a class="bouton bouton-jaune bouton-contour" href="<?= e(url('mia')) ?>">Demander à Mia</a><?php else: ?><button class="bouton bouton-jaune bouton-contour" disabled>Demander à Mia</button><?php endif; ?>
  </div>
</header>
<?php if (!empty($devisRecus)): ?>
<section class="compteurs">
  <a class="compteur" href="<?= e(url('proforma', ['statut' => 'recu'])) ?>"><p>Devis reçus des chauffeurs</p><strong><?= (int)$devisRecus ?></strong></a>
</section>
<?php endif; ?>
<?php if (!empty($aSurveiller)): ?>
<section class="carte">
  <h2>À surveiller</h2>
  <ul class="liste-surveiller">
    <?php foreach (array_slice($aSurveiller, 0, 8) as $p): ?>
      <li><?= pastille_echeance($p['etat']['couleur']) ?> <a href="<?= e(materiel_url($p['materiel_type'], (int)$p['materiel_id'])) ?>"><strong><?= e($p['materiel_nom']) ?></strong></a> : <?= e(mb_strtolower($p['type_nom'])) ?> <?= e($p['etat']['texte']) ?></li>
    <?php endforeach; ?>
  </ul>
  <?php if (count($aSurveiller) > 8): ?><p><a href="<?= e(url('entretiens', ['onglet' => 'a_faire'])) ?>">Voir les <?= count($aSurveiller) ?> entretiens à faire</a></p><?php endif; ?>
</section>
<?php endif; ?>
<section class="carte">
  <h2>Bienvenue dans MIA</h2>
  <p>La base de l'application est en place. Les modules arrivent un par un, dans l'ordre des fiches.</p>
  <p class="aide">Compteurs et charge prévue : fiche 14.</p>
</section>
