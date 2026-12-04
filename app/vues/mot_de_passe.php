<div class="boite-connexion">
  <h1>Choisissez votre mot de passe</h1>
  <form method="post" class="formulaire">
    <?= champ_csrf() ?>
    <?= champ('nouveau', 'Nouveau mot de passe', [], $erreurs, ['type' => 'password', 'requis' => true, 'aide' => 'Au moins 8 caractères.', 'attrs' => 'autocomplete="new-password"']) ?>
    <?= champ('confirmation', 'Encore une fois', [], $erreurs, ['type' => 'password', 'requis' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <button class="bouton bouton-jaune bouton-large">Enregistrer</button>
  </form>
</div>
