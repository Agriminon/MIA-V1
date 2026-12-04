<div class="boite-connexion">
  <p class="logo"><span class="jaune">AGRI</span> MINON<br><small>MIA</small></p>
  <form method="post" class="formulaire">
    <?= champ_csrf() ?>
    <?php if ($erreur): ?><p class="message-erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
    <div class="champ"><label for="identifiant">Identifiant</label>
      <input id="identifiant" name="identifiant" value="<?= e($identifiant) ?>" autocomplete="username" autocapitalize="none" required autofocus></div>
    <div class="champ"><label for="mdp">Mot de passe</label>
      <input id="mdp" type="password" name="mot_de_passe" autocomplete="current-password" required></div>
    <div class="champ champ-case"><label><input type="checkbox" name="rester" value="1" checked> Rester connecté sur cet appareil</label></div>
    <button class="bouton bouton-jaune bouton-large">Se connecter</button>
  </form>
  <p class="aide">Mot de passe oublié ? Appelez le bureau.</p>
</div>
