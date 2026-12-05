<?php
require_once MIA_RACINE . '/app/lib/devis.php';
$v = fn($k) => $d[$k] ?? null;
$aAfficher = $lignes ?: ($proposee ? [$proposee] : []);
$vides = max(2, 5 - count($aAfficher));
for ($i = 0; $i < $vides; $i++) $aAfficher[] = ['description' => '', 'quantite' => null, 'unite' => '', 'prix_unitaire' => null, 'tva_code' => $tva_defaut];
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('devis-liste')) ?>">‹ Devis</a></p>
    <h1><?= $d ? e(($d['numero'] ?? 'Devis') . ($d['client_nom'] ? ' · ' . $d['client_nom'] : '')) : 'Nouveau devis' ?> <?= $d ? ($d['archive_le'] ? etiquette('archivé', 'archive') : etiquette_statut_devis($d['statut'])) : '' ?></h1>
    <?php if ($d): ?><p class="sous-titre"><?= $d['source'] === 'mobile' ? 'Préparé sur le téléphone par ' . e($d['auteur_prenom'] ?? '?') . ' le ' . e(date_fr($d['cree_le'], true)) : 'Créé au bureau' ?><?= $d['statut'] === 'envoye' && $d['envoye_le'] ? ' · envoyé le ' . e(date_fr($d['envoye_le'])) : '' ?><?= $d['archive_le'] ? ' · archivé : ' . e($d['motif_archive']) : '' ?></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?><button class="bouton<?= !$d || $d['statut'] === 'recu' ? ' bouton-jaune' : '' ?>" form="form-devis" name="action" value="enregistrer"><?= !$d ? 'Créer' : ($d['statut'] === 'recu' ? 'Enregistrer en brouillon' : 'Enregistrer') ?></button><?php endif; ?>
    <?php if ($d && !$d['archive_le']): ?>
      <?php if ($lignes): ?><a class="bouton" href="<?= e(url('devis-apercu', ['id' => $d['id']])) ?>" target="_blank" rel="noopener">Aperçu PDF</a><?php endif; ?>
      <?php if (peut('devis', 'modifier')): ?>
        <?php if ($d['statut'] === 'brouillon'): ?><form method="post" data-confirmer="Marquer ce devis comme envoyé au client ? Il ne sera plus modifiable."><?= champ_csrf() ?><button class="bouton bouton-jaune" name="action" value="statut_envoye">Marquer comme envoyé</button></form><?php endif; ?>
        <?php if ($d['statut'] === 'envoye'): ?>
          <form method="post"><?= champ_csrf() ?><button class="bouton bouton-jaune" name="action" value="statut_accepte">Accepté</button></form>
          <form method="post"><?= champ_csrf() ?><button class="bouton" name="action" value="statut_refuse">Refusé</button></form>
        <?php endif; ?>
        <?php if ($d['statut'] === 'accepte' && peut('travaux_planifies', 'ajouter')): ?><a class="bouton" href="<?= e(url('chantier', ['devis_id' => $d['id']])) ?>">Planifier</a><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($d && (peut('devis', 'supprimer') || (peut('devis', 'modifier') && in_array($d['statut'], ['envoye', 'accepte', 'refuse'], true)))): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <?php if (peut('devis', 'modifier') && !$d['archive_le'] && $d['statut'] === 'envoye'): ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="statut_brouillon">Repasser en brouillon (pour corriger)</button></form><?php endif; ?>
        <?php if (peut('devis', 'modifier') && !$d['archive_le'] && in_array($d['statut'], ['accepte', 'refuse'], true)): ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="statut_envoye">Revenir à « Envoyé »</button></form><?php endif; ?>
        <?php if (peut('devis', 'supprimer')): ?>
          <?php if (!$d['archive_le']): ?>
          <form method="post" class="formulaire" data-confirmer="Archiver ce devis ?"><?= champ_csrf() ?>
            <label for="motif">Archiver : motif</label><input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Doublon, erreur…">
            <datalist id="motifs"><option value="Doublon"><option value="Erreur d'encodage"><option value="Client plus intéressé"></datalist>
            <button class="bouton bouton-danger" name="action" value="archiver">Archiver</button></form>
          <?php else: ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="desarchiver">Désarchiver</button></form><?php endif; ?>
        <?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
</header>

<?php if ($d && $d['source'] === 'mobile'): ?>
<section class="carte dicte">
  <h2>Ce que le chauffeur a écrit</h2>
  <p style="white-space:pre-line"><?= e($d['texte_chauffeur']) ?></p>
  <p><?= $d['prix_global'] !== null ? 'Prix convenu : <strong>' . e(nombre_fr($d['prix_global'], 2)) . ' € HTVA</strong>' : '<span class="doux">Pas de prix convenu.</span>' ?></p>
  <?php if ($d['remarque'] && $d['statut'] === 'recu'): ?><p class="doux">Remarque : <?= e($d['remarque']) ?></p><?php endif; ?>
</section>
<?php endif; ?>

<form id="form-devis" method="post" class="travail-blocs">
  <?= champ_csrf() ?><input type="hidden" name="version" value="<?= (int)$v('version') ?>">
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte">
    <div class="grille-champs">
      <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client *', 'id_valeur' => $v('client_id'), 'texte_valeur' => $v('client_nom')]) ?>
      <div class="champ"><label for="date">Date du devis</label><input id="date" type="date" name="date" value="<?= e($v('date') ?? date('Y-m-d')) ?>"></div>
      <div class="champ"><label for="valable_jusqu_au">Valable jusqu'au</label><input id="valable_jusqu_au" type="date" name="valable_jusqu_au" value="<?= e($v('valable_jusqu_au') ?? '') ?>"><p class="aide">Vide : <?= validite_devis_jours() ?> jours après la date.</p></div>
    </div>
  </section>
  <section class="carte">
    <h2>Lignes du devis</h2>
    <?php if ($proposee): ?><p class="avertissement">Mia propose une première ligne à partir du prix convenu par le chauffeur. Corrigez-la puis enregistrez.</p><?php endif; ?>
    <div class="tableau-boite"><table class="tableau lignes-devis" data-lignes-devis>
      <thead><tr><th>Description</th><th class="nombre">Quantité</th><th>Unité</th><th class="nombre">Prix HT</th><th>TVA</th><th class="nombre">Total HT</th></tr></thead>
      <tbody>
      <?php foreach ($aAfficher as $i => $l): ?>
        <tr>
          <td><input name="l_description[<?= $i ?>]" maxlength="500" aria-label="Description ligne <?= $i + 1 ?>" value="<?= e($l['description']) ?>" style="min-width:260px"></td>
          <td class="nombre"><input name="l_quantite[<?= $i ?>]" inputmode="decimal" size="6" aria-label="Quantité ligne <?= $i + 1 ?>" value="<?= $l['quantite'] !== null ? e(nombre_fr($l['quantite'], 2)) : '' ?>" data-q></td>
          <td><input name="l_unite[<?= $i ?>]" maxlength="20" size="7" list="unites-devis" aria-label="Unité ligne <?= $i + 1 ?>" value="<?= e((string)$l['unite']) ?>"></td>
          <td class="nombre"><input name="l_prix[<?= $i ?>]" inputmode="decimal" size="8" aria-label="Prix ligne <?= $i + 1 ?>" value="<?= $l['prix_unitaire'] !== null ? e(nombre_fr($l['prix_unitaire'], 2)) : '' ?>" data-pu></td>
          <td><select name="l_tva[<?= $i ?>]" aria-label="TVA ligne <?= $i + 1 ?>"><?php foreach ($tva as $c => $t): ?><option value="<?= e((string)$c) ?>"<?= (string)$c === (string)$l['tva_code'] ? ' selected' : '' ?>><?= e($t['libelle']) ?></option><?php endforeach; ?></select></td>
          <td class="nombre" data-total><?= isset($l['total_ht']) ? e(nombre_fr($l['total_ht'], 2)) . ' €' : '' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <?php if ($lignes): ?>
      <tfoot>
        <tr><td colspan="5" class="nombre">Total HT</td><td class="nombre"><strong><?= e(montant($totaux['ht'])) ?> €</strong></td></tr>
        <?php foreach ($totaux['par_taux'] as $p): ?><tr><td colspan="5" class="nombre doux">TVA <?= e($p['libelle']) ?> sur <?= e(montant($p['base'])) ?></td><td class="nombre"><?= e(montant($p['tva'])) ?> €</td></tr><?php endforeach; ?>
        <tr><td colspan="5" class="nombre">Total TVAC</td><td class="nombre"><strong><?= e(montant($totaux['tvac'])) ?> €</strong></td></tr>
      </tfoot>
      <?php endif; ?>
    </table></div>
    <datalist id="unites-devis"><option value="ha"><option value="h"><option value="forfait"><option value="balle"><option value="t"><option value="km"></datalist>
    <p class="aide">Une ligne sans description est ignorée. Enregistrez pour avoir d'autres lignes vides.</p>
    <div class="champ"><label for="remarque">Remarque (imprimée sur le devis)</label><textarea id="remarque" name="remarque" rows="2"><?= e($v('remarque')) ?></textarea></div>
  </section>
  </fieldset>
</form>
<?php if ($d): ?>
<?= $d ? rendre('partiels/dictees', ['type' => 'devis', 'uuid' => $d['uuid'] ?? null]) : '' ?>
<section class="carte"><h2>Historique</h2>
  <?php if (!$historique): ?><p class="vide">Rien pour l'instant.</p><?php else: ?>
  <ul class="liste-historique"><?php foreach ($historique as $hh): ?><li><?= e(str_replace('le travail', 'le devis', phrase_historique($hh))) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endif; ?>
