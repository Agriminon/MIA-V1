<div class="boite-connexion">
  <p class="logo"><span class="jaune">AGRI</span> MINON<br><small>Installation de MIA</small></p>
  <?php if ($erreur): ?><p class="message-erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
  <?php if ($message): ?><p class="message-ok" role="status"><?= e($message) ?></p><?php endif; ?>

  <?php if (!$ouvert): ?>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?><input type="hidden" name="action" value="cle">
      <div class="champ"><label for="cle">Clé d'installation</label>
        <input id="cle" type="password" name="cle" autocomplete="off" required autofocus></div>
      <button class="bouton bouton-jaune bouton-large">Continuer</button>
    </form>
    <p class="aide">C'est la clé écrite dans config.local.php, sur le serveur.</p>

  <?php elseif ($a_faire): ?>
    <p><?= count($a_faire) ?> mise(s) à jour de la base à faire :</p>
    <ul><?php foreach ($a_faire as $nom): ?><li><?= e($nom) ?></li><?php endforeach; ?></ul>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?><input type="hidden" name="action" value="migrer">
      <button class="bouton bouton-jaune bouton-large">Mettre la base à jour</button>
    </form>

  <?php elseif ($nb_comptes === 0): ?>
    <p>La base est prête. Créez le premier compte Gérant.</p>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?><input type="hidden" name="action" value="gerant">
      <div class="champ"><label for="prenom">Prénom</label><input id="prenom" name="prenom" required></div>
      <div class="champ"><label for="nom">Nom</label><input id="nom" name="nom" required></div>
      <div class="champ"><label for="identifiant">Identifiant (ex. prenom.nom)</label>
        <input id="identifiant" name="identifiant" autocapitalize="none" required></div>
      <div class="champ"><label for="mdp">Mot de passe provisoire (8 caractères minimum)</label>
        <input id="mdp" type="password" name="mot_de_passe" minlength="8" autocomplete="new-password" required></div>
      <button class="bouton bouton-jaune bouton-large">Créer le compte</button>
    </form>

  <?php else: ?>
    <p>MIA est installée et la base est à jour.</p>
    <p><a class="bouton bouton-jaune bouton-large" href="<?= e(url('connexion')) ?>">Aller à la connexion</a></p>
    <p class="aide">Après chaque nouvelle version de MIA, revenez sur cette page pour mettre la base à jour.</p>
  <?php endif; ?>
</div>
