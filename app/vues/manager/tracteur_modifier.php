<?php require_once MIA_RACINE . '/app/lib/tracteurs.php'; $v = $valeurs; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e($t ? url('tracteur', ['id' => $t['id']]) : url('tracteurs')) ?>">‹ Retour</a></p><h1><?= e($titre) ?></h1></div></header>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <?php if ($avertissement): ?><div class="avertissement" role="alert"><p><strong>Compteur plus petit qu'avant.</strong> <?= e($avertissement) ?> Si le compteur a été changé, vous pouvez enregistrer quand même.</p><input type="hidden" name="ignorer_compteur" value="1"></div><?php endif; ?>
  <fieldset><legend>Tracteur</legend><div class="grille-champs">
    <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="60"', 'aide' => 'Nom d\'usage, ex. « Case 240 »']) ?>
    <?= champ('genre', 'Genre', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => GENRES_TRACTEUR]) ?>
    <div class="champ"><label for="champ_marque">Marque</label><input id="champ_marque" name="marque" list="liste-marques" value="<?= e($v['marque'] ?? '') ?>" maxlength="60"><datalist id="liste-marques"><?php foreach ($marques as $m): ?><option value="<?= e($m) ?>"><?php endforeach; ?></datalist><p class="aide">Une nouvelle marque est ajoutée à la liste.</p></div>
    <?= champ('modele', 'Modèle', $v, $erreurs, ['attrs' => 'maxlength="60"']) ?>
    <?= champ('annee', 'Année', $v, $erreurs, ['attrs' => 'inputmode="numeric" maxlength="4"']) ?>
    <?= champ('compteur_h', 'Compteur actuel (h)', $v, $erreurs, ['attrs' => 'inputmode="decimal"', 'valeur' => isset($v['compteur_h']) && $v['compteur_h'] !== null ? nombre_fr($v['compteur_h'], 1) : '']) ?>
    <?= champ('etat', 'État', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => ETATS_TRACTEUR]) ?>
  </div></fieldset>
  <fieldset><legend>Organisation et dictée</legend><div class="grille-champs">
    <?= champ('heures_dispo_jour', 'Heures disponibles par jour', $v, $erreurs, ['attrs' => 'inputmode="decimal"', 'valeur' => isset($v['heures_dispo_jour']) && $v['heures_dispo_jour'] !== null ? nombre_fr($v['heures_dispo_jour'], 1) : '', 'aide' => 'Pour le curseur de charge de l\'accueil.']) ?>
    <?php if ($outils): ?><?= champ('outil_habituel_id', 'Outil habituel', $v, $erreurs, ['type' => 'select', 'choix' => $outils, 'aide' => 'Proposé au chauffeur quand il choisit ce tracteur.']) ?><?php endif; ?>
    <?= champ('surnoms', 'Surnoms', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Un par ligne (« le Puma », « le gros Fendt »).']) ?>
    <?= champ('boitier_id', 'Boîtier connecté (Karnott)', $v, $erreurs, ['attrs' => 'maxlength="60"']) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea']) ?>
  </div></fieldset>
  <div class="boutons"><button class="bouton bouton-jaune"><?= $avertissement ? 'Enregistrer quand même' : 'Enregistrer' ?></button><a class="bouton" href="<?= e($t ? url('tracteur', ['id' => $t['id']]) : url('tracteurs')) ?>">Annuler</a></div>
</form>
