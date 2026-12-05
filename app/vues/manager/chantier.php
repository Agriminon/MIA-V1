<?php
$val = fn($k) => $v[$k] ?? null;
$h5 = fn($h) => $h ? substr((string)$h, 0, 5) : '';
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('planning', ['date' => $val('date')])) ?>">‹ Planning</a></p>
    <h1><?= $c ? e($c['client_nom'] . ' · ' . date_fr($c['date'])) : 'Nouveau chantier' ?>
      <?php if ($c): ?><?= $c['archive_le'] ? etiquette('annulé', 'archive') : ($c['statut'] === 'fait' ? etiquette('fait', 'ok') : etiquette('prévu', 'orange')) ?><?php endif; ?></h1>
    <?php if ($c): ?><p class="sous-titre"><?= e($c['ouvrier_prenom'] . ' ' . $c['ouvrier_nom']) ?> · <?= e($h5($c['debut_prevu']) . '–' . $h5($c['fin_prevue'])) ?><?= $c['archive_le'] ? ' · annulé : ' . e($c['motif_archive']) : '' ?>
      <?php foreach ($travaux as $tv): ?> · <a href="<?= e(url('travail', ['id' => $tv['id']])) ?>">bon <?= (int)$tv['id'] ?></a><?php endforeach; ?></p><?php endif; ?>
  </div>
  <div class="boutons">
    <?php if ($modifiable): ?>
      <button class="bouton bouton-jaune" form="form-chantier" name="action" value="enregistrer"><?= $c ? 'Enregistrer' : 'Planifier' ?></button>
      <button class="bouton" form="form-chantier" name="et_planning" value="1">… et revenir au planning</button>
    <?php endif; ?>
    <?php if ($c && !$c['archive_le'] && peut('travaux_planifies', 'ajouter')): ?>
      <form method="post"><?= champ_csrf() ?><button class="bouton" name="action" value="dupliquer">Dupliquer sur le jour suivant</button></form>
    <?php endif; ?>
    <?php if ($c && peut('travaux_planifies', 'supprimer')): ?>
      <details class="menu-plus"><summary class="bouton">Plus</summary><div class="menu-plus-contenu">
        <?php if (!$c['archive_le']): ?>
          <form method="post" class="formulaire" data-confirmer="Annuler ce chantier ? Il disparaîtra du téléphone du chauffeur."><?= champ_csrf() ?>
            <label for="motif">Annuler : motif</label><input id="motif" name="motif" list="motifs" maxlength="200" required placeholder="Pluie, client a reporté…">
            <datalist id="motifs"><option value="Pluie"><option value="Le client a reporté"><option value="Doublon"><option value="Erreur"></datalist>
            <button class="bouton bouton-danger" name="action" value="annuler">Annuler le chantier</button></form>
        <?php else: ?><form method="post"><?= champ_csrf() ?><button class="lien-bouton" name="action" value="retablir">Rétablir le chantier</button></form><?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
</header>
<?php if ($avert): ?><p class="message message-erreur" role="alert">⚠ <?= e(ucfirst($avert)) ?>. Ce n'est pas bloquant.</p><?php endif; ?>
<form id="form-chantier" method="post" class="travail-blocs" data-chantier
      data-outils="<?= e(json_encode($outils, JSON_UNESCAPED_UNICODE)) ?>" data-habituel="<?= e(json_encode((object)$habituel)) ?>"
      data-options="<?= e(json_encode((object)$val('options'))) ?>" data-parcelles-url="<?= e(url('parcelles-client')) ?>">
  <?= champ_csrf() ?><input type="hidden" name="version" value="<?= (int)$val('version') ?>">
  <?php if ($val('devis_id')): ?><input type="hidden" name="devis_id" value="<?= (int)$val('devis_id') ?>"><?php endif; ?>
  <?php if ($val('commande_id')): ?><input type="hidden" name="commande_id" value="<?= (int)$val('commande_id') ?>"><p class="avertissement">Chantier préparé à partir de la commande du client. En l'enregistrant, la commande passe « planifiée ».</p><?php endif; ?>
  <fieldset <?= $modifiable ? '' : 'disabled' ?>>
  <section class="carte"><div class="grille-champs">
    <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client *', 'id_valeur' => $val('client_id'), 'texte_valeur' => $val('client_nom')]) ?>
    <div class="champ"><label for="outil_id">Outil <span class="requis">*</span></label>
      <select id="outil_id" name="outil_id" required data-outil><option value="">Choisir…</option>
        <?php foreach ($outils as $oid => $o): ?><option value="<?= $oid ?>"<?= (int)$val('outil_id') === $oid ? ' selected' : '' ?>><?= e($o['nom']) ?></option><?php endforeach; ?></select></div>
    <div class="champ"><label for="ouvrier_id">Ouvrier <span class="requis">*</span></label>
      <select id="ouvrier_id" name="ouvrier_id" required><option value="">Choisir…</option>
        <?php $vus = false; foreach ($ouvriers as $o): $vus = $vus || (int)$val('ouvrier_id') === $o['id']; ?><option value="<?= $o['id'] ?>"<?= (int)$val('ouvrier_id') === $o['id'] ? ' selected' : '' ?>><?= e($o['nom']) ?></option><?php endforeach; ?>
        <?php if ($c && !$vus): ?><option value="<?= (int)$c['ouvrier_id'] ?>" selected><?= e($c['ouvrier_prenom'] . ' ' . $c['ouvrier_nom']) ?></option><?php endif; ?></select></div>
    <div class="champ"><label for="tracteur_id">Tracteur</label>
      <select id="tracteur_id" name="tracteur_id" data-tracteur><option value="">—</option>
        <?php foreach ($tracteurs as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)$val('tracteur_id') === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom'] . ($t['etat'] === 'atelier' ? ' (atelier)' : '')) ?></option><?php endforeach; ?></select>
      <p class="aide">Proposé : le tracteur où cet outil est l'outil habituel.</p></div>
    <div class="champ"><label for="date">Date <span class="requis">*</span></label><input id="date" type="date" name="date" required value="<?= e($val('date')) ?>"></div>
    <div class="champ"><label for="debut_prevu">Début prévu <span class="requis">*</span></label><input id="debut_prevu" type="time" name="debut_prevu" required value="<?= e($h5($val('debut_prevu'))) ?>" data-h="debut"></div>
    <div class="champ"><label for="fin_prevue">Fin prévue <span class="requis">*</span></label><input id="fin_prevue" type="time" name="fin_prevue" required value="<?= e($h5($val('fin_prevue'))) ?>" data-h="fin"></div>
    <div class="champ"><label for="duree_h">Durée prévue (heures) <span class="requis">*</span></label><input id="duree_h" name="duree_h" inputmode="decimal" value="<?= $val('duree_prevue_min') ? e(nombre_fr((int)$val('duree_prevue_min') / 60, 2)) : '' ?>" data-h="duree">
      <p class="aide">Calculée (fin moins début), modifiable. Elle sert à la charge du jour.</p></div>
  </div></section>
  <section class="carte"><h2>Options</h2><div class="grille-champs" data-zone-options><p class="vide">Choisissez d'abord l'outil.</p></div></section>
  <section class="carte"><h2>Parcelles</h2>
    <div class="liste-cases" data-zone-parcelles>
      <?php if (!$val('client_id')): ?><p class="vide">Choisissez d'abord le client.</p><?php elseif (!$parcellesClient): ?><p class="vide">Ce client n'a pas de parcelle.</p><?php endif; ?>
      <?php foreach ($parcellesClient as $p): ?>
        <label class="case-parcelle"><input type="checkbox" name="parcelles[]" value="<?= (int)$p['id'] ?>"<?= in_array((int)$p['id'], $val('parcelles') ?: [], true) ? ' checked' : '' ?>>
          <span><strong><?= e($p['nom']) ?></strong><br><span class="doux"><?= e(nombre_fr($p['surface_ha'])) ?> ha<?= $p['culture_nom'] ? ' · ' . e($p['culture_nom']) : '' ?></span></span></label>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="carte"><div class="champ"><label for="consignes">Consignes pour le chauffeur</label>
    <textarea id="consignes" name="consignes" rows="3" maxlength="2000" placeholder="Ex. : entrer par le chemin du bas, attention au fossé."><?= e($val('consignes')) ?></textarea></div></section>
  </fieldset>
</form>
<?php if ($c): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?><?php endif; ?>
