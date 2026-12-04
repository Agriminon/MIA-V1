<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; $v = fn($k) => $p[$k] ?? null; ?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('pleins')) ?>">‹ Pleins</a></p>
    <h1><?= $p ? e('Plein ' . $p['tracteur_nom'] . ' · ' . date_fr($p['date'])) : 'Nouveau plein' ?>
      <?php if ($p): ?><?= $p['archive_le'] ? etiquette('archivé', 'archive') : ($p['statut'] === 'valide' ? etiquette('validé', 'ok') : etiquette('à valider')) ?><?php endif; ?></h1>
    <?php if ($p): ?><p class="sous-titre"><?= $p['source'] === 'bureau' ? 'Encodé au bureau' : 'Envoyé du téléphone le ' . e(date_fr($p['envoye_le'], true)) ?>
      <?= $p['conso_l_h'] !== null ? ' · consommation ' . e(nombre_fr($p['conso_l_h'], 1)) . ' L/h' : ' · consommation : il faut le compteur de ce plein et du précédent' ?><?= $p['archive_le'] ? ' · archivé : ' . e($p['motif_archive']) : '' ?></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?>
      <button class="bouton" form="form-plein" name="action" value="enregistrer"><?= $p ? 'Enregistrer' : 'Créer' ?></button>
      <?php if (!$p || $p['statut'] === 'a_valider'): ?><button class="bouton bouton-jaune" form="form-plein" name="action" value="valider">Valider</button><?php endif; ?>
    <?php endif; ?>
    <?php if ($p && $p['statut'] === 'valide' && !$p['archive_le'] && peut('pleins', 'modifier')): ?>
      <form method="post"><?= champ_csrf() ?><button class="bouton" name="action" value="devalider">Dévalider</button></form>
    <?php endif; ?>
    <?php if ($p && peut('pleins', 'supprimer')): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <?php if (!$p['archive_le']): ?>
          <form method="post" class="formulaire" data-confirmer="Archiver ce plein ?"><?= champ_csrf() ?>
            <label for="motif">Archiver : motif</label><input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Doublon, erreur…">
            <datalist id="motifs"><option value="Doublon"><option value="Erreur d'encodage"></datalist>
            <button class="bouton bouton-danger" name="action" value="archiver">Archiver</button></form>
        <?php else: ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="desarchiver">Désarchiver</button></form><?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
</header>
<form id="form-plein" method="post" class="travail-blocs">
  <?= champ_csrf() ?><input type="hidden" name="version" value="<?= (int)$v('version') ?>">
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte"><div class="grille-champs">
    <div class="champ"><label for="date">Date <span class="requis">*</span></label><input id="date" type="date" name="date" value="<?= e($v('date') ?? date('Y-m-d')) ?>" required></div>
    <div class="champ"><label for="tracteur_id">Tracteur <span class="requis">*</span></label>
      <select id="tracteur_id" name="tracteur_id" required><option value="">Choisir…</option>
        <?php foreach ($tracteurs as $t): ?><option value="<?= (int)$t['id'] ?>"<?= $tracteur_defaut === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></div>
    <div class="champ"><label for="litres">Litres <span class="requis">*</span></label><input id="litres" name="litres" inputmode="decimal" required value="<?= $v('litres') !== null ? e(nombre_fr($v('litres'), 1)) : '' ?>"></div>
    <div class="champ"><label for="citerne_id">Citerne <span class="requis">*</span></label>
      <select id="citerne_id" name="citerne_id" required><option value="">Choisir…</option>
        <?php foreach ($citernes as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$v('citerne_id') === (int)$c['id'] || (!$p && count($citernes) === 1) ? ' selected' : '' ?>><?= e($c['nom'] . ' (' . $c['carburant'] . ')') ?></option><?php endforeach; ?></select></div>
    <div class="champ"><label for="compteur">Compteur (h)</label><input id="compteur" name="compteur" inputmode="decimal" value="<?= $v('compteur') !== null ? e(nombre_fr($v('compteur'), 1)) : '' ?>"><p class="aide">Conseillé : sans lui, pas de consommation.</p></div>
    <div class="champ"><label for="ouvrier_id">Chauffeur</label>
      <select id="ouvrier_id" name="ouvrier_id"><option value="">—</option>
        <?php foreach ($ouvriers as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$v('ouvrier_id') === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="champ"><label for="remarque">Remarque</label><textarea id="remarque" name="remarque" rows="2"><?= e($v('remarque')) ?></textarea></div>
  </section>
  </fieldset>
</form>
<?php if ($p): ?>
<?= $p ? rendre('partiels/dictees', ['type' => 'plein', 'uuid' => $p['uuid'] ?? null]) : '' ?>
<section class="carte"><h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <ul class="liste-historique"><?php foreach ($historique as $hh): ?><li><?= e(str_replace('le travail', 'le plein', phrase_historique($hh))) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endif; ?>
