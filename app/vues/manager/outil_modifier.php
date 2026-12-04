<?php require_once MIA_RACINE . '/app/lib/outils_lib.php'; $v = $valeurs; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e($o ? url('outil', ['id' => $o['id']]) : url('outils')) ?>">‹ Retour</a></p><h1><?= e($titre) ?></h1></div></header>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <fieldset><legend>Infos</legend><div class="grille-champs">
    <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="100"', 'aide' => 'Ex. « Herse rotative 4 m »']) ?>
    <?= champ('type_travail', 'Type de travail', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="100"', 'aide' => 'Début de la ligne de facture, ex. « Hersage »']) ?>
    <div class="champ"><label for="champ_marque">Marque</label><input id="champ_marque" name="marque" list="liste-marques" value="<?= e($v['marque'] ?? '') ?>" maxlength="60"><datalist id="liste-marques"><?php foreach ($marques as $m): ?><option value="<?= e($m) ?>"><?php endforeach; ?></datalist></div>
    <?= champ('tva_reelle', 'TVA réelle', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => TAUX_TVA]) ?>
    <?= champ('tva_forfait', 'TVA forfait', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => TAUX_TVA, 'aide' => 'Taux par défaut à confirmer.']) ?>
    <?= champ('compte_compta', 'N° de compte comptable', $v, $erreurs, ['attrs' => 'maxlength="20"']) ?>
    <?= champ('stats_seulement', 'Statistiques seulement (ne produit aucune ligne à facturer)', $v, $erreurs, ['type' => 'checkbox']) ?>
    <?php if (table_existe('commandes')): ?><?= champ('visible_client', 'Visible pour les clients (ils peuvent le commander depuis leur espace)', $v, $erreurs, ['type' => 'checkbox']) ?><?php endif; ?>
  </div></fieldset>
  <fieldset><legend>Dictée et réglages</legend><div class="grille-champs">
    <?= champ('surnoms', 'Surnoms', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Un par ligne (« la Rauch 2 », « la Ropa »).']) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Notes de réglage, lisibles par Mia.']) ?>
  </div></fieldset>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><a class="bouton" href="<?= e($o ? url('outil', ['id' => $o['id']]) : url('outils')) ?>">Annuler</a></div>
</form>
