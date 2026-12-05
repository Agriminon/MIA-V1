<p><a href="<?= e(url('espace', ['onglet' => 'parcelles'])) ?>">‹ Mes parcelles</a></p>
<h1><?= $p ? e($p['nom']) : 'Nouvelle parcelle' ?></h1>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="100"']) ?>
  <?= champ('surface_ha', 'Surface (ha)', ['surface_ha' => isset($v['surface_ha']) && $v['surface_ha'] !== null ? nombre_fr($v['surface_ha'], 2) : ''], $erreurs, ['requis' => true, 'attrs' => 'inputmode="decimal"']) ?>
  <?= champ('numero', 'Numéro (SIGEC, facultatif)', $v, $erreurs, ['attrs' => 'maxlength="30"']) ?>
  <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea']) ?>
  <p class="aide">Le bureau d'Agri Minon sera prévenu de ce changement.</p>
  <div><button class="bouton bouton-jaune">Enregistrer</button></div>
</form>
