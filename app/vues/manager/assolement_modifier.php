<?php $v = $valeurs; $cochees = array_map('intval', $v['parcelle_ids'] ?? []); ?>
<header class="entete"><div>
  <p class="date-du-jour"><a href="<?= e(!empty($v['client_id']) ? url('client', ['id' => $v['client_id'], 'onglet' => 'parcelles']) : url('assolements')) ?>">‹ Retour</a></p>
  <h1><?= e($titre) ?></h1></div></header>

<?php if (empty($v['client_id'])): ?>
  <form method="get" action="<?= e(url('')) ?>" class="carte formulaire">
    <input type="hidden" name="p" value="assolement-modifier">
    <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Pour quel client ?', 'id_valeur' => null, 'texte_valeur' => '']) ?>
    <div><button class="bouton bouton-jaune">Continuer</button></div>
  </form>
<?php else: ?>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <input type="hidden" name="client_id" value="<?= (int)$v['client_id'] ?>">
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <?php if ($avertissements): ?>
    <div class="avertissement" role="alert"><p><strong>Attention, période déjà occupée :</strong></p><ul>
      <?php foreach ($avertissements as $w): ?><li><?= e($w['parcelle_nom']) ?> a déjà <?= e($w['culture_nom']) ?> du <?= e(date_fr($w['debut'])) ?> au <?= e(date_fr($w['fin'])) ?></li><?php endforeach; ?>
    </ul><p class="aide">Une interculture peut suivre de près : vous pouvez enregistrer quand même.</p><input type="hidden" name="ignorer_chevauchements" value="1"></div>
  <?php endif; ?>
  <fieldset><legend><?= e($clientNom) ?></legend><div class="grille-champs">
    <?= champ('type_culture_id', 'Culture', $v, $erreurs, ['type' => 'select', 'requis' => true, 'vide' => 'Choisir…', 'choix' => $cultures]) ?>
    <?= champ('debut', 'Début', $v, $erreurs, ['type' => 'date', 'requis' => true]) ?>
    <?= champ('fin', 'Fin', $v, $erreurs, ['type' => 'date', 'requis' => true]) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea', 'lignes' => 2]) ?>
  </div></fieldset>
  <fieldset class="<?= isset($erreurs['parcelles']) ? 'champ-erreur' : '' ?>"><legend>Parcelles</legend>
    <?php if (isset($erreurs['parcelles'])): ?><p class="message-erreur"><?= e($erreurs['parcelles']) ?></p><?php endif; ?>
    <?php if (!$parcellesClient): ?><p class="vide">Ce client n'a pas de parcelle. <a href="<?= e(url('parcelle-modifier', ['client_id' => $v['client_id']])) ?>">Créer une parcelle</a></p><?php endif; ?>
    <div class="liste-cases" data-total-ha>
      <?php foreach ($parcellesClient as $p): ?>
        <label class="case-parcelle"><input type="checkbox" name="parcelles[]" value="<?= (int)$p['id'] ?>" data-ha="<?= e($p['surface_ha']) ?>"<?= in_array((int)$p['id'], $cochees, true) ? ' checked' : '' ?>>
          <span><strong><?= e($p['nom']) ?></strong> · <?= e(nombre_fr($p['surface_ha'])) ?> ha<br><span class="doux"><?= pastille_culture($p['culture_nom'], $p['culture_couleur']) ?></span></span></label>
      <?php endforeach; ?>
    </div>
    <p><strong data-total-coche></strong></p>
  </fieldset>
  <div class="boutons">
    <button class="bouton bouton-jaune"><?= $avertissements ? 'Enregistrer quand même' : 'Enregistrer' ?></button>
    <a class="bouton" href="<?= e(url('client', ['id' => $v['client_id'], 'onglet' => 'parcelles'])) ?>">Annuler</a>
  </div>
</form>
<?php endif; ?>
