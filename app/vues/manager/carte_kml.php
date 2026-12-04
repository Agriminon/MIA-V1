<header class="entete"><div><p class="date-du-jour"><a href="<?= e($client ? url('client', ['id' => $client['id'], 'onglet' => 'parcelles']) : url('parcelles')) ?>">‹ <?= $client ? e($client['nom']) : 'Parcelles' ?></a></p>
  <h1>Carte des parcelles<?= $client ? ' de ' . e($client['nom']) : '' ?></h1></div></header>
<section class="carte">
  <h2><?= $nbAvec ?> parcelle(s) avec un contour</h2>
  <?php if (!$groupes): ?><p class="vide">Aucune parcelle n'a encore de contour. Les contours arriveront avec l'import LÉA.</p><?php else: ?>
  <p class="aide">Téléchargez le fichier, puis dans Google My Maps : « Importer » dans un calque. Chaque parcelle a la couleur de sa culture actuelle. <?= count($groupes) > 1 ? 'Google My Maps accepte ' . KML_MAX_PAR_FICHIER . ' parcelles par calque : importez chaque fichier dans son propre calque.' : '' ?></p>
  <div class="boutons">
    <?php foreach ($groupes as $i => $g): ?>
      <a class="bouton bouton-jaune" href="<?= e(url('carte-kml', array_filter(['client_id' => $client['id'] ?? null]) + ['fichier' => $i])) ?>">Télécharger<?= count($groupes) > 1 ? ' ' . e($g[0]['client_nom'] . ' à ' . end($g)['client_nom']) : '' ?> (<?= count($g) ?>)</a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<section class="carte">
  <h2><?= count($sans) ?> parcelle(s) sans contour</h2>
  <?php if ($sans): ?>
  <p class="aide">Elles ne sont pas dans le fichier. À compléter (dans LÉA, puis nouvel import).</p>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Client</th><th>Parcelle</th><th class="nombre">Surface</th></tr></thead><tbody>
  <?php foreach (array_slice($sans, 0, 500) as $p): ?><tr class="cliquable" data-lien="<?= e(url('parcelle', ['id' => $p['id']])) ?>"><td><?= e($p['client_nom']) ?></td><td><a href="<?= e(url('parcelle', ['id' => $p['id']])) ?>"><?= e($p['nom']) ?></a></td><td class="nombre"><?= e(nombre_fr($p['surface_ha'])) ?> ha</td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if (count($sans) > 500): ?><p class="aide">Les 500 premières sont affichées.</p><?php endif; ?>
  <?php endif; ?>
</section>
