<div class="carte carte-message">
  <h1><?= e($titre ?? 'Erreur') ?></h1>
  <p><?= e($message ?? '') ?></p>
  <p><a class="bouton" href="<?= e(url('')) ?>">Retour à l'accueil</a></p>
</div>
