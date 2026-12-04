<?php $val = fn($k) => $v[$k] ?? ''; $groupes = []; foreach ($produits as $p) $groupes[$p['categorie']][] = $p; ?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e($m && $m['type'] === 'travail' ? url('produit', ['id' => $m['produit_id'], 'onglet' => 'stock']) : url($liste)) ?>">‹ <?= $m && in_array($m['type'], ['travail', 'inventaire'], true) ? 'Produit' : ($type === 'sortie' ? 'Sorties' : 'Entrées') ?></a></p>
    <h1><?= e($titre) ?> <?= $m && $m['archive_le'] ? etiquette('archivé', 'archive') : '' ?></h1>
    <?php if ($m && $m['archive_le']): ?><p class="sous-titre">Archivé : <?= e($m['motif_archive']) ?></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?><button class="bouton bouton-jaune" form="form-mouvement"><?= $m ? 'Enregistrer' : 'Enregistrer' ?></button>
      <?php if (!$m): ?><button class="bouton" form="form-mouvement" name="encore" value="1">Enregistrer et encoder une autre</button><?php endif; ?><?php endif; ?>
    <?php if ($m && $m['type'] !== 'travail' && peut('produits', 'supprimer')): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <?php if (!$m['archive_le']): ?>
          <form method="post" class="formulaire" data-confirmer="Archiver ce mouvement ? Le stock sera recalculé."><?= champ_csrf() ?>
            <label for="motif">Archiver : motif</label><input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Doublon, erreur…">
            <datalist id="motifs"><option value="Doublon"><option value="Erreur d'encodage"></datalist>
            <button class="bouton bouton-danger" name="action" value="archiver">Archiver</button></form>
        <?php else: ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="desarchiver">Désarchiver</button></form><?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
</header>
<?php if ($m && $m['type'] === 'travail'): ?>
  <section class="carte"><p>Utilisation de <strong><?= e(nombre_court(abs((float)$m['quantite']))) ?> <?= e($m['unite_stock']) ?></strong> de <?= e($m['produit_nom']) ?> sur le <a href="<?= e(url('travail', ['id' => $m['travail_id']])) ?>">bon <?= (int)$m['travail_id'] ?></a>, le <?= e(date_fr($m['date'])) ?>.</p>
    <p class="aide">Cette ligne suit le travail : pour la changer, corrigez le travail (ou dévalidez-le).</p></section>
<?php elseif ($m && $m['type'] === 'inventaire'): ?>
  <section class="carte"><p>Correction d'inventaire de <strong><?= e(((float)$m['quantite'] >= 0 ? '+' : '−') . nombre_court(abs((float)$m['quantite']))) ?> <?= e($m['unite_stock']) ?></strong> sur <?= e($m['produit_nom']) ?>, le <?= e(date_fr($m['date'])) ?>.</p>
    <?php if ($m['commentaire']): ?><p class="doux"><?= e($m['commentaire']) ?></p><?php endif; ?></section>
<?php else: ?>
<form id="form-mouvement" method="post" class="travail-blocs" novalidate>
  <?= champ_csrf() ?><input type="hidden" name="version" value="<?= (int)($m['version'] ?? 0) ?>">
  <?php if ($erreurs): ?><p class="flash flash-erreur" role="alert">Corrigez les champs entourés de rouge.</p><?php endif; ?>
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte"><div class="grille-champs">
    <div class="champ<?= isset($erreurs['produit_id']) ? ' champ-erreur' : '' ?>"><label for="produit_id">Produit <span class="requis">*</span></label>
      <select id="produit_id" name="produit_id" required><option value="">Choisir…</option>
        <?php foreach ($groupes as $cat => $ps): ?><optgroup label="<?= e($cat) ?>"><?php foreach ($ps as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$val('produit_id') === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['nom'] . ' (' . $p['unite_stock'] . ')') ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
      </select><?php if (isset($erreurs['produit_id'])): ?><p class="message-erreur"><?= e($erreurs['produit_id']) ?></p><?php endif; ?></div>
    <?= champ('date', 'Date', $v, $erreurs, ['type' => 'date', 'requis' => true]) ?>
    <?= champ('quantite', 'Quantité (en unité de stockage)', $v, $erreurs, ['requis' => true, 'attrs' => 'inputmode="decimal" placeholder="200"']) ?>
    <?php if ($type === 'entree'): ?>
      <?= champ('fournisseur', 'Fournisseur', $v, $erreurs, ['attrs' => 'list="liste-fournisseurs" maxlength="100" autocomplete="off"', 'aide' => 'Tapez un nouveau nom pour l\'ajouter à la liste.']) ?>
      <?= champ('prix_achat', 'Prix d\'achat (€ HT par unité)', $v, $erreurs, ['attrs' => 'inputmode="decimal" placeholder="0,00"']) ?>
    <?php else: ?>
      <?= champ('motif', 'Motif', $v, $erreurs, ['attrs' => 'list="liste-motifs" maxlength="60"']) ?>
      <?= champ('destinataire', 'Destinataire', $v, $erreurs, ['attrs' => 'maxlength="100"']) ?>
    <?php endif; ?>
    <?= champ('lot', 'N° de lot', $v, $erreurs, ['attrs' => 'maxlength="60"', 'aide' => 'Important pour les phytos.']) ?>
  </div>
  <?= champ('commentaire', 'Commentaire', $v, $erreurs, ['type' => 'textarea', 'lignes' => 2]) ?>
  </section>
  </fieldset>
  <datalist id="liste-fournisseurs"><?php foreach ($fournisseurs as $fo): ?><option value="<?= e($fo['nom']) ?>"><?php endforeach; ?></datalist>
  <datalist id="liste-motifs"><?php foreach (MOTIFS_SORTIE as $mo): ?><option value="<?= e($mo) ?>"><?php endforeach; ?></datalist>
</form>
<?php endif; ?>
<?php if ($m): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?><?php endif; ?>
