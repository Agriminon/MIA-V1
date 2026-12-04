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
    <button class="bouton bouton-jaune bouton-contour" disabled title="Arrive avec la fiche 13">Demander à Mia</button>
  </div>
</header>
<section class="carte">
  <h2>Bienvenue dans MIA</h2>
  <p>La base de l'application est en place. Les modules arrivent un par un, dans l'ordre des fiches.</p>
  <p class="aide">Compteurs, « À surveiller » et charge prévue : fiche 14.</p>
</section>
