<?php require_once MIA_RACINE . '/app/lib/parcelles.php'; ?>
<header class="entete">
  <h1>Clients et parcelles</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('parcelles', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('assolement-modifier', array_filter(['client_id' => $clientId]))) ?>">Nouvel assolement</a><?php endif; ?>
</header>
<?= sous_menu_clients('assolements') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="grille-champs">
    <input type="hidden" name="p" value="assolements"><input type="hidden" name="periode" value="<?= e($periode) ?>">
    <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client', 'id_valeur' => $clientId, 'texte_valeur' => $clientNom]) ?>
    <div class="champ"><span class="cache">Filtrer</span><button class="bouton" style="margin-top:22px">Filtrer</button></div>
  </form>
  <nav class="filtres" style="margin:12px 0" aria-label="Période">
    <?php foreach (['en_cours' => 'En cours', 'a_venir' => 'À venir', 'passes' => 'Passés', 'tous' => 'Tous'] as $k => $t): ?>
      <a class="filtre<?= $periode === $k ? ' actif' : '' ?>" href="<?= e(url('assolements', array_filter(['client_id' => $clientId, 'periode' => $k]))) ?>"><?= e($t) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$assolements): ?><p class="vide">Aucun assolement ici.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Client</th><th>Culture</th><th>Début</th><th>Fin</th><th>Parcelles</th><th class="nombre">Surface (ha)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($assolements as $a): ?>
      <tr>
        <td><a href="<?= e(url('client', ['id' => $a['client_id'], 'onglet' => 'parcelles'])) ?>"><?= e($a['client_nom']) ?></a></td>
        <td><?= pastille_culture($a['culture_nom'], $a['culture_couleur']) ?></td>
        <td><?= e(date_fr($a['debut'])) ?></td><td><?= e(date_fr($a['fin'])) ?></td>
        <td><?= (int)$a['nb_parcelles'] ?> · <span class="doux"><?= e(mb_strimwidth((string)$a['parcelles_noms'], 0, 60, '…')) ?></span></td>
        <td class="nombre"><?= e(nombre_fr($a['surface'])) ?></td>
        <td class="boutons">
          <?php if (peut('parcelles', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('assolement-modifier', ['id' => $a['id']])) ?>">Modifier</a><?php endif; ?>
          <?php if (peut('parcelles', 'supprimer')): ?><form method="post" data-confirmer="Archiver cet assolement ?"><?= champ_csrf() ?><input type="hidden" name="action" value="archiver"><input type="hidden" name="assolement_id" value="<?= (int)$a['id'] ?>"><button class="bouton bouton-petit">Archiver</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
