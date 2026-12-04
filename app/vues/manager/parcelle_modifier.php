<?php $v = $valeurs; ?>
<header class="entete"><div>
  <p class="date-du-jour"><a href="<?= e($pa ? url('parcelle', ['id' => $pa['id']]) : url('parcelles')) ?>">‹ Retour</a></p>
  <h1><?= e($titre) ?></h1></div></header>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <?php if ($demanderConfirmationClient): ?>
    <div class="avertissement" role="alert">
      <p><strong>La parcelle va passer à <?= e($v['client_nom']) ?>.</strong> Les anciens travaux restent chez <?= e($pa['client_nom']) ?>.</p>
      <input type="hidden" name="confirmer_client" value="1">
    </div>
  <?php endif; ?>
  <fieldset><legend>Parcelle</legend><div class="grille-champs">
    <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client *', 'id_valeur' => $v['client_id'] ?? null, 'texte_valeur' => $v['client_nom'] ?? '', 'erreur' => $erreurs['client_id'] ?? null]) ?>
    <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="100"', 'aide' => 'Ex. « Le Moulin », « Derrière la ferme »']) ?>
    <?= champ('surface_ha', 'Surface (ha)', $v, $erreurs, ['requis' => true, 'attrs' => 'inputmode="decimal"', 'valeur' => isset($v['surface_ha']) && $v['surface_ha'] !== null ? nombre_fr($v['surface_ha']) : '']) ?>
    <?= champ('numero', 'Numéro', $v, $erreurs, ['attrs' => 'maxlength="30"', 'aide' => 'Par exemple le numéro de la déclaration PAC.']) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea']) ?>
  </div></fieldset>
  <div class="boutons">
    <button class="bouton bouton-jaune"><?= $demanderConfirmationClient ? 'Confirmer le changement de client' : 'Enregistrer' ?></button>
    <a class="bouton" href="<?= e($pa ? url('parcelle', ['id' => $pa['id']]) : url('parcelles')) ?>">Annuler</a>
  </div>
</form>
