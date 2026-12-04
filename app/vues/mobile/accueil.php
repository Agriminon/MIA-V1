<div class="mobile-ecran">
  <header class="mobile-entete">
    <p class="mobile-bonjour">Bonjour <?= e(moi()['prenom']) ?></p>
    <p class="date-du-jour"><?= e(jour_fr()) ?></p>
  </header>
  <nav class="mobile-boutons" aria-label="Actions">
    <a class="gros-bouton gros-bouton-jaune" href="#" aria-disabled="true">Travail</a>
    <a class="gros-bouton" href="#" aria-disabled="true">En cours</a>
    <a class="gros-bouton" href="#" aria-disabled="true">Autre</a>
  </nav>
  <p class="aide mobile-aide">L'encodage des travaux arrive avec la fiche 7.</p>
  <form method="post" action="<?= e(url('deconnexion')) ?>" class="mobile-pied"><?= champ_csrf() ?><button class="lien-bouton">Se déconnecter</button></form>
</div>
