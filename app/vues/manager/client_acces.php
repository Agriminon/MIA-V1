<?php $modif = peut('clients', 'modifier') && !$c['archive_le']; $u = $acces; ?>
<div class="infos">
  <section class="carte">
    <h2>Compte du client</h2>
    <p class="aide">Le client se connecte à la même adresse que Mia et arrive dans son espace : il ne voit que ses propres données.</p>
    <?php if (!$u): ?>
      <?php if ($modif): ?>
      <form method="post" class="formulaire">
        <?= champ_csrf() ?><input type="hidden" name="action" value="acces_creer">
        <div class="champ"><label for="identifiant">Identifiant *</label><input id="identifiant" name="identifiant" required maxlength="100" autocomplete="off" value="<?= e($identifiantPropose) ?>"></div>
        <div class="champ"><label for="mdp">Mot de passe provisoire *</label><input id="mdp" name="mdp" type="password" required minlength="8" autocomplete="new-password"><p class="aide">8 caractères minimum. Il ne sera plus jamais affiché.</p></div>
        <div><button class="bouton bouton-jaune">Créer l'accès</button></div>
      </form>
      <?php else: ?><p class="vide">Pas d'accès.</p><?php endif; ?>
    <?php else: ?>
      <dl class="infos-dl">
        <dt>Identifiant</dt><dd><?= e($u['identifiant']) ?> <?= $u['actif'] ? etiquette('actif', 'ok') : etiquette('désactivé', 'archive') ?></dd>
        <dt>Dernière connexion</dt><dd><?= $u['derniere_connexion'] ? e(date_fr($u['derniere_connexion'], true)) : '<span class="doux">jamais</span>' ?></dd>
      </dl>
      <?php if ($modif): ?>
      <form method="post" class="ligne-formulaire"><?= champ_csrf() ?><input type="hidden" name="action" value="acces_mdp">
        <div class="champ"><label for="mdp">Nouveau mot de passe provisoire</label><input id="mdp" name="mdp" type="password" minlength="8" required autocomplete="new-password"></div>
        <div><button class="bouton">Nouveau mot de passe</button></div></form>
      <form method="post"<?= $u['actif'] ? ' data-confirmer="Désactiver l\'accès de ce client ?"' : '' ?>><?= champ_csrf() ?><input type="hidden" name="action" value="<?= $u['actif'] ? 'acces_desactiver' : 'acces_activer' ?>">
        <button class="bouton<?= $u['actif'] ? ' bouton-danger' : '' ?>"><?= $u['actif'] ? 'Désactiver l\'accès' : 'Réactiver l\'accès' ?></button></form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
  <section class="carte">
    <h2>Ce que le client peut faire</h2>
    <form method="post" class="formulaire"><?= champ_csrf() ?><input type="hidden" name="action" value="acces_droits">
      <p class="aide"><?= $droitsPropres ? 'Droits propres à ce client.' : 'Ce client a les droits par défaut (Paramètres > Accès client).' ?></p>
      <fieldset<?= $modif ? "" : " disabled" ?> class="cases-colonnes" style="border:0;padding:0;margin:0 0 12px;columns:1">
        <?php foreach (DROITS_CLIENT as $k => $lib): ?>
          <label class="case"><input type="checkbox" name="droits[<?= e($k) ?>]" value="1"<?= $droitsClient[$k] ? ' checked' : '' ?>> <?= e($lib) ?></label>
        <?php endforeach; ?>
        <?php if ($droitsPropres): ?><label class="case"><input type="checkbox" name="defaut" value="1"> Revenir aux droits par défaut</label><?php endif; ?>
      </fieldset>
      <?php if ($modif): ?><div><button class="bouton">Enregistrer les droits</button></div><?php endif; ?>
    </form>
  </section>
</div>
