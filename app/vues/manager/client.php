<?php
$id = (int)$c['id'];
$info = fn($v) => $v !== null && $v !== '' ? e($v) : '<span class="doux">—</span>';
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('clients')) ?>">‹ Clients</a> · N° <?= (int)$c['numero_client'] ?></p>
    <h1><?= e($c['nom']) ?>
      <?= $c['nouveau'] ? etiquette('nouveau') : '' ?>
      <?= $c['archive_le'] ? etiquette('archivé', 'archive') : '' ?>
    </h1>
    <?php if ($c['localite']): ?><p class="sous-titre"><?= e($c['localite']) ?></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($c['nouveau'] && !$c['archive_le'] && peut('clients', 'modifier')): ?>
      <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="verifie"><button class="bouton bouton-jaune">Vérifié</button></form>
    <?php endif; ?>
    <?php if (!$c['archive_le'] && peut('clients', 'modifier')): ?>
      <a class="bouton" href="<?= e(url('client-modifier', ['id' => $id])) ?>">Modifier</a>
    <?php endif; ?>
    <?php if (peut('clients', 'supprimer')): ?>
      <?php if (!$c['archive_le']): ?>
        <form method="post" data-confirmer="Archiver <?= e($c['nom']) ?> ?<?= $enAttente ? ' Attention : ' . $enAttente . ' travaux en attente.' : '' ?> Il ne sortira plus dans les listes du mobile.">
          <?= champ_csrf() ?><input type="hidden" name="action" value="archiver"><button class="bouton bouton-danger">Archiver</button></form>
      <?php elseif (!$c['fusionne_dans_id']): ?>
        <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="desarchiver"><button class="bouton">Désarchiver</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</header>

<?php if ($fusionneDans): ?>
  <p class="avertissement">Ce client a été fusionné dans <a href="<?= e(url('client', ['id' => $fusionneDans['id']])) ?>"><strong><?= e($fusionneDans['nom']) ?></strong></a>.</p>
<?php endif; ?>
<?php if ($enAttente): ?>
  <p class="avertissement"><?= $enAttente ?> travaux en attente de validation pour ce client.</p>
<?php endif; ?>

<?php if ($c['nouveau'] && !$c['archive_le'] && peut('clients', 'modifier')): ?>
<details class="carte">
  <summary>C'est un doublon de…</summary>
  <form method="post" class="formulaire" data-confirmer="Fusionner : <?= (int)$apercuFusion['travaux'] ?> travaux et <?= (int)$apercuFusion['parcelles'] ?> parcelles seront déplacés vers le client choisi, puis ce client sera archivé. Continuer ?">
    <?= champ_csrf() ?><input type="hidden" name="action" value="fusionner">
    <p class="aide">Choisissez le bon client. MIA y déplacera <?= (int)$apercuFusion['travaux'] ?> travaux et <?= (int)$apercuFusion['parcelles'] ?> parcelles, puis archivera celui-ci.</p>
    <?= rendre('partiels/choix_client', ['nom' => 'bon_client_id', 'libelle' => 'Bon client', 'id_valeur' => null, 'texte_valeur' => '', 'sauf' => $id]) ?>
    <div><button class="bouton bouton-jaune">Fusionner</button></div>
  </form>
</details>
<?php endif; ?>

<nav class="onglets" aria-label="Onglets de la fiche">
  <?php foreach ($onglets as $cle => $t): ?>
    <a class="onglet<?= $onglet === $cle ? ' actif' : '' ?>" href="<?= e(url('client', ['id' => $id, 'onglet' => $cle])) ?>"><?= e($t) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($onglet === 'infos'): ?>
<div class="infos">
  <section class="carte"><h2>Identité</h2><dl>
    <dt>Nom</dt><dd><?= $info($c['nom']) ?></dd>
    <dt>Nom de facturation</dt><dd><?= $info($c['nom_facturation']) ?></dd>
    <dt>N° client</dt><dd><?= (int)$c['numero_client'] ?></dd>
    <dt>Commentaire</dt><dd><?= $c['commentaire'] ? nl2br(e($c['commentaire'])) : $info(null) ?></dd>
  </dl></section>
  <section class="carte"><h2>Adresse et contact</h2><dl>
    <dt>Adresse</dt><dd><?= $info($c['rue']) ?><br><?= e(trim(($c['code_postal'] ?? '') . ' ' . ($c['localite'] ?? ''))) ?> <?= $c['pays'] !== 'BE' ? '(' . e($pays[$c['pays']] ?? $c['pays']) . ')' : '' ?></dd>
    <dt>Téléphone</dt><dd><?= $c['telephone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $c['telephone'])) . '">' . e($c['telephone']) . '</a>' : $info(null) ?></dd>
    <dt>GSM</dt><dd><?= $c['gsm'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $c['gsm'])) . '">' . e($c['gsm']) . '</a>' : $info(null) ?></dd>
    <dt>Personne de contact</dt><dd><?= $info($c['contact']) ?></dd>
    <dt>E-mail</dt><dd><?= $c['email'] ? '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>' : $info(null) ?></dd>
  </dl></section>
  <section class="carte"><h2>Facturation</h2><dl>
    <dt>Type TVA</dt><dd><?= e($types[$c['type_tva']] ?? $c['type_tva']) ?></dd>
    <dt>N° TVA</dt><dd><?= $info($c['numero_tva']) ?></dd>
    <dt>N° d'entreprise</dt><dd><?= $info($c['numero_entreprise']) ?></dd>
    <dt>Client à facturer</dt><dd><?= $c['client_facture_id'] ? '<a href="' . e(url('client', ['id' => $c['client_facture_id']])) . '">' . e($c['client_facture_nom']) . '</a>' : $info(null) ?></dd>
    <dt>Compte comptable</dt><dd><?= $info($c['compte_compta']) ?></dd>
    <dt>Phytolicence</dt><dd><?= $info($c['phytolicence']) ?></dd>
    <dt>Remise par défaut</dt><dd><?= e(nombre_fr($c['remise_defaut'])) ?> %</dd>
  </dl></section>
  <section class="carte"><h2>Dictée</h2><dl>
    <dt>Surnoms</dt><dd><?= $c['surnoms'] ? nl2br(e($c['surnoms'])) : $info(null) ?></dd>
  </dl>
  <?php if ($c['verifie_le']): ?><p class="aide">Vérifié le <?= e(date_fr($c['verifie_le'], true)) ?>.</p><?php endif; ?>
  </section>
</div>
<?php elseif ($onglet === 'parcelles'): ?>
  <?php if (!isset($parcelles)): ?>
    <section class="carte"><p class="vide">Les parcelles arrivent avec la fiche 2.</p></section>
  <?php else: ?>
    <?= rendre('manager/client_parcelles', ['c' => $c, 'parcelles' => $parcelles]) ?>
  <?php endif; ?>
<?php elseif ($onglet === 'travaux'): ?><?= rendre('partiels/travaux_fiche', ['travaux' => $travaux]) ?>
<?php elseif ($onglet === 'statistiques'): ?>
  <?= rendre('partiels/statistiques', ['fiche' => 'client', 'id' => (int)$id]) ?>
<?php elseif ($onglet === 'travaux' || $onglet === 'statistiques'): ?>
  <section class="carte"><p class="vide">Les statistiques arrivent avec une prochaine fiche.</p></section>
<?php elseif ($onglet === 'acces'): ?>
  <?= rendre('manager/client_acces', get_defined_vars()) ?>
<?php elseif ($onglet === 'notes'): ?>
  <?= rendre('partiels/notes', ['notes' => $notes, 'module' => 'clients']) ?>
<?php elseif ($onglet === 'fichiers'): ?>
  <?= rendre('partiels/fichiers', ['fichiers' => $fichiers, 'module' => 'clients']) ?>
<?php elseif ($onglet === 'historique'): ?>
  <?= rendre('partiels/historique', ['historique' => $historique]) ?>
<?php endif; ?>
