<?php $modif = peut('parametres', 'modifier'); ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Accès client</h1></div></header>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <h2>Droits par défaut</h2>
  <p class="aide">Ce qu'un client voit et fait dans son espace, sauf si sa fiche (onglet « Accès client ») a des droits propres. <?= $nbAcces ?> client(s) ont un accès actif.</p>
  <fieldset class="cases-colonnes" style="border:0;padding:0;margin:0 0 12px;columns:1"<?= $modif ? '' : ' disabled' ?>>
    <?php foreach (DROITS_CLIENT as $k => $lib): ?>
      <label class="case"><input type="checkbox" name="droits[<?= e($k) ?>]" value="1"<?= $droits[$k] ? ' checked' : '' ?>> <?= e($lib) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <p class="aide">Jamais visible pour un client : notes internes, remarques de Mia, prix des travaux, nom complet des ouvriers (initiales seulement).</p>
  <p class="aide">Commander : <?= $nbOutils ?> outil(s) cochés « visible pour les clients » (dans la fiche de chaque outil, Modifier).</p>
  <?php if ($modif): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button></div><?php endif; ?>
</form>
