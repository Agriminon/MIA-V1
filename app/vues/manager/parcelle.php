<?php require_once MIA_RACINE . '/app/lib/parcelles.php'; $id = (int)$pa['id']; $info = fn($v) => $v !== null && $v !== '' ? e($v) : '<span class="doux">—</span>'; ?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('parcelles')) ?>">‹ Parcelles</a> · <a href="<?= e(url('client', ['id' => $pa['client_id'], 'onglet' => 'parcelles'])) ?>"><?= e($pa['client_nom']) ?></a></p>
    <h1><?= e($pa['nom']) ?> <?= $pa['nouveau'] ? etiquette('nouveau') : '' ?> <?= $pa['archive_le'] ? etiquette('archivée', 'archive') : '' ?></h1>
    <p class="sous-titre"><?= e(nombre_fr($pa['surface_ha'])) ?> ha · <?= $cultureActuelle ? pastille_culture($cultureActuelle['nom'], $cultureActuelle['couleur']) . ' jusqu\'au ' . e(date_fr($cultureActuelle['fin'])) : 'pas de culture en cours' ?></p>
  </div>
  <div class="boutons">
    <a class="bouton" href="<?= e(url('parcelle-pdf', ['id' => $pa['id']])) ?>" target="_blank" rel="noopener">Fiche parcelle PDF</a>
    <?php if ($pa['nouveau'] && !$pa['archive_le'] && peut('parcelles', 'modifier')): ?>
      <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="verifie"><button class="bouton bouton-jaune">Vérifié</button></form>
    <?php endif; ?>
    <?php if (!$pa['archive_le'] && peut('parcelles', 'modifier')): ?>
      <a class="bouton" href="<?= e(url('parcelle-modifier', ['id' => $id])) ?>">Modifier</a>
    <?php endif; ?>
    <?php if (peut('parcelles', 'supprimer')): ?>
      <?php if (!$pa['archive_le']): ?>
        <form method="post" data-confirmer="Archiver <?= e($pa['nom']) ?> ? Elle ne sortira plus sur le mobile. Ses travaux restent."><?= champ_csrf() ?><input type="hidden" name="action" value="archiver"><button class="bouton bouton-danger">Archiver</button></form>
      <?php elseif (!$pa['fusionne_dans_id']): ?>
        <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="desarchiver"><button class="bouton">Désarchiver</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</header>

<?php if ($pa['nouveau'] && !$pa['archive_le'] && $autres && peut('parcelles', 'modifier')): ?>
<details class="carte"><summary>C'est un doublon de…</summary>
  <form method="post" class="boutons" data-confirmer="Fusionner : ses assolements, travaux, notes et fichiers passent sur la parcelle choisie, puis celle-ci est archivée. Continuer ?">
    <?= champ_csrf() ?><input type="hidden" name="action" value="fusionner">
    <label class="cache" for="bonne-parcelle">Bonne parcelle</label>
    <select id="bonne-parcelle" name="bonne_parcelle_id" required style="min-height:44px"><option value="">Choisir la bonne parcelle…</option>
      <?php foreach ($autres as $o): ?><option value="<?= (int)$o['id'] ?>"><?= e($o['nom']) ?></option><?php endforeach; ?>
    </select>
    <button class="bouton bouton-jaune">Fusionner</button>
  </form>
</details>
<?php endif; ?>

<nav class="onglets" aria-label="Onglets de la fiche">
  <?php foreach ($onglets as $cle => $t): ?>
    <a class="onglet<?= $onglet === $cle ? ' actif' : '' ?>" href="<?= e(url('parcelle', ['id' => $id, 'onglet' => $cle])) ?>"><?= e($t) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($onglet === 'infos'): ?>
  <section class="carte infos"><dl>
    <dt>Client</dt><dd><a href="<?= e(url('client', ['id' => $pa['client_id']])) ?>"><?= e($pa['client_nom']) ?></a></dd>
    <dt>Nom</dt><dd><?= e($pa['nom']) ?></dd>
    <dt>Surface</dt><dd><?= e(nombre_fr($pa['surface_ha'])) ?> ha</dd>
    <dt>Numéro</dt><dd><?= $info($pa['numero']) ?></dd>
    <dt>Commentaire</dt><dd><?= $pa['commentaire'] ? nl2br(e($pa['commentaire'])) : $info(null) ?></dd>
    <dt>Contour GPS</dt><dd><?= $pa['contour'] ? 'oui' : 'non (import avec les fiches 19 et 20)' ?></dd>
  </dl></section>
<?php elseif ($onglet === 'assolements'): ?>
  <section class="carte">
    <div class="boutons" style="justify-content:space-between"><h2 style="margin:0">Assolements</h2>
      <?php if (peut('parcelles', 'ajouter')): ?><a class="bouton" href="<?= e(url('assolement-modifier', ['client_id' => $pa['client_id'], 'parcelles' => [$id]])) ?>">Nouvel assolement</a><?php endif; ?></div>
    <?php if (!$assolements): ?><p class="vide">Pas encore d'assolement.</p><?php else: ?>
    <div class="tableau-boite"><table class="tableau"><thead><tr><th>Culture</th><th>Début</th><th>Fin</th><th>Commentaire</th><th></th></tr></thead><tbody>
      <?php foreach ($assolements as $a): ?>
      <tr><td><?= pastille_culture($a['culture_nom'], $a['culture_couleur']) ?></td><td><?= e(date_fr($a['debut'])) ?></td><td><?= e(date_fr($a['fin'])) ?></td><td class="doux"><?= e($a['commentaire']) ?></td>
        <td><?php if (peut('parcelles', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('assolement-modifier', ['id' => $a['id']])) ?>">Modifier</a><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
<?php elseif ($onglet === 'travaux'): ?><?= rendre('partiels/travaux_fiche', ['travaux' => $travaux]) ?>
<?php elseif ($onglet === 'travaux' || $onglet === 'statistiques'): ?>
  <section class="carte"><p class="vide">Les statistiques arrivent avec une prochaine fiche.</p></section>
<?php elseif ($onglet === 'notes'): ?>
  <?= rendre('partiels/notes', ['notes' => $notes, 'module' => 'parcelles']) ?>
<?php elseif ($onglet === 'fichiers'): ?>
  <?= rendre('partiels/fichiers', ['fichiers' => $fichiers, 'module' => 'parcelles']) ?>
<?php elseif ($onglet === 'historique'): ?>
  <?= rendre('partiels/historique', ['historique' => $historique]) ?>
<?php endif; ?>
