<?php $v = $valeurs; $retour = $p ? url('personne', ['id' => $p['id']]) : url('personnel'); ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e($retour) ?>">‹ Retour</a></p><h1><?= e($titre) ?></h1></div></header>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <fieldset><legend>Personne</legend><div class="grille-champs">
    <?= champ('prenom', 'Prénom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="60"']) ?>
    <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="60"']) ?>
    <?= champ('initiales', 'Initiales', $v, $erreurs, ['attrs' => 'maxlength="4" style="text-transform:uppercase"', 'aide' => 'Affichées dans les listes de travaux. Vide = calculées (prénom + nom).']) ?>
    <?= champ('couleur', 'Couleur', $v, $erreurs, ['type' => 'color', 'aide' => 'Pour le planning.']) ?>
    <?= champ('telephone', 'Téléphone', $v, $erreurs, ['type' => 'tel', 'attrs' => 'maxlength="30"']) ?>
    <?= champ('fonction', 'Fonction', $v, $erreurs, ['attrs' => 'maxlength="60" placeholder="Chauffeur, mécanicien, bureau…"']) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea']) ?>
  </div></fieldset>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><a class="bouton" href="<?= e($retour) ?>">Annuler</a></div>
</form>
