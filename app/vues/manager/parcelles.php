<header class="entete">
  <h1>Clients et parcelles</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?><?php if (peut('parcelles')): ?><a class="bouton" href="<?= e(url('carte-kml', array_filter(['client_id' => $filtres['client_id']]))) ?>">Exporter la carte</a><?php endif; ?>
  <?php if (peut('parcelles', 'ajouter')): ?>
    <a class="bouton bouton-jaune" href="<?= e(url('parcelle-modifier', array_filter(['client_id' => $filtres['client_id']]))) ?>">Nouvelle parcelle</a>
  <?php endif; ?>
</header>
<?= sous_menu_clients('parcelles') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="grille-champs" role="search">
    <input type="hidden" name="p" value="parcelles">
    <input type="hidden" name="statut" value="<?= e($filtres['statut']) ?>">
    <div class="champ"><label for="recherche-parcelles">Rechercher</label>
      <input id="recherche-parcelles" name="q" value="<?= e($q) ?>" placeholder="Nom, numéro, client…" autocomplete="off" data-recherche-auto="tableau-parcelles"></div>
    <?= rendre('partiels/choix_client', ['nom' => 'client_id', 'libelle' => 'Client', 'id_valeur' => $filtres['client_id'], 'texte_valeur' => $clientNom]) ?>
    <?= champ('culture_id', 'Culture actuelle', $filtres, [], ['type' => 'select', 'choix' => $cultures, 'vide' => 'Toutes']) ?>
    <div class="champ"><span class="cache">Filtrer</span><button class="bouton" style="margin-top:22px">Filtrer</button></div>
  </form>
  <nav class="filtres" aria-label="Statut" style="margin:12px 0">
    <?php $base = array_filter(['q' => $q, 'client_id' => $filtres['client_id'], 'culture_id' => $filtres['culture_id']]); ?>
    <a class="filtre<?= $filtres['statut'] === 'actives' ? ' actif' : '' ?>" href="<?= e(url('parcelles', $base)) ?>">Actives</a>
    <a class="filtre<?= $filtres['statut'] === 'nouvelles' ? ' actif' : '' ?>" href="<?= e(url('parcelles', $base + ['statut' => 'nouvelles'])) ?>">Nouvelles à vérifier <?php if ($nbNouvelles): ?><span class="etiquette etiquette-nouveau"><?= $nbNouvelles ?></span><?php endif; ?></a>
    <a class="filtre<?= $filtres['statut'] === 'archivees' ? ' actif' : '' ?>" href="<?= e(url('parcelles', $base + ['statut' => 'archivees'])) ?>">Archivées</a>
  </nav>
  <div id="tableau-parcelles"><?= rendre('manager/parcelles_tableau', get_defined_vars()) ?></div>
</section>
