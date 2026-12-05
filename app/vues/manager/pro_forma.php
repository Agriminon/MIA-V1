<?php
require_once MIA_RACINE . '/app/lib/proforma.php';
$aAfficher = $lignes;
if ($modifiable) for ($i = 0; $i < 2; $i++) $aAfficher[] = ['id' => 0, 'origine' => 'libre', 'travail_id' => null, 'date_travail' => null, 'description' => '', 'quantite' => null, 'unite' => '', 'prix_unitaire' => null, 'remise' => 0, 'tva_code' => $lignes[0]['tva_code'] ?? '21'];
$ver = '<input type="hidden" name="version" value="' . (int)$pf['version'] . '">';
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('pro-formas')) ?>">‹ Pro forma</a></p>
    <h1>Pro forma n° <?= (int)$pf['id'] ?> · <?= e($pf['client_nom']) ?> <?= etiquette_statut_pro_forma($pf) ?></h1>
    <p class="sous-titre">Créée le <?= e(date_fr($pf['cree_le'], true)) ?><?= $pf['statut'] === 'envoyee' && $pf['envoyee_le'] ? ' · envoyée le ' . e(date_fr($pf['envoyee_le'])) : '' ?><?= $pf['archive_le'] ? ' · supprimée : ' . e((string)$pf['motif_archive']) : '' ?></p>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?><button class="bouton" form="form-pf" name="action" value="enregistrer">Enregistrer</button><?php endif; ?>
    <?php if (!$pf['archive_le']): ?>
      <a class="bouton" href="<?= e(url('pro-forma-apercu', ['id' => $pf['id']])) ?>" target="_blank" rel="noopener">Aperçu PDF</a>
      <?php if (peut('proforma', 'modifier')): ?>
        <?php if ($pf['statut'] === 'a_envoyer'): ?><form method="post" data-confirmer="Marquer comme envoyée au client ? Elle ne sera plus modifiable. Pensez à enregistrer vos corrections avant."><?= champ_csrf() ?><button class="bouton bouton-jaune" name="action" value="envoyee">Marquer comme envoyée</button></form>
        <?php else: ?><form method="post"><?= champ_csrf() ?><button class="bouton" name="action" value="a_envoyer">Revenir à « à envoyer »</button></form><?php endif; ?>
      <?php endif; ?>
      <?php if (peut('proforma', 'supprimer')): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <form method="post" class="formulaire" data-confirmer="Supprimer cette pro forma ? Ses travaux reviendront dans « Travaux à facturer »."><?= champ_csrf() ?>
          <label for="motif">Supprimer : motif</label><input id="motif" name="motif" list="motifs-pf" maxlength="200" required placeholder="Erreur, client à regrouper…">
          <datalist id="motifs-pf"><option value="Erreur"><option value="À refaire avec d'autres travaux"><option value="Doublon"></datalist>
          <button class="bouton bouton-danger" name="action" value="supprimer">Supprimer la pro forma</button></form>
      </div></details>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</header>

<form id="form-pf" method="post" class="travail-blocs">
  <?= champ_csrf() ?><?= $ver ?>
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte">
    <div class="grille-champs">
      <div class="champ"><span class="etiquette-champ">Client facturé</span><span><a href="<?= e(url('client', ['id' => $pf['client_id']])) ?>"><?= e($pf['nom_facturation'] ?: $pf['client_nom']) ?></a><br><span class="doux"><?= e(trim($pf['code_postal'] . ' ' . $pf['localite'])) ?><?= $pf['numero_tva'] ? ' · TVA ' . e($pf['numero_tva']) : '' ?></span></span></div>
      <div class="champ"><label for="date">Date</label><input id="date" type="date" name="date" required value="<?= e($pf['date']) ?>"></div>
      <div class="champ"><label for="echeance">Échéance</label><input id="echeance" type="date" name="echeance" value="<?= e((string)$pf['echeance']) ?>"><p class="aide">Par défaut <?= echeance_jours() ?> jours (Paramètres).</p></div>
    </div>
  </section>
  <section class="carte">
    <h2>Lignes</h2>
    <p class="aide">Corriger une ligne ici ne change pas le travail d'origine. Une ligne sans description est ignorée.</p>
    <div class="tableau-boite"><table class="tableau lignes-devis" data-lignes-devis>
      <thead><tr><th>Date</th><th>Description</th><th class="nombre">Quantité</th><th>Unité</th><th class="nombre">Prix HT</th><th class="nombre">Remise %</th><th>TVA</th><th class="nombre">Total HT</th><?= $modifiable ? '<th>Retirer</th>' : '' ?></tr></thead>
      <tbody>
      <?php foreach ($aAfficher as $i => $l): ?>
        <tr>
          <td><input type="hidden" name="l_id[<?= $i ?>]" value="<?= (int)$l['id'] ?>"><input type="date" name="l_date[<?= $i ?>]" aria-label="Date ligne <?= $i + 1 ?>" value="<?= e((string)$l['date_travail']) ?>">
            <?= $l['origine'] === 'travail' ? '<div class="doux"><a href="' . e(url('travail', ['id' => $l['travail_id']])) . '">bon ' . (int)$l['travail_id'] . '</a></div>' : ($l['origine'] === 'supplement' ? '<div class="doux">supplément</div>' : '') ?></td>
          <td><input name="l_description[<?= $i ?>]" maxlength="500" aria-label="Description ligne <?= $i + 1 ?>" value="<?= e($l['description']) ?>" style="min-width:240px"></td>
          <td class="nombre"><input name="l_quantite[<?= $i ?>]" inputmode="decimal" size="6" aria-label="Quantité ligne <?= $i + 1 ?>" value="<?= $l['quantite'] !== null ? e(nombre_fr($l['quantite'], 2)) : '' ?>" data-q></td>
          <td><input name="l_unite[<?= $i ?>]" maxlength="30" size="6" list="unites-pf" aria-label="Unité ligne <?= $i + 1 ?>" value="<?= e((string)$l['unite']) ?>"></td>
          <td class="nombre"><input name="l_prix[<?= $i ?>]" inputmode="decimal" size="8" aria-label="Prix ligne <?= $i + 1 ?>" value="<?= $l['prix_unitaire'] !== null ? e(nombre_fr($l['prix_unitaire'], 2)) : '' ?>" data-pu></td>
          <td class="nombre"><input name="l_remise[<?= $i ?>]" inputmode="decimal" size="4" aria-label="Remise ligne <?= $i + 1 ?>" value="<?= (float)$l['remise'] > 0 ? e(nombre_fr($l['remise'], 2)) : '' ?>" data-remise></td>
          <td><select name="l_tva[<?= $i ?>]" aria-label="TVA ligne <?= $i + 1 ?>"><?php foreach ($tva as $c => $t): ?><option value="<?= e((string)$c) ?>"<?= (string)$c === (string)$l['tva_code'] ? ' selected' : '' ?>><?= e($t['libelle']) ?></option><?php endforeach; ?></select></td>
          <td class="nombre" data-total><?= isset($l['total_ht']) ? e(montant((float)$l['total_ht'])) . ' €' : '' ?></td>
          <?php if ($modifiable): ?><td><?php if ($l['id']): ?><input type="checkbox" name="l_supprimer[<?= $i ?>]" value="1" aria-label="Retirer la ligne <?= $i + 1 ?>"><?php endif; ?></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="7" class="nombre">Total HT</td><td class="nombre"><strong><?= e(montant($totaux['ht'])) ?> €</strong></td><?= $modifiable ? '<td></td>' : '' ?></tr>
        <?php foreach ($totaux['par_taux'] as $p): ?><tr><td colspan="7" class="nombre doux">TVA <?= e($p['libelle']) ?> sur <?= e(montant($p['base'])) ?> €</td><td class="nombre"><?= e(montant($p['tva'])) ?> €</td><?= $modifiable ? '<td></td>' : '' ?></tr><?php endforeach; ?>
        <tr><td colspan="7" class="nombre">Total TVAC</td><td class="nombre"><strong><?= e(montant($totaux['tvac'])) ?> €</strong></td><?= $modifiable ? '<td></td>' : '' ?></tr>
      </tfoot>
    </table></div>
    <datalist id="unites-pf"><option value="ha"><option value="h"><option value="forfait"><option value="balle"><option value="t"><option value="km"><option value="L"></datalist>
    <div class="champ"><label for="remarque">Remarque (imprimée)</label><textarea id="remarque" name="remarque" rows="2"><?= e((string)$pf['remarque']) ?></textarea></div>
    <div class="champ"><label for="note_interne">Note interne (jamais imprimée)</label><textarea id="note_interne" name="note_interne" rows="2"><?= e((string)$pf['note_interne']) ?></textarea><p class="aide">Mia l'a préparée : hectares, heures et minutes par hectare.</p></div>
  </section>
  </fieldset>
</form>

<?php if ($modifiable): ?>
<section class="carte">
  <h2>Ajouter un supplément</h2>
  <p class="aide">Par exemple un supplément mazout. Quantité = hectares des travaux de cette pro forma, que vous pouvez corriger ensuite. Enregistrez d'abord vos corrections.</p>
  <form method="post" class="boutons" style="align-items:flex-end;flex-wrap:wrap"><?= champ_csrf() ?><?= $ver ?>
    <div class="champ"><label for="sup_nom">Nom (imprimé)</label><input id="sup_nom" name="sup_nom" maxlength="100" required placeholder="Supplément mazout"></div>
    <div class="champ"><label for="sup_prix">Prix HT par ha</label><input id="sup_prix" name="sup_prix" inputmode="decimal" size="8" required placeholder="2,50"></div>
    <button class="bouton" name="action" value="supplement">+ Ajouter</button>
  </form>
</section>
<?php endif; ?>

<section class="carte">
  <h2>Travaux sur cette pro forma</h2>
  <?php if (!$travaux): ?><p class="vide">Aucun travail.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Bon</th><th>Date</th><th>Travail</th><th>Chez</th><?= $modifiable ? '<th></th>' : '' ?></tr></thead>
    <tbody>
    <?php foreach ($travaux as $t): ?>
      <tr><td><a href="<?= e(url('travail', ['id' => $t['id']])) ?>"><?= (int)$t['id'] ?></a></td><td><?= e(date_fr($t['date_debut'])) ?></td><td><?= e((string)$t['outil_nom']) ?></td><td><?= e((string)$t['client_nom']) ?></td>
        <?php if ($modifiable): ?><td><form method="post" data-confirmer="Retirer ce travail ? Ses lignes partent de la pro forma et il revient dans « Travaux à facturer »."><?= champ_csrf() ?><?= $ver ?><input type="hidden" name="travail_id" value="<?= (int)$t['id'] ?>"><button class="bouton bouton-petit" name="action" value="retirer_travail">Retirer</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="carte"><h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <ul class="liste-historique"><?php foreach ($historique as $hh): ?><li><?= e(str_replace('le travail', 'la pro forma', phrase_historique($hh))) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
