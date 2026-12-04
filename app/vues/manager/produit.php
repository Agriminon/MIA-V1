<?php
require_once MIA_RACINE . '/app/lib/produits.php';
$id = (int)$p['id'];
$info = fn($v) => $v !== null && $v !== '' ? e($v) : '<span class="doux">—</span>';
$peutModifier = !$p['archive_le'] && peut('produits', 'modifier');
$peutPrix = !$p['archive_le'] && (peut('prix', 'modifier') || peut('produits', 'modifier'));
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('stocks')) ?>">‹ Produits</a></p>
    <h1><?= e($p['nom']) ?> <?= $p['archive_le'] ? etiquette('archivé', 'archive') : '' ?> <?= !$p['visible_mobile'] ? etiquette('bureau seulement', 'archive') : '' ?></h1>
    <p class="sous-titre"><?= pastille_categorie($p['categorie_nom'], $p['categorie_couleur']) ?> · <?= e($p['unite_dosage']) ?><?= $p['facture'] ? '' : ' · non facturé' ?></p>
  </div>
  <div class="boutons">
    <?php if ($peutModifier): ?><a class="bouton" href="<?= e(url('produit-modifier', ['id' => $id])) ?>">Modifier</a><?php endif; ?>
    <?php if (peut('produits', 'supprimer')): ?>
      <form method="post"<?= $p['archive_le'] ? '' : ' data-confirmer="Archiver ' . e($p['nom']) . ' ? Il ne sortira plus sur le mobile. Les travaux le gardent."' ?>><?= champ_csrf() ?><input type="hidden" name="action" value="<?= $p['archive_le'] ? 'desarchiver' : 'archiver' ?>"><button class="bouton<?= $p['archive_le'] ? '' : ' bouton-danger' ?>"><?= $p['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form>
    <?php endif; ?>
  </div>
</header>

<nav class="onglets" aria-label="Onglets de la fiche">
  <?php foreach ($onglets as $cle => $l): ?><a class="onglet<?= $onglet === $cle ? ' actif' : '' ?>" href="<?= e(url('produit', ['id' => $id, 'onglet' => $cle])) ?>"><?= e($l) ?></a><?php endforeach; ?>
</nav>

<?php if ($erreurs): ?><div class="flash flash-erreur" role="alert"><?php foreach ($erreurs as $m): ?><p style="margin:0"><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>

<?php if ($onglet === 'infos'): ?>
  <section class="carte infos"><dl>
    <dt>Catégorie</dt><dd><?= pastille_categorie($p['categorie_nom'], $p['categorie_couleur']) ?></dd>
    <dt>Nom</dt><dd><?= e($p['nom']) ?></dd>
    <dt>Code</dt><dd><?= $info($p['code']) ?></dd>
    <dt>Unité de dosage</dt><dd><?= e($p['unite_dosage']) ?></dd>
    <dt>Unité de stockage</dt><dd><?= e($p['unite_stock']) ?></dd>
    <dt>Conversion</dt><dd><?= $p['conversion'] !== null ? '1 ' . e($p['unite_stock']) . ' = ' . e(nombre_fr((float)$p['conversion'], 2)) . ' ' . e(preg_replace('#/ha$#', '', $p['unite_dosage'])) : $info(null) ?></dd>
    <dt>Visible sur le mobile</dt><dd><?= $p['visible_mobile'] ? 'oui' : 'non (seul le bureau l\'ajoute)' ?></dd>
    <dt>Surnoms</dt><dd><?= $p['surnoms'] ? nl2br(e($p['surnoms'])) : $info(null) ?></dd>
    <dt>Commentaire</dt><dd><?= $p['commentaire'] ? nl2br(e($p['commentaire'])) : $info(null) ?></dd>
  </dl></section>

<?php elseif ($onglet === 'composition'): ?>
  <form method="post" class="carte formulaire">
    <?= champ_csrf() ?><input type="hidden" name="action" value="composition">
    <h2>Substances actives <span class="doux">(phytos)</span></h2>
    <div class="tableau-boite"><table class="tableau tableau-formulaire">
      <thead><tr><th>Substance</th><th>Dose</th><th>Unité</th></tr></thead><tbody>
      <?php $lignesS = $substances; for ($i = count($lignesS); $i < count($substances) + 3; $i++) $lignesS[] = []; ?>
      <?php foreach ($lignesS as $i => $s): ?>
        <tr>
          <td><input name="substances[<?= $i ?>][nom]" value="<?= e($s['nom'] ?? '') ?>" maxlength="100" aria-label="Substance <?= $i + 1 ?>" placeholder="ex. Glyphosate"<?= $peutModifier ? '' : ' disabled' ?>></td>
          <td><input name="substances[<?= $i ?>][dose]" value="<?= isset($s['dose']) && $s['dose'] !== '' && $s['dose'] !== null ? e(is_numeric($s['dose']) ? nombre_fr((float)$s['dose'], 2) : $s['dose']) : '' ?>" inputmode="decimal" aria-label="Dose" style="max-width:120px"<?= $peutModifier ? '' : ' disabled' ?>></td>
          <td><input name="substances[<?= $i ?>][unite]" value="<?= e($s['unite'] ?? '') ?>" maxlength="20" aria-label="Unité" placeholder="g/L" style="max-width:120px"<?= $peutModifier ? '' : ' disabled' ?>></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="aide">Vider le nom retire la ligne.</p>
    <h2>Éléments <span class="doux">(engrais, en %)</span></h2>
    <div class="grille-npk">
      <?php foreach (ELEMENTS_ENGRAIS as $k => $l): ?>
        <div class="champ<?= isset($erreurs["npk_$k"]) ? ' champ-erreur' : '' ?>"><label for="npk_<?= $k ?>"><?= e($l) ?></label><input id="npk_<?= $k ?>" name="npk[<?= $k ?>]" value="<?= e($npk[$k] ?? '') ?>" inputmode="decimal" placeholder="%"<?= $peutModifier ? '' : ' disabled' ?>></div>
      <?php endforeach; ?>
    </div>
    <p class="aide">Ces valeurs serviront plus tard sur la fiche parcelle (apports par hectare).</p>
    <?php if ($peutModifier): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer la composition</button></div><?php endif; ?>
  </form>

<?php elseif ($onglet === 'facturation'): ?>
  <div class="infos">
  <section class="carte infos"><dl>
    <dt>Facturé</dt><dd><?= $p['facture'] ? 'oui' : 'non : fourni par l\'agriculteur, noté pour la traçabilité' ?></dd>
    <?php if ($p['facture']): ?>
    <dt>Prix de vente</dt><dd><?= $p['prix_vente'] !== null ? e(nombre_fr((float)$p['prix_vente'])) . ' € HT/' . e($p['unite_stock']) : $info(null) ?></dd>
    <dt>TVA</dt><dd><?= $p['tva'] !== null ? e(nombre_fr((float)$p['tva'], 0)) . ' %' : $info(null) ?></dd>
    <?php endif; ?>
    <dt>Compte comptable</dt><dd><?= $info($p['compte_compta']) ?></dd>
  </dl></section>
  <section class="carte">
    <h2>Prix par client</h2>
    <p class="aide">Remplace le prix de vente pour ce client.</p>
    <?php if (!$prixClients): ?><p class="vide">Aucun prix client.</p><?php else: ?>
    <table class="tableau"><thead><tr><th>Client</th><th class="nombre">Prix</th><th></th></tr></thead><tbody>
      <?php foreach ($prixClients as $pc): ?><tr><td><a href="<?= e(url('client', ['id' => $pc['client_id']])) ?>"><?= e($pc['client_nom']) ?></a></td><td class="nombre"><?= e(nombre_fr((float)$pc['prix'])) ?> €/<?= e($p['unite_stock']) ?></td>
        <td><?php if ($peutPrix): ?><form method="post" data-confirmer="Retirer ce prix client ?"><?= champ_csrf() ?><input type="hidden" name="action" value="retirer_prix_client"><input type="hidden" name="prix_id" value="<?= (int)$pc['id'] ?>"><button class="bouton bouton-petit">Retirer</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <?php if ($peutPrix && $p['facture']): ?>
    <form method="post" class="formulaire" style="margin-top:12px">
      <?= champ_csrf() ?><input type="hidden" name="action" value="prix_client">
      <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client', 'id_valeur' => null, 'texte_valeur' => '']) ?>
      <?= champ('prix', 'Prix (€ HT par ' . $p['unite_stock'] . ')', [], [], ['attrs' => 'inputmode="decimal" placeholder="0,00"']) ?>
      <div><button class="bouton bouton-jaune">Ajouter</button></div>
    </form>
    <?php endif; ?>
  </section>
  </div>

<?php elseif ($onglet === 'stock'): ?>
  <?php if (!table_existe('stock_mouvements')): ?><section class="carte"><p class="vide">Le stock arrive avec la fiche 16.</p></section>
  <?php elseif (!$p['suivre_stock']): ?><section class="carte"><p class="vide">Le stock de ce produit n'est pas suivi (réglage dans Modifier).</p></section>
  <?php else: require_once MIA_RACINE . '/app/lib/stocks.php'; $et = etat_stock($p); ?>
  <section class="carte">
    <div class="entete">
      <div><p class="doux" style="margin:0">Stock actuel</p><p class="stock-grand stock-<?= $et ?>"><span class="pastille pastille-<?= $et ?>"></span> <?= e(stock_fr($p)) ?></p>
        <p class="doux" style="margin:0">Avertissement : <?= $p['seuil_avertissement'] !== null ? e(nombre_court((float)$p['seuil_avertissement'], 2)) : '—' ?> · Réappro : <?= $p['seuil_reappro'] !== null ? e(nombre_court((float)$p['seuil_reappro'], 2)) : '—' ?><?= $p['emplacement'] ? ' · ' . e($p['emplacement']) : '' ?></p></div>
      <?php if (peut('produits', 'ajouter')): ?><div class="boutons">
        <a class="bouton" href="<?= e(url('stock-mouvement', ['type' => 'entree', 'produit' => $id])) ?>">Nouvelle entrée</a>
        <a class="bouton" href="<?= e(url('stock-mouvement', ['type' => 'sortie', 'produit' => $id])) ?>">Nouvelle sortie</a></div><?php endif; ?>
    </div>
  </section>
  <section class="carte"><h2>Mouvements</h2>
    <?php if (!$mouvements): ?><p class="vide">Aucun mouvement. Encodez une entrée pour démarrer le stock.</p><?php else: ?>
    <div class="tableau-boite"><table class="tableau">
      <thead><tr><th>Date</th><th>Type</th><th>Détail</th><th class="nombre">Quantité</th><th class="nombre">Stock après</th></tr></thead>
      <tbody>
      <?php foreach ($mouvements as $m): $q = (float)$m['quantite']; ?>
        <tr class="cliquable" data-lien="<?= e($m['type'] === 'travail' ? url('travail', ['id' => $m['travail_id']]) : url('stock-mouvement', ['id' => $m['id']])) ?>">
          <td><?= e(date_fr($m['date'])) ?></td>
          <td><?= e(TYPES_MOUVEMENT[$m['type']]) ?></td>
          <td class="doux"><?= e(match ($m['type']) {
              'travail' => 'Bon ' . $m['travail_id'] . ($m['client_nom'] ? ' · ' . $m['client_nom'] : ''),
              'entree' => trim(($m['fournisseur_nom'] ?? '') . ($m['lot'] ? ' · lot ' . $m['lot'] : ''), ' ·'),
              'sortie' => trim(($m['motif'] ?? '') . ($m['destinataire'] ? ' · ' . $m['destinataire'] : '') . ($m['lot'] ? ' · lot ' . $m['lot'] : ''), ' ·'),
              default => (string)$m['commentaire'] }) ?></td>
          <td class="nombre <?= $q < 0 ? 'quantite-moins' : 'quantite-plus' ?>"><?= ($q > 0 ? '+' : '−') . e(nombre_court(abs($q))) ?></td>
          <td class="nombre<?= $m['apres'] < 0 ? ' texte-rouge' : '' ?>"><?= e(nombre_court($m['apres'], 2)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div><?php endif; ?>
  </section>
  <?php endif; ?>
<?php elseif ($onglet === 'travaux'): ?><?= rendre('partiels/travaux_fiche', ['travaux' => $travaux]) ?>
<?php elseif ($onglet === 'notes'): ?><?= rendre('partiels/notes', ['notes' => $notes, 'module' => 'produits']) ?>
<?php elseif ($onglet === 'fichiers'): ?><?= rendre('partiels/fichiers', ['fichiers' => $fichiers, 'module' => 'produits']) ?>
<?php elseif ($onglet === 'historique'): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?>
<?php endif; ?>
