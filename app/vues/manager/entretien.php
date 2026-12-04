<?php
require_once MIA_RACINE . '/app/lib/entretiens.php';
$v = fn($k) => $x[$k] ?? null;
$h = fn($k) => $x && $x[$k] ? date('H:i', strtotime($x[$k])) : '';
$lignesProduits = array_merge($produits, array_fill(0, max(2, 4 - count($produits)), ['produit_id' => 0, 'quantite' => null]));
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('entretiens')) ?>">‹ Entretiens</a></p>
    <h1><?= $x ? e($x['type_nom'] . ' · ' . $x['materiel_nom']) : 'Nouvel entretien' ?>
      <?php if ($x): ?><?= $x['archive_le'] ? etiquette('archivé', 'archive') : ($x['statut'] === 'valide' ? etiquette('validé', 'ok') : etiquette('à valider')) ?><?php endif; ?></h1>
    <?php if ($x): ?><p class="sous-titre"><?= e(date_fr($x['date'])) ?> · <?= $x['source'] === 'bureau' ? 'Encodé au bureau' : 'Envoyé du téléphone le ' . e(date_fr($x['envoye_le'], true)) ?><?= $x['archive_le'] ? ' · archivé : ' . e($x['motif_archive']) : '' ?>
      · <a href="<?= e(materiel_url($x['materiel_type'], (int)$x['materiel_id'])) ?>">voir le plan d'entretien</a></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?>
      <button class="bouton" form="form-entretien" name="action" value="enregistrer"><?= $x ? 'Enregistrer' : 'Créer' ?></button>
      <?php if (!$x || $x['statut'] === 'a_valider'): ?><button class="bouton bouton-jaune" form="form-entretien" name="action" value="valider">Valider</button><?php endif; ?>
    <?php endif; ?>
    <?php if ($x && $x['statut'] === 'valide' && !$x['archive_le'] && peut('entretiens', 'modifier')): ?>
      <form method="post"><?= champ_csrf() ?><button class="bouton" name="action" value="devalider">Dévalider</button></form>
    <?php endif; ?>
    <?php if ($x && peut('entretiens', 'supprimer')): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <?php if (!$x['archive_le']): ?>
          <form method="post" class="formulaire" data-confirmer="Archiver cet entretien ?"><?= champ_csrf() ?>
            <label for="motif">Archiver : motif</label><input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Doublon, erreur…">
            <datalist id="motifs"><option value="Doublon"><option value="Erreur d'encodage"></datalist>
            <button class="bouton bouton-danger" name="action" value="archiver">Archiver</button></form>
        <?php else: ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="desarchiver">Désarchiver</button></form><?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
</header>
<?php if ($avert): ?><p class="avertissement" role="status"><?= e($avert) ?></p><?php endif; ?>

<form id="form-entretien" method="post" class="travail-blocs" data-releve>
  <?= champ_csrf() ?><input type="hidden" name="version" value="<?= (int)$v('version') ?>">
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte">
    <div class="grille-champs">
      <div class="champ"><label for="materiel">Tracteur ou outil <span class="requis">*</span></label>
        <select id="materiel" name="materiel" required><option value="">Choisir…</option>
          <?php foreach ($choix as $groupe => $opts): ?><optgroup label="<?= e($groupe) ?>"><?php foreach ($opts as $val => $nom): ?><option value="<?= e($val) ?>"<?= $materiel === $val ? ' selected' : '' ?>><?= e($nom) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="champ"><label for="type_id">Entretien <span class="requis">*</span></label>
        <select id="type_id" name="type_id" required><option value="">Choisir…</option>
          <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"<?= $type_id === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="champ"><label for="ouvrier_id">Fait par</label>
        <select id="ouvrier_id" name="ouvrier_id"><option value="">—</option>
          <?php foreach ($ouvriers as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$v('ouvrier_id') === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="champ"><label for="date">Date <span class="requis">*</span></label><input id="date" type="date" name="date" value="<?= e($v('date') ?? date('Y-m-d')) ?>" required></div>
      <div class="champ"><label for="debut">Début</label><input id="debut" type="time" step="300" name="debut" value="<?= e($h('debut')) ?>" data-heure-r="debut"></div>
      <div class="champ"><label for="fin">Fin</label><input id="fin" type="time" step="300" name="fin" value="<?= e($h('fin')) ?>" data-heure-r="fin"></div>
      <div class="champ"><span class="etiquette-champ">Durée</span><strong class="duree-calculee" data-duree-r><?= e(duree_fr($v('duree_min') !== null ? (int)$v('duree_min') : null)) ?></strong></div>
      <div class="champ"><label for="compteur">Compteur (h)</label><input id="compteur" name="compteur" inputmode="decimal" value="<?= $v('compteur') !== null ? e(nombre_fr($v('compteur'), 1)) : '' ?>"></div>
    </div>
  </section>
  <section class="carte">
    <h2>Produits et pièces</h2>
    <div class="tableau-boite"><table class="tableau"><thead><tr><th>Produit</th><th class="nombre">Quantité</th></tr></thead><tbody>
      <?php foreach ($lignesProduits as $i => $lp): ?>
        <tr><td><select name="produit_id[<?= $i ?>]" aria-label="Produit <?= $i + 1 ?>"><option value="">—</option>
          <?php $cat = null; foreach ($tous_produits as $p): if ($cat !== $p['categorie']): if ($cat !== null) echo '</optgroup>'; $cat = $p['categorie']; ?><optgroup label="<?= e($cat) ?>"><?php endif; ?>
            <option value="<?= (int)$p['id'] ?>"<?= (int)$lp['produit_id'] === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['nom']) ?></option>
          <?php endforeach; if ($cat !== null) echo '</optgroup>'; ?></select></td>
          <td class="nombre"><input name="quantite[<?= $i ?>]" inputmode="decimal" size="8" aria-label="Quantité <?= $i + 1 ?>" value="<?= $lp['quantite'] !== null ? e(nombre_fr($lp['quantite'], 2)) : '' ?>"></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="aide">Enregistrez pour avoir d'autres lignes vides.</p>
    <div class="grille-champs">
      <div class="champ"><label for="pieces">Pièces (texte libre)</label><textarea id="pieces" name="pieces" rows="2"><?= e($v('pieces')) ?></textarea></div>
      <div class="champ"><label for="cout">Coût (€)</label><input id="cout" name="cout" inputmode="decimal" value="<?= $v('cout') !== null ? e(nombre_fr($v('cout'), 2)) : '' ?>"></div>
    </div>
    <div class="champ"><label for="remarque">Remarque</label><textarea id="remarque" name="remarque" rows="2"><?= e($v('remarque')) ?></textarea></div>
  </section>
  </fieldset>
</form>
<?php if ($x): ?>
<?= $x ? rendre('partiels/dictees', ['type' => 'entretien', 'uuid' => $x['uuid'] ?? null]) : '' ?>
<section class="carte"><h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <ul class="liste-historique"><?php foreach ($historique as $hh): ?><li><?= e(str_replace('le travail', "l'entretien", phrase_historique($hh))) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endif; ?>
