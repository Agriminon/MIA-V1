<p><a href="<?= e(url('espace', ['onglet' => 'parcelles'])) ?>">‹ Mes parcelles</a></p>
<h1><?= $a ? 'Modifier l\'assolement' : 'Nouvel assolement' ?></h1>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <?= champ('type_culture_id', 'Culture', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => array_column($cultures, 'nom', 'id')]) ?>
  <div class="grille-champs">
    <?= champ('debut', 'Du', $v, $erreurs, ['type' => 'date', 'requis' => true]) ?>
    <?= champ('fin', 'Au', $v, $erreurs, ['type' => 'date', 'requis' => true]) ?>
  </div>
  <fieldset class="champ" style="border:0;padding:0"><legend>Parcelles *</legend>
    <?php if (!empty($erreurs['parcelles'])): ?><p class="erreur-champ"><?= e($erreurs['parcelles']) ?></p><?php endif; ?>
    <div class="grille-champs"><?php foreach ($parcelles as $p): ?>
      <label class="case-parcelle"><input type="checkbox" name="parcelles[]" value="<?= (int)$p['id'] ?>"<?= in_array((int)$p['id'], array_map('intval', $v['parcelle_ids'] ?? []), true) ? ' checked' : '' ?>> <span><?= e($p['nom']) ?><br><span class="doux"><?= e(nombre_fr($p['surface_ha'])) ?> ha</span></span></label>
    <?php endforeach; ?></div></fieldset>
  <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea']) ?>
  <div><button class="bouton bouton-jaune">Enregistrer</button></div>
</form>
