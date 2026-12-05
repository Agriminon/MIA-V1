<?php
require_once MIA_RACINE . '/app/lib/travaux_bureau.php';
require_once MIA_RACINE . '/app/lib/facturation.php';
$id = $t ? (int)$t['id'] : 0;
$val = fn($k) => $t[$k] ?? null;
$dt = fn($k) => $t && $t[$k] ? date('Y-m-d\TH:i', strtotime($t[$k])) : '';
$aValider = !$t || ($t['statut'] === 'a_valider' && !$t['archive_le']);
$titre = $t ? ($t['outil_nom'] ?: 'Travail') . ($t['date_debut'] ? ' · ' . date_fr($t['date_debut']) : '') : 'Nouveau travail';
$peutSupprimer = $t && peut($module, 'supprimer');
$peutAjouter = $t && peut('travaux_a_valider', 'ajouter');
$retour = $t && $t['statut'] === 'valide' ? 'realises' : 'a_valider';
$haCoches = array_sum(array_map(fn($p) => (float)$p['surface_ha'], $parcellesCochees));
?>
<header class="fiche-entete travail-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('travaux', ['onglet' => $t && $t['archive_le'] ? 'archives' : $retour])) ?>">‹ Travaux</a></p>
    <h1><?= e($titre) ?>
      <?php if ($t): ?>
        <?= $t['archive_le'] ? etiquette('archivé', 'archive') : ($t['statut'] === 'valide' ? etiquette('validé', 'ok') : etiquette('à valider')) ?>
      <?php endif; ?></h1>
    <?php if ($t): ?><p class="sous-titre">
      <?= $t['source'] === 'bureau' ? 'Encodé au bureau' : 'Envoyé du téléphone' . ($t['envoye_le'] ? ' le ' . e(date_fr($t['envoye_le'], true)) : '') ?>
      <?= $t['valide_le'] ? ' · validé le ' . e(date_fr($t['valide_le'], true)) : '' ?>
      <?= $t['archive_le'] ? ' · archivé : ' . e($t['motif_archive']) : '' ?></p><?php endif; ?>
  </div>
  <div class="boutons travail-actions">
    <?php if ($prec || $suiv): ?>
      <a class="bouton<?= $prec ? '' : ' bouton-off' ?>" <?= $prec ? 'href="' . e(url('travail', ['id' => $prec])) . '"' : 'aria-disabled="true"' ?> title="Travail à valider précédent">‹ Précédent</a>
      <a class="bouton<?= $suiv ? '' : ' bouton-off' ?>" <?= $suiv ? 'href="' . e(url('travail', ['id' => $suiv])) . '"' : 'aria-disabled="true"' ?> title="Travail à valider suivant">Suivant ›</a>
    <?php endif; ?>
    <?php if ($modifiable): ?>
      <button class="bouton" form="form-travail" name="action" value="enregistrer"><?= $t ? 'Enregistrer' : 'Créer' ?></button>
      <?php if ($aValider): ?>
        <button class="bouton bouton-jaune<?= $manques ? ' bouton-grise' : '' ?>" form="form-travail" name="action" value="valider"
          <?= $manques ? 'title="Il manque des informations : complétez puis cliquez à nouveau"' : '' ?>>Valider</button>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($t && $t['statut'] === 'valide' && !$t['archive_le'] && !in_array($t['statut_facturation'], ['facture', 'sur_pro_forma'], true) && peut('travaux_realises', 'modifier')): ?>
      <form method="post" data-confirmer="Renvoyer ce travail dans « À valider » ?"><?= champ_csrf() ?><button class="bouton" name="action" value="devalider">Dévalider</button></form>
    <?php endif; ?>
    <?php if ($peutAjouter || $peutSupprimer): ?>
      <details class="menu-plus">
        <summary class="bouton">Plus</summary>
        <div class="menu-plus-contenu">
          <?php if ($peutAjouter && !$t['archive_le']): ?>
            <form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="dupliquer">Dupliquer</button></form>
          <?php endif; ?>
          <?php if ($peutSupprimer && !$t['archive_le'] && !in_array($t['statut_facturation'], ['facture', 'sur_pro_forma'], true)): ?>
            <form method="post" class="formulaire" data-confirmer="Archiver ce travail ? Il sortira des listes mais restera consultable.">
              <?= champ_csrf() ?>
              <label for="motif">Archiver : motif</label>
              <input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Doublon, travail annulé…">
              <datalist id="motifs"><option value="Doublon"><option value="Travail annulé"><option value="Erreur d'encodage"></datalist>
              <button class="bouton bouton-danger" name="action" value="archiver">Archiver</button>
            </form>
          <?php elseif ($peutSupprimer && $t['archive_le']): ?>
            <form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="desarchiver">Désarchiver</button></form>
          <?php endif; ?>
        </div>
      </details>
    <?php endif; ?>
  </div>
</header>

<?php if ($deja): ?><p class="avertissement" role="status">Déjà ouvert par <strong><?= e($deja) ?></strong>. Si vous enregistrez et que <?= e($deja) ?> a changé quelque chose entre-temps, MIA refusera et rechargera la page.</p><?php endif; ?>
<?php if ($manques): ?><p class="avertissement manques" role="status"><strong>Pour valider, il manque :</strong> <?= e(implode(', ', $manques)) ?>.</p><?php endif; ?>
<?php if ($t && $t['statut_facturation'] === 'facture'): ?><p class="avertissement">Ce travail est sur une facture définitive : il ne peut plus être modifié.</p><?php endif; ?>
<?php if ($t && $t['statut_facturation'] === 'sur_pro_forma' && table_existe('factures')): $pfId = valeur('SELECT ft.facture_id FROM factures_travaux ft JOIN factures f ON f.id = ft.facture_id WHERE ft.travail_id = ? AND f.archive_le IS NULL ORDER BY ft.facture_id DESC LIMIT 1', [$t['id']]); ?><p class="avertissement">Ce travail est sur une pro forma<?= $pfId ? ' (<a href="' . e(url('pro-forma', ['id' => $pfId])) . '">n° ' . (int)$pfId . '</a>)' : '' ?> : il ne peut plus être modifié. Retirez-le de la pro forma pour le corriger.</p><?php endif; ?>

<form id="form-travail" method="post" class="travail-blocs" data-travail data-client-depart="<?= (int)$val('client_id') ?>" data-outil-depart="<?= (int)$val('outil_id') ?>">
  <?= champ_csrf() ?>
  <input type="hidden" name="version" value="<?= (int)$val('version') ?>">
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>

  <section class="carte">
    <h2>Général</h2>
    <div class="grille-champs">
      <div class="champ<?= $t && !$t['ouvrier_id'] ? ' champ-manque' : '' ?>"><label for="ouvrier_id">Ouvrier <span class="requis">*</span></label>
        <select id="ouvrier_id" name="ouvrier_id"><option value="">Choisir…</option>
          <?php foreach ($ouvriers as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$val('ouvrier_id') === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?><?= $o['initiales'] ? ' (' . e($o['initiales']) . ')' : '' ?></option><?php endforeach; ?>
        </select></div>
      <div>
        <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client *', 'id_valeur' => $val('client_id'), 'texte_valeur' => $val('client_nom'), 'erreur' => null]) ?>
        <?php if ($t && $t['client_id']): ?><p class="aide">
          <?= $t['client_nouveau'] ? etiquette('nouveau') . ' <a href="' . e(url('client', ['id' => $t['client_id']])) . '" target="_blank" rel="noopener">Vérifier ce client</a> (s\'ouvre à côté) · ' : '' ?>
          À facturer à : <strong><?= e($t['client_facture_nom'] ?: $t['client_nom']) ?></strong>
        </p><?php endif; ?>
      </div>
      <div class="champ"><label for="tracteur_id">Tracteur</label>
        <select id="tracteur_id" name="tracteur_id"><option value="">Aucun</option>
          <?php foreach ($tracteurs as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$val('tracteur_id') === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['nom']) ?><?= $o['etat'] === 'atelier' ? ' (atelier)' : '' ?></option><?php endforeach; ?>
        </select></div>
      <div class="champ<?= $t && !$t['outil_id'] ? ' champ-manque' : '' ?>"><label for="outil_id">Outil <span class="requis">*</span></label>
        <select id="outil_id" name="outil_id" data-change-outil><option value="">Choisir…</option>
          <?php foreach ($outils as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$val('outil_id') === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['nom']) ?></option><?php endforeach; ?>
        </select></div>
    </div>

    <?php if ($outil && ($outil['quantites'] || $outil['listes'])): ?>
    <div class="grille-champs">
      <?php foreach ($outil['quantites'] as $q): $v = $quantites[$q['id']]['valeur'] ?? null; $manque = $q['obligatoire'] && ($v === null || (float)$v <= 0); ?>
        <div class="champ<?= $manque ? ' champ-manque' : '' ?>"><label for="q<?= $q['id'] ?>">Quantité (<?= e($quantites[$q['id']]['unite'] ?? $q['unite']) ?>)<?= $q['obligatoire'] ? ' <span class="requis">*</span>' : '' ?></label>
          <input id="q<?= $q['id'] ?>" name="quantites[<?= $q['id'] ?>]" inputmode="decimal" value="<?= $v !== null ? e(nombre_fr($v)) : '' ?>"<?= $q['type'] === 'ha' ? ' data-quantite-ha' : '' ?>>
          <?php if ($q['type'] === 'ha' && $haCoches): ?><p class="aide">Parcelles cochées : <?= e(nombre_fr($haCoches)) ?> ha</p><?php endif; ?></div>
      <?php endforeach; ?>
      <?php foreach ($outil['listes'] as $l): $choisi = $options[$l['id']]['valeur_id'] ?? null; ?>
        <div class="champ<?= $l['obligatoire'] && !$choisi ? ' champ-manque' : '' ?>"><label for="l<?= $l['id'] ?>"><?= e($l['libelle']) ?><?= $l['obligatoire'] ? ' <span class="requis">*</span>' : '' ?></label>
          <select id="l<?= $l['id'] ?>" name="options[<?= $l['id'] ?>]"><option value="">—</option>
            <?php foreach ($l['valeurs'] as $vv): ?><option value="<?= $vv['id'] ?>"<?= (int)$choisi === $vv['id'] ? ' selected' : '' ?>><?= e($vv['libelle']) ?></option><?php endforeach; ?>
          </select></div>
      <?php endforeach; ?>
    </div>
    <?php elseif (!$outil): ?><p class="aide">Choisissez l'outil : ses quantités et options apparaîtront ici.</p><?php endif; ?>

    <h3>Parcelles</h3>
    <?php
      $liste = [];
      foreach ($parcellesClient as $p) $liste[$p['id']] = ['id' => $p['id'], 'nom' => $p['nom'], 'ha' => (float)$p['surface_ha'], 'culture' => $p['culture_nom'], 'nouveau' => $p['nouveau']];
      foreach ($parcellesCochees as $p) $liste[$p['parcelle_id']] = ['id' => $p['parcelle_id'], 'nom' => $p['nom'], 'ha' => (float)$p['surface_ha'], 'culture' => $p['culture'], 'nouveau' => $p['nouveau']];
    ?>
    <?php if (!$t || !$t['client_id']): ?><p class="aide">Choisissez d'abord le client.</p>
    <?php elseif (!$liste): ?><p class="aide">Ce client n'a pas encore de parcelle. Travail sans parcelle (main-d'œuvre) : c'est permis.</p>
    <?php else: ?>
    <div class="liste-cases" data-total-ha>
      <?php foreach ($liste as $p): ?>
        <label class="case-parcelle"><input type="checkbox" name="parcelles[]" value="<?= (int)$p['id'] ?>" data-ha="<?= e($p['ha']) ?>"<?= isset($parcellesCochees[$p['id']]) ? ' checked' : '' ?>>
          <span><strong><?= e($p['nom']) ?></strong> <?= $p['nouveau'] ? etiquette('nouveau') . ' <a href="' . e(url('parcelle', ['id' => $p['id']])) . '" target="_blank" rel="noopener">Vérifier</a>' : '' ?><br>
          <span class="doux"><?= e(nombre_fr($p['ha'])) ?> ha<?= $p['culture'] ? ' · ' . e($p['culture']) : '' ?></span></span></label>
      <?php endforeach; ?>
    </div>
    <p class="doux" data-total-coche></p>
    <?php endif; ?>

    <h3>Produits</h3>
    <div class="tableau-boite"><table class="tableau tableau-formulaire">
      <thead><tr><th>Produit</th><th class="nombre">Dose</th><th>Unité</th><th class="nombre">Total</th></tr></thead>
      <tbody>
      <?php $lignesProduits = $produits; $lignesProduits[] = ['produit_id' => null, 'dose' => null, 'unite_dosage' => '', 'total' => null, 'unite_stock' => '']; ?>
      <?php foreach ($lignesProduits as $i => $p): ?>
        <tr>
          <td><select name="produits[<?= $i ?>][produit_id]" aria-label="Produit"><option value=""><?= $p['produit_id'] ? '— retirer —' : 'Ajouter un produit…' ?></option>
            <?php $cat = null; foreach ($choixProduits as $c): if ($cat !== $c['categorie']) { if ($cat !== null) echo '</optgroup>'; $cat = $c['categorie']; echo '<optgroup label="' . e($cat) . '">'; } ?>
              <option value="<?= (int)$c['id'] ?>"<?= (int)$p['produit_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; if ($cat !== null) echo '</optgroup>'; ?>
            <?php if ($p['produit_id'] && !in_array((int)$p['produit_id'], array_map('intval', array_column($choixProduits, 'id')), true)): ?><option value="<?= (int)$p['produit_id'] ?>" selected><?= e($p['nom']) ?> (archivé)</option><?php endif; ?>
          </select></td>
          <td class="nombre"><input name="produits[<?= $i ?>][dose]" inputmode="decimal" aria-label="Dose" value="<?= $p['dose'] !== null ? e(rtrim(rtrim(nombre_fr($p['dose'], 4), '0'), ',')) : '' ?>"></td>
          <td><?= e($p['unite_dosage']) ?></td>
          <td class="nombre"><input name="produits[<?= $i ?>][total]" inputmode="decimal" aria-label="Total" value="<?= $p['total'] !== null ? e(nombre_fr($p['total'])) : '' ?>" placeholder="auto"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="aide">Total vide : MIA calcule dose × hectares cochés.</p>

    <div class="champ"><label for="remarque">Remarques</label><textarea id="remarque" name="remarque" rows="3"><?= e($val('remarque')) ?></textarea></div>

    <?php if ($photos): ?>
      <h3>Photos</h3>
      <div class="photos-travail">
        <?php foreach ($photos as $ph): $u = url('photo-travail', ['id' => $ph['id']]); ?>
          <a href="<?= e($u) ?>" target="_blank" rel="noopener" title="Agrandir"><img src="<?= e($u) ?>" alt="Photo du chauffeur" loading="lazy"></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="carte">
    <h2>Horaire</h2>
    <div class="grille-champs">
      <div class="champ<?= $t && !$t['date_debut'] ? ' champ-manque' : '' ?>"><label for="date_debut">Début <span class="requis">*</span></label><input id="date_debut" type="datetime-local" name="date_debut" value="<?= e($dt('date_debut')) ?>" data-heure="debut"></div>
      <div class="champ<?= $t && !$t['date_fin'] ? ' champ-manque' : '' ?>"><label for="date_fin">Fin <span class="requis">*</span></label><input id="date_fin" type="datetime-local" name="date_fin" value="<?= e($dt('date_fin')) ?>" data-heure="fin"></div>
      <?php foreach (ARRETS as $k => $l): ?>
        <div class="champ"><label for="a_<?= $k ?>"><?= e($l) ?> (min)</label><input id="a_<?= $k ?>" type="number" min="0" max="1440" step="5" name="<?= $k ?>_min" value="<?= (int)$val($k . '_min') ?>"<?= $k === 'pause' ? ' data-heure="pause"' : '' ?>></div>
      <?php endforeach; ?>
      <div class="champ"><span class="etiquette-champ">Durée (fin − début − pause)</span><strong class="duree-calculee" data-duree><?= e(duree_fr($t ? ($t['duree_min'] !== null ? (int)$t['duree_min'] : null) : null)) ?></strong></div>
      <?php if ($t && table_existe('boitiers_activites')): require_once MIA_RACINE . '/app/lib/karnott.php'; $k = karnott_travail($t); if ($k): ?>
      <div class="champ"><span class="etiquette-champ">Karnott (pour comparer)</span><span>Karnott : <?= e(substr($k['debut'], 11, 5)) ?> → <?= e(substr($k['fin'], 11, 5)) ?><?= $k['surface'] ? ' · ' . e(nombre_fr($k['surface'])) . ' ha' : '' ?></span></div>
      <?php endif; endif; ?>
      <div class="champ"><label for="compteur_debut">Compteur début (h)</label><input id="compteur_debut" name="compteur_debut" inputmode="decimal" value="<?= $val('compteur_debut') !== null ? e(nombre_fr($val('compteur_debut'), 1)) : '' ?>"></div>
      <div class="champ"><label for="compteur_fin">Compteur fin (h)</label><input id="compteur_fin" name="compteur_fin" inputmode="decimal" value="<?= $val('compteur_fin') !== null ? e(nombre_fr($val('compteur_fin'), 1)) : '' ?>"></div>
    </div>
  </section>

  <?php if ($t && $voitPrix): $tot = totaux_lignes($lignes); $codes = tva_codes(); $editPrix = $peutPrix && $modifiable; ?>
  <section class="carte">
    <h2>Facturation</h2>
    <div class="grille-champs">
      <div>
        <?= rendre('partiels/choix_client', ['nom' => 'client_facture_id', 'libelle' => 'Client à facturer', 'id_valeur' => $t['client_facture_id'] ?: $t['client_id'], 'texte_valeur' => $t['client_facture_nom'] ?: $t['client_nom'], 'erreur' => null]) ?>
        <p class="aide">Repris de la fiche du client. Les prix spéciaux et la TVA suivent le client à facturer.</p>
      </div>
      <div class="champ"><span class="etiquette-champ">Statut</span><span><?= $t['statut_facturation'] ? e(STATUTS_FACTURATION[$t['statut_facturation']]) : '<span class="doux">fixé à la validation</span>' ?></span></div>
    </div>
    <div class="tableau-boite"><table class="tableau tableau-formulaire tableau-lignes">
      <thead><tr><th>Description</th><th class="nombre">Quantité</th><th>Unité</th><th class="nombre">Prix HT</th><th class="nombre colonne-discrete">Remise %</th><th class="nombre">Total HT</th><th>TVA</th><?php if ($editPrix): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php if (!$lignes): ?><tr><td colspan="8" class="doux">Aucune ligne : pas de quantité à facturer ni de produit facturé.</td></tr><?php endif; ?>
      <?php foreach ($lignes as $l): $n = 'lignes[' . (int)$l['id'] . ']'; $libre = $l['origine'] === 'libre'; ?>
        <tr<?= $l['prix_manquant'] ? ' class="ligne-alerte"' : '' ?>>
          <td><?php if ($libre && $editPrix): ?><input name="<?= $n ?>[description]" value="<?= e($l['description']) ?>" aria-label="Description"><?php else: ?><?= e($l['description']) ?><?php endif; ?>
            <?= $l['prix_manquant'] ? ' <span class="etiquette etiquette-orange">Prix manquant</span>' : '' ?></td>
          <td class="nombre"><?php if ($libre && $editPrix): ?><input name="<?= $n ?>[quantite]" inputmode="decimal" value="<?= e(nombre_fr($l['quantite'])) ?>" aria-label="Quantité"><?php else: ?><?= e(nombre_fr($l['quantite'])) ?><?php endif; ?></td>
          <td><?php if ($libre && $editPrix): ?><input name="<?= $n ?>[unite]" list="liste-unites" value="<?= e($l['unite']) ?>" aria-label="Unité"><?php else: ?><?= e($l['unite']) ?><?php endif; ?></td>
          <td class="nombre"><span class="prix-cellule">
            <?php if ($l['detail_calcul']): ?><span class="info" tabindex="0" title="<?= e($l['detail_calcul']) ?>" aria-label="Détail : <?= e($l['detail_calcul']) ?>">i</span><?php endif; ?>
            <?php if ($l['prix_modifie'] && $l['prix_calcule'] !== null): ?><s class="doux"><?= e(montant((float)$l['prix_calcule'])) ?></s><?php endif; ?>
            <?php if ($editPrix): ?><input name="<?= $n ?>[prix]" inputmode="decimal" value="<?= e(nombre_fr($l['prix_unitaire'], (float)$l['prix_unitaire'] == round((float)$l['prix_unitaire'], 2) ? 2 : 4)) ?>" aria-label="Prix HT"<?= $l['prix_modifie'] ? ' class="modifie"' : '' ?>>
            <?php else: ?><span<?= $l['prix_modifie'] ? ' class="modifie"' : '' ?>><?= e(montant((float)$l['prix_unitaire'])) ?></span><?php endif; ?>
          </span></td>
          <td class="nombre colonne-discrete"><?php if ($editPrix): ?><input name="<?= $n ?>[remise]" inputmode="decimal" value="<?= e(nombre_fr($l['remise'])) ?>" aria-label="Remise"><?php else: ?><?= e(nombre_fr($l['remise'])) ?><?php endif; ?></td>
          <td class="nombre"><?php if ($l['total_force']): ?><s class="doux"><?= e(montant((float)$l['total_calcule'])) ?></s> <?php endif; ?>
            <?php if ($editPrix): ?><input name="<?= $n ?>[total]" inputmode="decimal" value="<?= e(nombre_fr($l['total_ht'])) ?>" aria-label="Total HT"<?= $l['total_force'] ? ' class="modifie"' : '' ?>>
            <?php else: ?><strong><?= e(montant((float)$l['total_ht'])) ?></strong><?php endif; ?></td>
          <td><?php if ($editPrix): ?><select name="<?= $n ?>[tva]" aria-label="TVA"<?= $l['tva_modifiee'] ? ' class="modifie"' : '' ?>><?php foreach ($codes as $c => $x): ?><option value="<?= e($c) ?>"<?= (string)$c === (string)$l['tva_code'] ? ' selected' : '' ?>><?= e($x['libelle']) ?></option><?php endforeach; ?></select>
            <?php else: ?><?= e($codes[$l['tva_code']]['libelle'] ?? $l['tva_code']) ?><?php endif; ?></td>
          <?php if ($editPrix): ?><td>
            <?php if ($libre): ?><label class="doux"><input type="checkbox" name="<?= $n ?>[supprimer]" value="1"> retirer</label>
            <?php elseif ($l['prix_modifie'] || $l['total_force'] || $l['tva_modifiee']): ?><button class="lien-bouton petit-lien" name="revenir" value="<?= (int)$l['id'] ?>" data-action-enregistrer>Revenir au prix calculé</button><?php endif; ?>
          </td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if ($editPrix): ?>
        <tr class="ligne-nouvelle" <?= $lignes ? 'hidden' : '' ?> id="nouvelle-ligne">
          <td><input name="nouvelle_ligne[description]" placeholder="Description" aria-label="Description de la ligne"></td>
          <td class="nombre"><input name="nouvelle_ligne[quantite]" inputmode="decimal" placeholder="1" aria-label="Quantité"></td>
          <td><input name="nouvelle_ligne[unite]" list="liste-unites" placeholder="unités" aria-label="Unité"></td>
          <td class="nombre"><input name="nouvelle_ligne[prix]" inputmode="decimal" placeholder="0,00" aria-label="Prix HT"></td>
          <td class="colonne-discrete"></td><td></td>
          <td><select name="nouvelle_ligne[tva]" aria-label="TVA"><?php foreach ($codes as $c => $x): ?><option value="<?= e($c) ?>"<?= (string)$c === '21' ? ' selected' : '' ?>><?= e($x['libelle']) ?></option><?php endforeach; ?></select></td><td></td>
        </tr>
      <?php endif; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="5" class="nombre">Total HT</td><td class="nombre"><strong><?= e(montant($tot['ht'])) ?></strong></td><td colspan="2"></td></tr>
        <?php foreach ($tot['par_taux'] as $c => $p): ?><tr><td colspan="5" class="nombre doux">TVA <?= e($p['libelle']) ?> sur <?= e(montant($p['base'])) ?></td><td class="nombre"><?= e(montant($p['tva'])) ?></td><td colspan="2"></td></tr><?php endforeach; ?>
        <tr><td colspan="5" class="nombre">Total TVAC</td><td class="nombre"><strong><?= e(montant($tot['tvac'])) ?> €</strong></td><td colspan="2"></td></tr>
      </tfoot>
    </table></div>
    <?php if ($editPrix): ?>
      <datalist id="liste-unites"><?php foreach ($unites as $u): ?><option value="<?= e($u) ?>"><?php endforeach; ?></datalist>
      <?php if ($lignes): ?><button type="button" class="bouton bouton-petit" data-montrer="#nouvelle-ligne">Ajouter une ligne</button><?php endif; ?>
      <p class="aide">Un prix ou un total changé à la main n'est plus recalculé. Le supplément mazout s'ajoute sur la pro forma.</p>
    <?php elseif ($peutPrix === false): ?><p class="aide">Lecture seule : il faut le droit « Prix : Modifier » pour changer un prix.</p><?php endif; ?>
  </section>
  <?php endif; ?>
  </fieldset>
</form>

<?php if ($t): ?>
<div class="infos">
  <section class="carte"><h2>Dicté par le chauffeur</h2>
    <?php if (empty($dictees)): ?><p class="vide">Rien de dicté.</p><?php else: ?>
    <ul class="dictees">
      <?php foreach ($dictees as $d): ?>
        <li><span class="doux"><?= e(substr((string)($d['dite_le'] ?: $d['cree_le']), 11, 5)) ?></span>
          <?= $d['texte'] !== null ? '« ' . e($d['texte']) . ' »' : '<em>Son enregistré sans réseau</em>' ?>
          <?= $d['source'] === 'mots_cles' ? ' <span class="doux">(compris par mots-clés)</span>' : '' ?>
          <?php if ($d['audio_chemin']): ?><audio controls preload="none" src="<?= e(url('dictee-son', ['id' => $d['id']])) ?>"></audio><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <section class="carte"><h2>Remarques de l'IA</h2>
    <?php if (empty($remarques)): ?><p class="vide">Rien d'anormal.</p><?php else: ?>
    <ul class="remarques-ia">
      <?php foreach ($remarques as $r): ?>
        <li><span><?= e($r['texte']) ?></span><?php if ($modifiable): ?><form method="post"><?= champ_csrf() ?><input type="hidden" name="remarque_id" value="<?= (int)$r['id'] ?>"><button class="bouton bouton-petit" name="action" value="ignorer_remarque">Ignorer</button></form><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="aide">Ces remarques n'empêchent jamais de valider.</p>
    <?php endif; ?>
  </section>
</div>
<section class="carte"><h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <ul class="liste-historique"><?php foreach ($historique as $h): ?><li><?= e(phrase_historique($h)) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
</section>
<?php endif; ?>
