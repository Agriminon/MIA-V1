<?php $peutModif = client_peut('parcelles_modifier'); ?>
<?php if ($onglet === ''): ?>
<section class="carte"><p class="vide">Votre espace n'a encore aucune partie ouverte. Appelez le bureau.</p></section>

<?php elseif ($onglet === 'travaux'): ?>
<h1>Mes travaux</h1>
<?php if ($annees): ?><nav class="filtres" aria-label="Année"><?php foreach ($annees as $a): ?><a class="filtre<?= $a === $annee ? ' actif' : '' ?>" href="<?= e(url('espace', ['onglet' => 'travaux', 'annee' => $a])) ?>"><?= $a ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if ($stats): ?>
<section class="carte"><h2>En <?= $annee ?></h2><div class="ec-stats">
  <?php foreach ($stats as $s): ?><div><span class="doux"><?= e($s['type_travail'] ?: 'Autre') ?></span><strong><?= (int)$s['nb'] ?> travail<?= $s['nb'] > 1 ? 'x' : '' ?></strong><?= $s['ha'] > 0 ? e(nombre_fr($s['ha'])) . ' ha' : '' ?></div><?php endforeach; ?>
</div></section>
<?php endif; ?>
<?php if ($chantiers): ?>
<section class="carte"><h2>Prévu chez vous</h2>
  <?php foreach ($chantiers as $c): ?><div class="ec-travail"><h3><?= e(jour_fr(strtotime($c['date']))) ?><?= $c['debut_prevu'] ? ' vers ' . e(substr($c['debut_prevu'], 0, 5)) : '' ?></h3><?= e((string)$c['outil_nom']) ?></div><?php endforeach; ?>
</section>
<?php endif; ?>
<section class="carte">
  <?php if (!$travaux): ?><p class="vide">Aucun travail en <?= $annee ?>.</p><?php endif; ?>
  <?php foreach ($travaux as $t): ?>
    <div class="ec-travail">
      <h3><?= e(date_fr($t['date_debut'])) ?> · <?= e((string)($t['outil_nom'] ?? $t['type_travail'])) ?> <?= $t['statut'] !== 'valide' ? etiquette('en cours de vérification', 'archive') : '' ?></h3>
      <?php if ($t['parcelles']): ?><div><?= e(implode(', ', array_map(fn($p) => $p['nom'] . ' (' . nombre_fr($p['surface_ha']) . ' ha)', $t['parcelles']))) ?></div><?php endif; ?>
      <?php if ($t['quantites']): ?><div class="doux"><?= e(implode(' · ', array_map(fn($q) => nombre_fr($q['valeur']) . ' ' . $q['unite'], $t['quantites']))) ?></div><?php endif; ?>
      <?php if ($t['produits'] && client_peut('produits')): ?><div class="doux">Produits : <?= e(implode(', ', array_map(fn($p) => $p['nom'] . ($p['dose'] !== null ? ' ' . nombre_fr($p['dose']) . ' ' . $p['unite_dosage'] : '') . ($p['total'] !== null ? ' (total ' . nombre_fr($p['total']) . ' ' . $p['unite_stock'] . ')' : ''), $t['produits']))) ?></div><?php endif; ?>
      <div class="doux">Bon <?= (int)$t['id'] ?><?= $t['ouvrier'] ? ' · chauffeur ' . e($t['ouvrier']) : '' ?></div>
    </div>
  <?php endforeach; ?>
</section>

<?php elseif ($onglet === 'factures'): ?>
<h1>Mes factures</h1>
<?php if ($factures !== null): ?>
<section class="carte">
  <?php if (!$factures): ?><p class="vide">Aucune facture pour l'instant.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Document</th><th>Date</th><th class="nombre">Total TVAC</th><th>Échéance</th><th></th></tr></thead>
    <tbody><?php foreach ($factures as $f): ?>
      <tr><td><?= e($f['type'] === 'pro_forma' ? 'Pro forma n° ' . $f['id'] : 'Facture ' . $f['numero']) ?></td><td><?= e(date_fr($f['date'])) ?></td>
        <td class="nombre"><?= e(nombre_fr($f['total_ttc'])) ?> €</td><td><?= e(date_fr($f['echeance'])) ?></td>
        <td><a class="bouton bouton-petit" href="<?= e(url('espace-document', ['facture' => $f['id']])) ?>" target="_blank" rel="noopener">Voir / PDF</a></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($fichiers !== null): ?>
<section class="carte"><h2>Mes fichiers</h2>
  <?php if (!$fichiers): ?><p class="vide">Aucun fichier.</p><?php else: ?><ul>
  <?php foreach ($fichiers as $f): ?><li><a href="<?= e(url('fichier', ['id' => $f['id']])) ?>"><?= e($f['nom_origine']) ?></a> <span class="doux"><?= $f['parcelle_nom'] ? 'parcelle ' . e($f['parcelle_nom']) . ' · ' : '' ?><?= e(date_fr($f['cree_le'])) ?></span></li><?php endforeach; ?>
  </ul><?php endif; ?>
</section>
<?php endif; ?>

<?php elseif ($onglet === 'parcelles'): ?>
<h1>Mes parcelles</h1>
<?php if ($peutModif): ?><p class="boutons"><a class="bouton bouton-jaune" href="<?= e(url('espace-parcelle')) ?>">Ajouter une parcelle</a> <a class="bouton" href="<?= e(url('espace-assolement')) ?>">Ajouter un assolement</a></p><?php endif; ?>
<section class="carte">
  <?php if (!$parcelles): ?><p class="vide">Aucune parcelle.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Parcelle</th><th class="nombre">Surface</th><th>Culture actuelle</th><?= $peutModif ? '<th></th>' : '' ?></tr></thead>
    <tbody><?php foreach ($parcelles as $p): ?>
      <tr><td><strong><?= e($p['nom']) ?></strong><?= $p['numero'] ? ' <span class="doux">' . e($p['numero']) . '</span>' : '' ?></td><td class="nombre"><?= e(nombre_fr($p['surface_ha'])) ?> ha</td>
        <td><?= $p['culture_nom'] ? pastille_culture($p['culture_nom'], $p['culture_couleur']) : '<span class="doux">—</span>' ?></td>
        <?php if ($peutModif): ?><td class="boutons"><a class="bouton bouton-petit" href="<?= e(url('espace-parcelle', ['id' => $p['id']])) ?>">Modifier</a>
          <form method="post" data-confirmer="Archiver la parcelle « <?= e($p['nom']) ?> » ? Le bureau en sera prévenu."><?= champ_csrf() ?><input type="hidden" name="action" value="archiver_parcelle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="bouton bouton-petit">Archiver</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?></tbody>
    <tfoot><tr><td>Total</td><td class="nombre"><strong><?= e(nombre_fr(array_sum(array_column($parcelles, 'surface_ha')))) ?> ha</strong></td><td colspan="<?= $peutModif ? 2 : 1 ?>"></td></tr></tfoot>
  </table></div>
  <?php endif; ?>
</section>
<section class="carte"><h2>Assolements</h2>
  <?php if (!$assolements): ?><p class="vide">Aucun assolement.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Culture</th><th>Du</th><th>Au</th><th>Parcelles</th><?= $peutModif ? '<th></th>' : '' ?></tr></thead>
    <tbody><?php foreach ($assolements as $a): ?>
      <tr><td><?= pastille_culture($a['culture_nom'], $a['culture_couleur']) ?></td><td><?= e(date_fr($a['debut'])) ?></td><td><?= e(date_fr($a['fin'])) ?></td><td><?= e((string)$a['parcelles']) ?></td>
        <?php if ($peutModif): ?><td><a class="bouton bouton-petit" href="<?= e(url('espace-assolement', ['id' => $a['id']])) ?>">Modifier</a></td><?php endif; ?></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php elseif ($onglet === 'commander'): ?>
<h1>Commander un travail</h1>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?><input type="hidden" name="action" value="commander">
  <div class="champ"><label for="outil">Travail souhaité *</label>
    <select id="outil" name="outil" required><option value="">Choisir…</option>
      <?php $groupe = null; foreach ($outils as $o): if ($o['type_travail'] !== $groupe): if ($groupe !== null) echo '</optgroup>'; $groupe = $o['type_travail']; echo '<optgroup label="' . e($groupe) . '">'; endif; ?>
        <option value="<?= (int)$o['id'] ?>"<?= ($v['outil'] ?? '') === (string)$o['id'] ? ' selected' : '' ?>><?= e($o['nom']) ?></option>
      <?php endforeach; if ($groupe !== null) echo '</optgroup>'; ?>
      <option value="autre"<?= ($v['outil'] ?? '') === 'autre' ? ' selected' : '' ?>>Autre (décrire)</option>
    </select></div>
  <div class="champ"><label for="texte">Si « Autre » : quel travail ?</label><input id="texte" name="texte" maxlength="500" value="<?= e($v['texte'] ?? '') ?>"></div>
  <?php if ($parcelles): ?>
  <fieldset class="champ" style="border:0;padding:0" data-commande-parcelles><legend>Parcelles <span class="doux" data-total-ha></span></legend>
    <div class="grille-champs"><?php foreach ($parcelles as $p): ?>
      <label class="case-parcelle"><input type="checkbox" name="parcelles[]" value="<?= (int)$p['id'] ?>" data-ha="<?= e((string)$p['surface_ha']) ?>"<?= in_array((string)$p['id'], (array)($v['parcelles'] ?? []), true) ? ' checked' : '' ?>> <span><?= e($p['nom']) ?><br><span class="doux"><?= e(nombre_fr($p['surface_ha'])) ?> ha</span></span></label>
    <?php endforeach; ?></div></fieldset>
  <?php endif; ?>
  <div class="grille-champs">
    <div class="champ"><label for="du">Du *</label><input id="du" type="date" name="du" required min="<?= date('Y-m-d') ?>" value="<?= e($v['du'] ?? '') ?>"></div>
    <div class="champ"><label for="au">Au *</label><input id="au" type="date" name="au" required min="<?= date('Y-m-d') ?>" value="<?= e($v['au'] ?? '') ?>"></div>
  </div>
  <div class="champ"><label for="remarque">Remarque</label><textarea id="remarque" name="remarque" rows="2"><?= e($v['remarque'] ?? '') ?></textarea></div>
  <div><button class="bouton bouton-jaune">Envoyer la commande</button></div>
</form>
<?php if ($commandes): ?>
<section class="carte"><h2>Mes commandes</h2>
  <?php foreach ($commandes as $c): ?>
    <div class="ec-travail"><h3><?= e($c['outil_nom'] ?? $c['texte']) ?> <?= $c['statut'] === 'planifiee' ? etiquette('planifiée', 'ok') : ($c['statut'] === 'refusee' ? etiquette('refusée', 'alerte') : etiquette('envoyée', 'nouveau')) ?></h3>
      <div class="doux">Entre le <?= e(date_fr($c['periode_du'])) ?> et le <?= e(date_fr($c['periode_au'])) ?> · envoyée le <?= e(date_fr($c['cree_le'])) ?></div>
      <?php if ($c['statut'] === 'planifiee' && $c['date_prevue']): ?><div>Prévu le <?= e(jour_fr(strtotime($c['date_prevue']))) ?></div><?php endif; ?>
      <?php if ($c['statut'] === 'refusee'): ?><div>Message du bureau : <?= e((string)$c['message_refus']) ?></div><?php endif; ?></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php elseif ($onglet === 'infos'): $c = $client; ?>
<h1>Mes infos</h1>
<section class="carte"><dl class="infos-dl">
  <dt>Nom</dt><dd><?= e($c['nom']) ?></dd>
  <dt>Facturé à</dt><dd><?= e($c['nom_facturation']) ?></dd>
  <dt>Adresse</dt><dd><?= e(trim($c['rue'] . ', ' . $c['code_postal'] . ' ' . $c['localite'], ', ')) ?></dd>
  <dt>E-mail</dt><dd><?= e((string)$c['email']) ?></dd>
  <dt>N° TVA</dt><dd><?= e((string)$c['numero_tva']) ?></dd>
</dl><p class="aide">Une erreur ? Appelez le bureau, il la corrigera.</p></section>
<?php endif; ?>
