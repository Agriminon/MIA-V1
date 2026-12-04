<?php
require_once MIA_RACINE . '/app/lib/releves.php';
$v = fn($k) => $r[$k] ?? null;
$h = fn($k) => $r && $r[$k] ? date('H:i', strtotime($r[$k])) : '';
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('releves')) ?>">‹ Relevés d'heures</a></p>
    <h1><?= $r ? e($r['prenom'] . ' ' . $r['ouvrier_nom'] . ' · ' . date_fr($r['date'])) : 'Nouveau relevé' ?>
      <?php if ($r): ?><?= $r['archive_le'] ? etiquette('archivé', 'archive') : ($r['statut'] === 'valide' ? etiquette('validé', 'ok') : etiquette('à valider')) ?><?php endif; ?></h1>
    <?php if ($r): ?><p class="sous-titre"><?= $r['source'] === 'bureau' ? 'Encodé au bureau' : 'Envoyé du téléphone le ' . e(date_fr($r['envoye_le'], true)) ?><?= $r['archive_le'] ? ' · archivé : ' . e($r['motif_archive']) : '' ?></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?>
      <button class="bouton" form="form-releve" name="action" value="enregistrer"><?= $r ? 'Enregistrer' : 'Créer' ?></button>
      <?php if (!$r || $r['statut'] === 'a_valider'): ?><button class="bouton bouton-jaune" form="form-releve" name="action" value="valider">Valider</button><?php endif; ?>
    <?php endif; ?>
    <?php if ($r && $r['statut'] === 'valide' && !$r['archive_le'] && peut('releves', 'modifier')): ?>
      <form method="post"><?= champ_csrf() ?><button class="bouton" name="action" value="devalider">Dévalider</button></form>
    <?php endif; ?>
    <?php if ($r && peut('releves', 'supprimer')): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <?php if (!$r['archive_le']): ?>
          <form method="post" class="formulaire" data-confirmer="Archiver ce relevé ?"><?= champ_csrf() ?>
            <label for="motif">Archiver : motif</label><input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Doublon, erreur…">
            <datalist id="motifs"><option value="Doublon"><option value="Erreur d'encodage"></datalist>
            <button class="bouton bouton-danger" name="action" value="archiver">Archiver</button></form>
        <?php else: ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="desarchiver">Désarchiver</button></form><?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
</header>
<?php if ($chevauche): ?><p class="avertissement" role="status">Ce relevé chevauche <?= count($chevauche) ?> autre(s) relevé(s) du même ouvrier :
  <?php foreach ($chevauche as $c): ?><a href="<?= e(url('releve', ['id' => $c['id']])) ?>"><?= e($c['type_nom'] . ' ' . date('d/m H:i', strtotime($c['debut'])) . ' → ' . date('H:i', strtotime($c['fin']))) ?></a> <?php endforeach; ?>. Ce n'est pas bloquant.</p><?php endif; ?>

<form id="form-releve" method="post" class="travail-blocs" data-releve data-type-travail="<?= (int)$type_travail ?>">
  <?= champ_csrf() ?><input type="hidden" name="version" value="<?= (int)$v('version') ?>">
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte">
    <div class="grille-champs">
      <div class="champ"><label for="ouvrier_id">Ouvrier <span class="requis">*</span></label>
        <select id="ouvrier_id" name="ouvrier_id" required><option value="">Choisir…</option>
          <?php foreach ($ouvriers as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$v('ouvrier_id') === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="champ"><label for="type_id">Type <span class="requis">*</span></label>
        <select id="type_id" name="type_id" required>
          <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)($v('type_id') ?? $type_travail) === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="champ"><label for="date"><?= $r ? 'Date' : 'Date (ou du…)' ?> <span class="requis">*</span></label><input id="date" type="date" name="date" value="<?= e($v('date') ?? date('Y-m-d')) ?>" required></div>
      <?php if (!$r): ?>
        <div class="champ"><label for="au">… au (congé de plusieurs jours)</label><input id="au" type="date" name="au">
          <label class="aide"><input type="checkbox" name="sans_weekend" value="1" checked> Sauter les samedis et dimanches</label></div>
      <?php endif; ?>
    </div>
    <div class="grille-champs">
      <div class="champ"><label for="debut">Début</label><input id="debut" type="time" step="300" name="debut" value="<?= e($h('debut')) ?>" data-heure-r="debut"></div>
      <div class="champ"><label for="fin">Fin <span class="aide">(plus tôt que le début = le lendemain)</span></label><input id="fin" type="time" step="300" name="fin" value="<?= e($h('fin')) ?>" data-heure-r="fin"></div>
      <div class="champ"><label for="duree_h">Ou seulement une durée (heures)</label><input id="duree_h" name="duree_h" inputmode="decimal" placeholder="8" value="<?= $r && !$r['debut'] && $r['duree_min'] !== null ? e(nombre_fr($r['duree_min'] / 60)) : '' ?>"><p class="aide">Pour une absence sans heures (congé de 8 h).</p></div>
      <?php foreach (ARRETS_RELEVE as $k => $l): ?>
        <div class="champ"><label for="a_<?= $k ?>"><?= e($l) ?> (min)</label><input id="a_<?= $k ?>" type="number" min="0" max="1440" step="5" name="<?= $k ?>_min" value="<?= (int)$v($k . '_min') ?>"<?= $k === 'pause' ? ' data-heure-r="pause"' : '' ?>></div>
      <?php endforeach; ?>
      <div class="champ"><label for="km">Kilomètres</label><input id="km" name="km" inputmode="decimal" value="<?= $v('km') !== null ? e(nombre_fr($v('km'), 1)) : '' ?>"></div>
      <div class="champ"><span class="etiquette-champ">Durée (fin − début − pause)</span><strong class="duree-calculee" data-duree-r><?= e(duree_fr($v('duree_min') !== null ? (int)$v('duree_min') : null)) ?></strong></div>
    </div>
    <div class="champ"><label for="commentaire">Commentaire</label><textarea id="commentaire" name="commentaire" rows="2"><?= e($v('commentaire')) ?></textarea></div>
  </section>
  </fieldset>
</form>
<?php if ($r): ?>
<?= $r ? rendre('partiels/dictees', ['type' => 'prestation', 'uuid' => $r['uuid'] ?? null]) : '' ?>
<section class="carte"><h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <ul class="liste-historique"><?php foreach ($historique as $x): ?><li><?= e(str_replace('le travail', 'le relevé', phrase_historique($x))) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endif; ?>
