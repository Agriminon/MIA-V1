<?php require_once MIA_RACINE . '/app/lib/produits.php'; $v = $valeurs; $retour = $p ? url('produit', ['id' => $p['id']]) : url('stocks'); ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e($retour) ?>">‹ Retour</a></p><h1><?= e($titre) ?></h1></div></header>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <fieldset><legend>Produit</legend><div class="grille-champs">
    <?= champ('categorie_id', 'Catégorie', $v, $erreurs, ['type' => 'select', 'requis' => true, 'vide' => 'Choisir…', 'choix' => $categories]) ?>
    <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="100"', 'aide' => 'Unique dans la catégorie. Vendu en sac et en vrac : deux produits.']) ?>
    <?= champ('code', 'Code', $v, $erreurs, ['attrs' => 'maxlength="40"', 'aide' => 'Code interne ou du fournisseur.']) ?>
    <?= champ('unite_dosage', 'Unité de dosage', $v, $erreurs, ['requis' => true, 'attrs' => 'list="liste-dosage" maxlength="20" placeholder="L/ha"', 'aide' => '« sans dosage » pour le plastique ou les ballots.']) ?>
    <?= champ('unite_stock', 'Unité de stockage', $v, $erreurs, ['requis' => true, 'attrs' => 'list="liste-stock" maxlength="20" placeholder="L"']) ?>
    <?= champ('conversion', 'Conversion', $v, $erreurs, ['attrs' => 'inputmode="decimal" placeholder="25"', 'aide' => 'Si les unités diffèrent : combien d\'unités de dosage dans une unité de stockage (1 sac = 25 kg → 25).']) ?>
    <?= champ('visible_mobile', 'Visible sur le mobile', $v, $erreurs, ['type' => 'checkbox']) ?>
  </div>
  <datalist id="liste-dosage"><?php foreach ($unitesDosage as $u): ?><option value="<?= e($u) ?>"><?php endforeach; ?></datalist>
  <datalist id="liste-stock"><?php foreach ($unitesStock as $u): ?><option value="<?= e($u) ?>"><?php endforeach; ?></datalist>
  </fieldset>
  <fieldset><legend>Facturation</legend><div class="grille-champs">
    <?= champ('facture', 'Facturé (décocher si le produit est fourni par l\'agriculteur)', $v, $erreurs, ['type' => 'checkbox']) ?>
    <?= champ('prix_vente', 'Prix de vente (€ HT par unité de stockage)', $v, $erreurs, ['attrs' => 'inputmode="decimal" placeholder="0,00"']) ?>
    <?= champ('tva', 'TVA', $v, $erreurs, ['type' => 'select', 'vide' => 'Choisir…', 'choix' => TAUX_TVA]) ?>
    <?= champ('compte_compta', 'N° de compte comptable', $v, $erreurs, ['attrs' => 'maxlength="20"']) ?>
  </div></fieldset>
  <?php if (table_existe('stock_mouvements')): ?>
  <fieldset><legend>Stock</legend><div class="grille-champs">
    <?= champ('suivre_stock', 'Suivre le stock (décocher pour ce qu\'on ne stocke pas, comme les semences fournies par le client)', $v, $erreurs, ['type' => 'checkbox']) ?>
    <?= champ('seuil_avertissement', 'Seuil d\'avertissement (orange)', $v, $erreurs, ['attrs' => 'inputmode="decimal"', 'aide' => 'En unité de stockage.']) ?>
    <?= champ('seuil_reappro', 'Seuil de réappro (rouge)', $v, $erreurs, ['attrs' => 'inputmode="decimal"', 'aide' => 'Plus bas que l\'avertissement.']) ?>
    <?= champ('quantite_commande', 'Quantité à commander', $v, $erreurs, ['attrs' => 'inputmode="decimal"', 'aide' => 'Quantité conseillée dans la liste Réappro.']) ?>
    <?= champ('emplacement', 'Emplacement', $v, $erreurs, ['attrs' => 'maxlength="60" placeholder="Hangar 2"']) ?>
  </div></fieldset>
  <?php endif; ?>
  <fieldset><legend>Dictée et notes</legend><div class="grille-champs">
    <?= champ('surnoms', 'Surnoms', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Un par ligne, pour la dictée.']) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea']) ?>
  </div></fieldset>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><a class="bouton" href="<?= e($retour) ?>">Annuler</a></div>
</form>
