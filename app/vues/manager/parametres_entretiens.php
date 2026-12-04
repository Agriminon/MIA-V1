<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Entretiens et citernes</h1></div></header>
<div class="infos">
<section class="carte">
  <h2>Types d'entretien</h2>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Type</th><th class="nombre">Faits</th><th></th></tr></thead><tbody>
  <?php foreach ($types as $t): $n = (int)valeur('SELECT COUNT(*) FROM entretiens WHERE type_id = ?', [$t['id']]); ?>
    <tr<?= $t['archive_le'] ? ' class="doux"' : '' ?>><td><?= e($t['nom']) ?> <?= $t['archive_le'] ? etiquette('archivé', 'archive') : '' ?></td><td class="nombre"><?= $n ?: '' ?></td>
      <td class="boutons">
        <?php if (peut('parametres', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('parametres-entretiens', ['type' => $t['id']])) ?>">Modifier</a><?php endif; ?>
        <?php if (peut('parametres', 'supprimer')): ?><form method="post"><?= champ_csrf() ?><input type="hidden" name="quoi" value="type"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="bouton bouton-petit" name="action" value="<?= $t['archive_le'] ? 'desarchiver' : 'archiver' ?>"><?= $t['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form><?php endif; ?>
      </td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php if (peut('parametres', !empty($vt['id']) ? 'modifier' : 'ajouter')): ?>
  <form method="post" class="formulaire" style="margin-top:16px">
    <?= champ_csrf() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="quoi" value="type"><input type="hidden" name="id" value="<?= (int)($vt['id'] ?? 0) ?>">
    <div class="champ"><label for="t-nom"><?= !empty($vt['id']) ? 'Renommer le type' : 'Nouveau type' ?> <span class="requis">*</span></label><input id="t-nom" name="nom" maxlength="60" required value="<?= e($vt['nom'] ?? '') ?>" placeholder="Vidange hydraulique"></div>
    <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><?php if (!empty($vt['id'])): ?><a class="bouton" href="<?= e(url('parametres-entretiens')) ?>">Annuler</a><?php endif; ?></div>
  </form>
  <?php endif; ?>
</section>
<section class="carte">
  <h2>Citernes</h2>
  <?php if (!$citernes): ?><p class="vide">Aucune citerne. Ajoutez-en une pour que les chauffeurs puissent encoder leurs pleins.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Citerne</th><th>Carburant</th><th class="nombre">Capacité</th><th></th></tr></thead><tbody>
  <?php foreach ($citernes as $c): ?>
    <tr<?= $c['archive_le'] ? ' class="doux"' : '' ?>><td><?= e($c['nom']) ?> <?= $c['archive_le'] ? etiquette('archivé', 'archive') : '' ?></td><td><?= e($c['carburant']) ?></td><td class="nombre"><?= $c['capacite_l'] ? e(nombre_fr($c['capacite_l'], 0)) . ' L' : '' ?></td>
      <td class="boutons">
        <?php if (peut('parametres', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('parametres-entretiens', ['citerne' => $c['id']])) ?>">Modifier</a><?php endif; ?>
        <?php if (peut('parametres', 'supprimer')): ?><form method="post"><?= champ_csrf() ?><input type="hidden" name="quoi" value="citerne"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="bouton bouton-petit" name="action" value="<?= $c['archive_le'] ? 'desarchiver' : 'archiver' ?>"><?= $c['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form><?php endif; ?>
      </td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php if (peut('parametres', !empty($vc['id']) ? 'modifier' : 'ajouter')): ?>
  <form method="post" class="formulaire" style="margin-top:16px">
    <h2><?= !empty($vc['id']) ? 'Modifier la citerne' : 'Nouvelle citerne' ?></h2>
    <?= champ_csrf() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="quoi" value="citerne"><input type="hidden" name="id" value="<?= (int)($vc['id'] ?? 0) ?>">
    <div class="champ"><label for="c-nom">Nom <span class="requis">*</span></label><input id="c-nom" name="nom" maxlength="60" required value="<?= e($vc['nom'] ?? '') ?>" placeholder="Citerne de la cour"></div>
    <div class="champ"><label for="c-carburant">Carburant</label><input id="c-carburant" name="carburant" maxlength="40" list="carburants" value="<?= e($vc['carburant'] ?? 'Gasoil') ?>"><datalist id="carburants"><option value="Gasoil"><option value="Gasoil routier"><option value="AdBlue"><option value="Essence"></datalist></div>
    <div class="champ"><label for="c-capacite">Capacité (litres)</label><input id="c-capacite" name="capacite_l" inputmode="numeric" value="<?= e((string)($vc['capacite_l'] ?? '')) ?>"></div>
    <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button><?php if (!empty($vc['id'])): ?><a class="bouton" href="<?= e(url('parametres-entretiens')) ?>">Annuler</a><?php endif; ?></div>
  </form>
  <?php endif; ?>
</section>
</div>
