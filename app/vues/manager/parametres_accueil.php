<?php $modif = peut('parametres', 'modifier'); ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Accueil et charge</h1></div></header>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <h2>Couleurs de la barre de charge</h2>
  <p class="aide">La charge d'un jour = heures de travail planifiées ÷ heures disponibles des tracteurs qui rouleront. En dessous du seuil orange, la barre est verte.</p>
  <div class="champ"><label for="seuil_orange">Orange à partir de (%)</label><input id="seuil_orange" name="seuil_orange" type="number" min="1" max="200" required value="<?= (int)$orange ?>"<?= $modif ? '' : ' disabled' ?>></div>
  <div class="champ"><label for="seuil_rouge">Rouge au-dessus de (%)</label><input id="seuil_rouge" name="seuil_rouge" type="number" min="2" max="300" required value="<?= (int)$rouge ?>"<?= $modif ? '' : ' disabled' ?>></div>
  <?php if ($modif): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button></div><?php endif; ?>
</form>
