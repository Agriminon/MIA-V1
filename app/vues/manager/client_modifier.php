<?php
$v = $valeurs;
$opt = fn(array $o = []) => $o;
?>
<header class="entete">
  <div>
    <p class="date-du-jour"><a href="<?= e($c ? url('client', ['id' => $c['id']]) : url('clients')) ?>">‹ Retour</a></p>
    <h1><?= e($titre) ?></h1>
  </div>
</header>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <?php if ($doublons): ?>
    <div class="avertissement" role="alert">
      <p><strong>Ce client existe peut-être déjà :</strong></p>
      <ul>
        <?php foreach ($doublons as $d): ?>
          <li><a href="<?= e(url('client', ['id' => $d['id']])) ?>" target="_blank"><?= e($d['nom']) ?></a> <?= e($d['localite'] ?? '') ?> <?= $d['numero_tva'] ? '· ' . e($d['numero_tva']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="aide">Deux exploitations peuvent avoir le même nom. Vous pouvez continuer quand même.</p>
      <input type="hidden" name="ignorer_doublons" value="1">
    </div>
  <?php endif; ?>

  <fieldset><legend>Identité</legend><div class="grille-champs">
    <?= champ('nom', 'Nom', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="100" autofocus', 'aide' => 'Nom d\'usage, ex. « Ferme du Tilleul »']) ?>
    <?= champ('nom_facturation', 'Nom de facturation', $v, $erreurs, ['requis' => true, 'attrs' => 'maxlength="150"', 'aide' => 'Nom légal sur la facture. Si vide : le nom.']) ?>
    <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Interne, jamais sur les documents.']) ?>
  </div></fieldset>

  <fieldset><legend>Adresse et contact</legend><div class="grille-champs">
    <?= champ('rue', 'Rue et numéro', $v, $erreurs, ['attrs' => 'maxlength="150"']) ?>
    <?= champ('code_postal', 'Code postal', $v, $erreurs, ['attrs' => 'maxlength="10" inputmode="numeric"']) ?>
    <?= champ('localite', 'Localité', $v, $erreurs, ['attrs' => 'maxlength="100"']) ?>
    <?= champ('pays', 'Pays', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => $pays]) ?>
    <?= champ('telephone', 'Téléphone', $v, $erreurs, ['type' => 'tel', 'attrs' => 'maxlength="30"']) ?>
    <?= champ('gsm', 'GSM', $v, $erreurs, ['type' => 'tel', 'attrs' => 'maxlength="30"']) ?>
    <?= champ('contact', 'Personne de contact', $v, $erreurs, ['attrs' => 'maxlength="100"']) ?>
    <?= champ('email', 'E-mail', $v, $erreurs, ['type' => 'email', 'attrs' => 'maxlength="150"', 'aide' => 'Servira à envoyer les factures.']) ?>
  </div></fieldset>

  <fieldset><legend>Facturation</legend><div class="grille-champs">
    <?= champ('type_tva', 'Type TVA', $v, $erreurs, ['type' => 'select', 'requis' => true, 'choix' => $types, 'attrs' => 'data-types-avec-numero="' . e(implode(',', $typesAvecNumero)) . '"']) ?>
    <?= champ('numero_tva', 'N° TVA', $v, $erreurs, ['attrs' => 'maxlength="30"', 'aide' => 'Ex. BE0123456789. Obligatoire pour co-contractant et intracom.']) ?>
    <?= champ('numero_entreprise', "N° d'entreprise", $v, $erreurs, ['attrs' => 'maxlength="20"', 'aide' => 'Rempli tout seul à partir du n° TVA belge.']) ?>
    <?= rendre('partiels/choix_client', ['nom' => 'client_facture_id', 'libelle' => 'Client à facturer par défaut', 'id_valeur' => $v['client_facture_id'] ?? null, 'texte_valeur' => $v['client_facture_nom'] ?? '', 'sauf' => $c['id'] ?? 0, 'erreur' => $erreurs['client_facture_id'] ?? null]) ?>
    <?= champ('compte_compta', 'N° de compte comptable', $v, $erreurs, ['attrs' => 'maxlength="20"']) ?>
    <?= champ('phytolicence', 'N° de phytolicence', $v, $erreurs, ['attrs' => 'maxlength="30"']) ?>
  </div>
  <details<?= !empty($erreurs['remise_defaut']) || (float)($v['remise_defaut'] ?? 0) > 0 ? ' open' : '' ?>><summary>Remise</summary>
    <div class="grille-champs"><?= champ('remise_defaut', 'Remise par défaut (%)', $v, $erreurs, ['attrs' => 'inputmode="decimal"', 'valeur' => nombre_fr($v['remise_defaut'] ?? 0)]) ?></div>
  </details>
  </fieldset>

  <fieldset><legend>Dictée</legend>
    <?= champ('surnoms', 'Surnoms', $v, $erreurs, ['type' => 'textarea', 'aide' => 'Les mots que disent les chauffeurs, un par ligne (« le Tilleul », « Jean du Tilleul »).']) ?>
  </fieldset>

  <div class="boutons">
    <button class="bouton bouton-jaune"><?= $doublons ? 'Enregistrer quand même' : 'Enregistrer' ?></button>
    <a class="bouton" href="<?= e($c ? url('client', ['id' => $c['id']]) : url('clients')) ?>">Annuler</a>
  </div>
</form>
