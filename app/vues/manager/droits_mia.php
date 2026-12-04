<?php require_once MIA_RACINE . '/app/lib/personnel.php'; $modif = peut('parametres', 'modifier'); ?>
<header class="entete"><h1>Paramètres</h1></header>
<?= sous_menu_parametres('droits-mia') ?>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <h2>Ce que Mia peut dire aux chauffeurs</h2>
  <p class="aide">La même liste pour tous les chauffeurs. Quand un chauffeur pose une question sur le mobile, Mia ne répond qu'avec les informations cochées.</p>
  <?php foreach (INFOS_MIA as $k => $l): ?>
    <div class="champ champ-case"><label><input type="checkbox" name="infos[<?= e($k) ?>]" value="1"<?= !empty($autorises[$k]) ? ' checked' : '' ?><?= $modif ? '' : ' disabled' ?>> <?= e($l) ?></label></div>
  <?php endforeach; ?>
  <?php if ($modif): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button></div><?php endif; ?>
</form>
<?php if ($historique): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?><?php endif; ?>
