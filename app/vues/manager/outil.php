<?php
require_once MIA_RACINE . '/app/lib/outils_lib.php';
$id = (int)$o['id'];
$info = fn($v) => $v !== null && $v !== '' ? e($v) : '<span class="doux">—</span>';
$peutModifier = !$o['archive_le'] && peut('outils', 'modifier');
$peutPrix = !$o['archive_le'] && (peut('prix', 'modifier') || peut('outils', 'modifier'));
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('outils')) ?>">‹ Outils</a></p>
    <h1><?= e($o['nom']) ?> <?= $o['archive_le'] ? etiquette('archivé', 'archive') : '' ?> <?= $o['stats_seulement'] ? etiquette('statistiques seulement', 'archive') : '' ?></h1>
    <p class="sous-titre"><?= e($o['type_travail']) ?><?= $o['marque_nom'] ? ' · ' . e($o['marque_nom']) : '' ?></p>
  </div>
  <div class="boutons">
    <?php if ($peutModifier): ?><a class="bouton" href="<?= e(url('outil-modifier', ['id' => $id])) ?>">Modifier</a><?php endif; ?>
    <?php if (peut('outils', 'ajouter')): ?><form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="dupliquer"><button class="bouton">Dupliquer</button></form><?php endif; ?>
    <?php if (peut('outils', 'supprimer')): ?>
      <form method="post"<?= $o['archive_le'] ? '' : ' data-confirmer="Archiver ' . e($o['nom']) . ' ? Il ne sortira plus sur le mobile."' ?>><?= champ_csrf() ?><input type="hidden" name="action" value="<?= $o['archive_le'] ? 'desarchiver' : 'archiver' ?>"><button class="bouton<?= $o['archive_le'] ? '' : ' bouton-danger' ?>"><?= $o['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form>
    <?php endif; ?>
  </div>
</header>

<section class="carte apercu-chauffeur" aria-label="Aperçu chauffeur">
  <h2>Aperçu chauffeur</h2>
  <p class="aide">Les lignes que le chauffeur verra sur son téléphone avec cet outil.</p>
  <div class="apercu-lignes">
    <?php if (!$apercu['quantites'] && !$apercu['listes']): ?><p class="doux">Aucune ligne : l'outil n'a ni quantité ni option.</p><?php endif; ?>
    <?php foreach ($apercu['quantites'] as $q): ?>
      <div class="apercu-ligne<?= $q['obligatoire'] ? ' apercu-obligatoire' : '' ?>"><span>Quantité · <?= e($q['unite']) ?></span><span class="doux"><?= $q['obligatoire'] ? 'obligatoire' : 'facultative' ?> · <?= e(PAS_SAISIE[number_format($q['pas'], 2, '.', '')] ?? '') ?><?= $q['type'] === 'surface' ? ' · prérempli avec les parcelles' : ($q['type'] === 'duree' ? ' · prérempli avec la durée' : '') ?></span></div>
    <?php endforeach; ?>
    <?php foreach ($apercu['listes'] as $l): ?>
      <div class="apercu-ligne<?= $l['obligatoire'] ? ' apercu-obligatoire' : '' ?>"><span><?= e($l['libelle']) ?></span><span class="doux"><?= $l['obligatoire'] ? 'obligatoire' : 'facultative' ?> · <?= e(implode(', ', array_column($l['valeurs'], 'libelle'))) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>

<nav class="onglets" aria-label="Onglets de la fiche">
  <?php foreach ($onglets as $cle => $l): ?><a class="onglet<?= $onglet === $cle ? ' actif' : '' ?>" href="<?= e(url('outil', ['id' => $id, 'onglet' => $cle])) ?>"><?= e($l) ?></a><?php endforeach; ?>
</nav>

<?php if ($erreurs): ?><div class="flash flash-erreur" role="alert"><?php foreach ($erreurs as $m): ?><p style="margin:0"><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>

<?php if ($onglet === 'infos'): ?>
  <section class="carte infos"><dl>
    <dt>Nom</dt><dd><?= e($o['nom']) ?></dd>
    <dt>Type de travail</dt><dd><?= e($o['type_travail']) ?></dd>
    <dt>Marque</dt><dd><?= $info($o['marque_nom']) ?></dd>
    <dt>TVA réelle</dt><dd><?= e(nombre_fr($o['tva_reelle'], 0)) ?> %</dd>
    <dt>TVA forfait</dt><dd><?= e(nombre_fr($o['tva_forfait'], 0)) ?> %</dd>
    <dt>Compte comptable</dt><dd><?= $info($o['compte_compta']) ?></dd>
    <dt>Surnoms</dt><dd><?= $o['surnoms'] ? nl2br(e($o['surnoms'])) : $info(null) ?></dd>
    <dt>Commentaire</dt><dd><?= $o['commentaire'] ? nl2br(e($o['commentaire'])) : $info(null) ?></dd>
  </dl></section>

<?php elseif ($onglet === 'quantites'): ?>
  <form method="post" class="carte formulaire">
    <?= champ_csrf() ?><input type="hidden" name="action" value="quantites">
    <h2>Quantités</h2>
    <p class="aide">L'unité est écrite une seule fois ici : elle n'est plus retapée sur le travail ni sur la facture. Une ligne vide n'existe pas.</p>
    <?php if ($avertissements): ?><div class="avertissement" role="alert"><?php foreach ($avertissements as $a): ?><p style="margin:0"><?= e($a) ?></p><?php endforeach; ?><input type="hidden" name="confirmer" value="1"></div><?php endif; ?>
    <datalist id="liste-unites"><?php foreach ($unites as $u): ?><option value="<?= e($u) ?>"><?php endforeach; ?></datalist>
    <div class="tableau-boite"><table class="tableau tableau-formulaire">
      <thead><tr><th>N°</th><th>Unité</th><th>Type</th><th>Obligatoire</th><th>Pas de saisie</th><?php if (!$o['stats_seulement']): ?><th>Prix de base (€/unité HTVA)</th><th>À facturer</th><?php endif; ?></tr></thead>
      <tbody>
      <?php for ($pos = 1; $pos <= 4; $pos++):
          $q = $_POST['q'][$pos] ?? null;
          $ex = $quantitesParPosition[$pos] ?? null;
          $val = $q ?? ($ex ? ['unite' => $ex['unite'], 'type' => $ex['type'], 'obligatoire' => $ex['obligatoire'], 'pas' => number_format((float)$ex['pas'], 2, '.', ''), 'prix_base' => $ex['prix_base'] !== null ? nombre_fr($ex['prix_base'], 2) : '', 'a_facturer' => $ex['a_facturer']] : ['type' => 'autre', 'pas' => '0.10', 'a_facturer' => 1]);
          $cachee = $pos === 4 && !$ex && !$q;
      ?>
        <tr<?= $cachee ? ' hidden data-quantite-4' : '' ?><?= isset($erreurs["q$pos"]) ? ' class="ligne-erreur"' : '' ?>>
          <td><?= $pos ?></td>
          <td><label class="cache" for="q<?= $pos ?>u">Unité <?= $pos ?></label><input id="q<?= $pos ?>u" name="q[<?= $pos ?>][unite]" list="liste-unites" value="<?= e($val['unite'] ?? '') ?>" maxlength="30" placeholder="ex. ha"<?= $peutModifier ? '' : ' disabled' ?>></td>
          <td><label class="cache" for="q<?= $pos ?>t">Type</label><select id="q<?= $pos ?>t" name="q[<?= $pos ?>][type]"><?php foreach (TYPES_QUANTITE as $k => $l): ?><option value="<?= $k ?>"<?= ($val['type'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
          <td><input type="checkbox" name="q[<?= $pos ?>][obligatoire]" value="1" aria-label="Obligatoire"<?= !empty($val['obligatoire']) ? ' checked' : '' ?>></td>
          <td><label class="cache" for="q<?= $pos ?>p">Pas</label><select id="q<?= $pos ?>p" name="q[<?= $pos ?>][pas]"><?php foreach (PAS_SAISIE as $k => $l): ?><option value="<?= $k ?>"<?= ($val['pas'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
          <?php if (!$o['stats_seulement']): ?>
          <td><label class="cache" for="q<?= $pos ?>prix">Prix de base</label><input id="q<?= $pos ?>prix" name="q[<?= $pos ?>][prix_base]" value="<?= e($val['prix_base'] ?? '') ?>" inputmode="decimal" placeholder="0,00" style="max-width:120px"></td>
          <td><input type="checkbox" name="q[<?= $pos ?>][a_facturer]" value="1" aria-label="À facturer"<?= !empty($val['a_facturer']) ? ' checked' : '' ?>></td>
          <?php endif; ?>
        </tr>
      <?php endfor; ?>
      </tbody>
    </table></div>
    <?php if ($peutModifier): ?>
      <p><button type="button" class="lien-bouton doux" style="width:auto" data-montrer="[data-quantite-4]">+ Ajouter une 4e quantité</button></p>
      <div class="boutons"><button class="bouton bouton-jaune"><?= $avertissements ? 'Enregistrer quand même' : 'Enregistrer les quantités' ?></button></div>
    <?php endif; ?>
  </form>

<?php elseif ($onglet === 'options'): ?>
  <?php for ($pos = 1; $pos <= 2; $pos++): $l = $listes[$pos] ?? null; ?>
  <form method="post" class="carte formulaire">
    <?= champ_csrf() ?><input type="hidden" name="action" value="liste"><input type="hidden" name="position" value="<?= $pos ?>">
    <h2>Liste d'options <?= $pos ?></h2>
    <div class="grille-champs">
      <div class="champ"><label for="l<?= $pos ?>lib">Libellé de la liste</label><input id="l<?= $pos ?>lib" name="liste[libelle]" value="<?= e($l['libelle'] ?? '') ?>" maxlength="60" placeholder="ex. Profondeur"<?= $peutModifier ? '' : ' disabled' ?>><p class="aide">Vider le libellé retire la liste.</p></div>
      <div class="champ champ-case"><label><input type="checkbox" name="liste[obligatoire]" value="1"<?= !empty($l['obligatoire']) ? ' checked' : '' ?>> Obligatoire</label></div>
    </div>
    <div class="tableau-boite"><table class="tableau tableau-formulaire">
      <thead><tr><th>Valeur</th><th>Surnoms (dictée)</th><?php foreach ($quantites as $q): ?><th>Supplément €/<?= e($q['unite']) ?></th><?php endforeach; ?><th>Retirer</th></tr></thead>
      <tbody>
      <?php $lignesValeurs = $l['valeurs'] ?? []; foreach ($lignesValeurs as $v): ?>
        <tr>
          <td><input name="liste[valeurs][<?= (int)$v['id'] ?>][libelle]" value="<?= e($v['libelle']) ?>" maxlength="60" aria-label="Valeur"></td>
          <td><input name="liste[valeurs][<?= (int)$v['id'] ?>][surnoms]" value="<?= e(str_replace("\n", ', ', (string)$v['surnoms'])) ?>" aria-label="Surnoms"></td>
          <?php foreach ($quantites as $q): ?><td><input name="liste[valeurs][<?= (int)$v['id'] ?>][prix][<?= (int)$q['id'] ?>]" value="<?= isset($v['prix'][$q['id']]) ? e(nombre_fr($v['prix'][$q['id']])) : '' ?>" inputmode="decimal" placeholder="0,00" style="max-width:110px" aria-label="Supplément par <?= e($q['unite']) ?>"></td><?php endforeach; ?>
          <td><input type="checkbox" name="liste[valeurs][<?= (int)$v['id'] ?>][retirer]" value="1" aria-label="Retirer <?= e($v['libelle']) ?>"></td>
        </tr>
      <?php endforeach; ?>
      <?php for ($n = 1; $n <= 3; $n++): ?>
        <tr>
          <td><input name="liste[valeurs][n<?= $n ?>][libelle]" maxlength="60" placeholder="Nouvelle valeur" aria-label="Nouvelle valeur"></td>
          <td><input name="liste[valeurs][n<?= $n ?>][surnoms]" aria-label="Surnoms"></td>
          <?php foreach ($quantites as $q): ?><td><input name="liste[valeurs][n<?= $n ?>][prix][<?= (int)$q['id'] ?>]" inputmode="decimal" placeholder="0,00" style="max-width:110px" aria-label="Supplément"></td><?php endforeach; ?>
          <td></td>
        </tr>
      <?php endfor; ?>
      </tbody>
    </table></div>
    <p class="aide">Une valeur retirée est archivée : elle reste sur les anciens travaux mais ne sort plus sur le mobile. Le supplément s'ajoute au prix de base.</p>
    <?php if ($peutModifier): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer la liste <?= $pos ?></button></div><?php endif; ?>
  </form>
  <?php endfor; ?>

<?php elseif ($onglet === 'prix'): ?>
  <?php $choixQ = array_column(array_map(fn($q) => ['id' => $q['id'], 'l' => $q['position'] . '. ' . $q['unite']], $quantites), 'l', 'id'); ?>
  <div class="infos">
  <section class="carte">
    <h2>Par client</h2>
    <?php if (!$prixClients): ?><p class="vide">Aucun prix spécial client.</p><?php else: ?>
    <table class="tableau"><thead><tr><th>Client</th><th>Quantité</th><th class="nombre">Supplément</th><th></th></tr></thead><tbody>
      <?php foreach ($prixClients as $p): ?><tr><td><a href="<?= e(url('client', ['id' => $p['client_id']])) ?>"><?= e($p['client_nom']) ?></a></td><td><?= e($p['unite']) ?></td><td class="nombre"><?= (float)$p['supplement'] >= 0 ? '+' : '' ?><?= e(prix_fr((float)$p['supplement'], $p['unite'])) ?></td>
        <td><?php if ($peutPrix): ?><form method="post" data-confirmer="Retirer ce prix spécial ?"><?= champ_csrf() ?><input type="hidden" name="action" value="retirer_prix_client"><input type="hidden" name="prix_id" value="<?= (int)$p['id'] ?>"><button class="bouton bouton-petit">Retirer</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <?php if ($peutPrix && $quantites): ?>
    <form method="post" class="formulaire" style="margin-top:12px">
      <?= champ_csrf() ?><input type="hidden" name="action" value="prix_client">
      <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client', 'id_valeur' => null, 'texte_valeur' => '']) ?>
      <div class="grille-champs">
        <?= champ('quantite_id', 'Quantité concernée', [], [], ['id' => 'pc_quantite', 'type' => 'select', 'requis' => true, 'choix' => $choixQ]) ?>
        <?= champ('supplement', 'Supplément (€ par unité, peut être négatif)', [], [], ['id' => 'pc_supplement', 'attrs' => 'inputmode="decimal" placeholder="+2,50"']) ?>
      </div>
      <div><button class="bouton bouton-jaune">Ajouter</button></div>
    </form>
    <?php endif; ?>
  </section>
  <section class="carte">
    <h2>Par tracteur</h2>
    <?php if (!$prixTracteurs): ?><p class="vide">Aucun prix spécial tracteur.</p><?php else: ?>
    <table class="tableau"><thead><tr><th>Tracteur</th><th>Quantité</th><th class="nombre">Supplément</th><th></th></tr></thead><tbody>
      <?php foreach ($prixTracteurs as $p): ?><tr><td><a href="<?= e(url('tracteur', ['id' => $p['tracteur_id']])) ?>"><?= e($p['tracteur_nom']) ?></a></td><td><?= e($p['unite']) ?></td><td class="nombre"><?= (float)$p['supplement'] >= 0 ? '+' : '' ?><?= e(prix_fr((float)$p['supplement'], $p['unite'])) ?></td>
        <td><?php if ($peutPrix): ?><form method="post" data-confirmer="Retirer ce prix spécial ?"><?= champ_csrf() ?><input type="hidden" name="action" value="retirer_prix_tracteur"><input type="hidden" name="prix_id" value="<?= (int)$p['id'] ?>"><button class="bouton bouton-petit">Retirer</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <?php if ($peutPrix && $quantites): ?>
    <form method="post" class="formulaire" style="margin-top:12px">
      <?= champ_csrf() ?><input type="hidden" name="action" value="prix_tracteur">
      <div class="grille-champs">
        <?= champ('tracteur_id', 'Tracteur', [], [], ['type' => 'select', 'requis' => true, 'vide' => 'Choisir…', 'choix' => $tracteurs]) ?>
        <?= champ('quantite_id', 'Quantité concernée', [], [], ['id' => 'pt_quantite', 'type' => 'select', 'requis' => true, 'choix' => $choixQ]) ?>
        <?= champ('supplement', 'Supplément (€ par unité)', [], [], ['id' => 'pt_supplement', 'attrs' => 'inputmode="decimal" placeholder="+10,00"']) ?>
      </div>
      <div><button class="bouton bouton-jaune">Ajouter</button></div>
    </form>
    <?php endif; ?>
  </section>
  </div>
  <p class="aide">Les suppléments s'ajoutent au prix de base. Un prix client et un prix tracteur sur la même quantité s'additionnent. (Ordre exact à confirmer : point à trancher n° 2.)</p>

<?php elseif ($onglet === 'travaux'): ?><?= rendre('partiels/travaux_fiche', ['travaux' => $travaux]) ?>
<?php elseif ($onglet === 'entretiens' && isset($entretiensMateriel)): ?><?= $entretiensMateriel ? rendre('partiels/entretiens_materiel', $entretiensMateriel) : '<section class="carte"><p class="vide">Vous n\'avez pas accès aux entretiens.</p></section>' ?>
<?php elseif ($onglet === 'statistiques'): ?>
  <?= rendre('partiels/statistiques', ['fiche' => 'outil', 'id' => (int)$o['id']]) ?>
<?php elseif (in_array($onglet, ['entretiens', 'travaux', 'statistiques'], true)): ?>
  <section class="carte"><p class="vide"><?= $onglet === 'entretiens' ? 'Les entretiens arrivent avec la fiche 11.' : 'Les statistiques arrivent avec une prochaine fiche.' ?></p></section>
<?php elseif ($onglet === 'notes'): ?><?= rendre('partiels/notes', ['notes' => $notes, 'module' => 'outils']) ?>
<?php elseif ($onglet === 'fichiers'): ?><?= rendre('partiels/fichiers', ['fichiers' => $fichiers, 'module' => 'outils']) ?>
<?php elseif ($onglet === 'historique'): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?>
<?php endif; ?>
