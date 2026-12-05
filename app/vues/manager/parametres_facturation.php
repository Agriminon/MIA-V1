<?php $modif = peut('parametres', 'modifier'); $dis = $modif ? '' : ' disabled'; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Facturation</h1></div></header>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <h2>Échéance</h2>
  <div class="champ"><label for="echeance_jours">Jours entre la date et l'échéance</label><input id="echeance_jours" name="echeance_jours" type="number" min="0" max="365" required value="<?= (int)$jours ?>"<?= $dis ?>></div>
  <h2>Votre entreprise (en-tête des documents)</h2>
  <div class="champ"><label for="entreprise_nom">Nom</label><input id="entreprise_nom" name="entreprise_nom" maxlength="100" placeholder="Agri Minon" value="<?= e($entreprise['nom']) ?>"<?= $dis ?>></div>
  <div class="champ"><label for="entreprise_adresse">Adresse</label><textarea id="entreprise_adresse" name="entreprise_adresse" rows="2" maxlength="300"<?= $dis ?>><?= e($entreprise['adresse']) ?></textarea></div>
  <div class="champ"><label for="entreprise_tva">N° TVA</label><input id="entreprise_tva" name="entreprise_tva" maxlength="100" placeholder="BE 0123.456.789" value="<?= e($entreprise['tva']) ?>"<?= $dis ?>></div>
  <div class="champ"><label for="entreprise_iban">IBAN</label><input id="entreprise_iban" name="entreprise_iban" maxlength="100" placeholder="BE00 0000 0000 0000" value="<?= e($entreprise['iban']) ?>"<?= $dis ?>></div>
  <?php if ($modif): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button></div><?php endif; ?>
</form>
