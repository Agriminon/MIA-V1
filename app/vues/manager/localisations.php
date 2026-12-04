<header class="entete"><h1>Matériel</h1></header>
<?= sous_menu_materiel('localisations') ?>
<section class="carte">
  <h2>Boîtiers Karnott</h2>
  <p class="aide">Un boîtier apparaît ici quand il est noté sur un tracteur (champ « Boîtier connecté ») ou quand un fichier d'activités le contient.</p>
  <?php if (!$boitiers): ?><p class="vide">Aucun boîtier pour l'instant.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Boîtier</th><th>Monté sur</th><th>Dernière activité</th><th>Dernière position</th></tr></thead>
    <tbody><?php foreach ($boitiers as $b): ?><tr>
      <td><strong><?= e($b['identifiant']) ?></strong></td>
      <td><?= $b['materiel_nom'] ? '<a href="' . e(url($b['materiel_type'], ['id' => $b['materiel_id']])) . '">' . e($b['materiel_nom']) . '</a>' : '<span class="doux">pas lié (notez-le sur la fiche du tracteur)</span>' ?></td>
      <td><?= $b['derniere_activite'] ? e(date_fr($b['derniere_activite'], true)) : '<span class="doux">aucune</span>' ?></td>
      <td><?= $b['position'] ? '<a href="https://www.google.com/maps?q=' . e($b['position']) . '" target="_blank" rel="noopener">voir sur la carte</a>' : '' ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php if (peut('tracteurs', 'modifier')): ?>
<section class="carte">
  <h2>Importer les activités</h2>
  <p class="aide">En attendant l'accès automatique aux données Karnott : un fichier CSV avec, en première ligne, les titres des colonnes. Mia reconnaît « boîtier », « début », « fin » (obligatoires), et si présents « distance », « surface », « latitude », « longitude ». Une activité déjà importée n'est pas doublée.</p>
  <form method="post" enctype="multipart/form-data" class="boutons"><?= champ_csrf() ?>
    <label class="cache" for="fichier">Fichier</label><input id="fichier" type="file" name="fichier" accept=".csv,text/csv" required>
    <button class="bouton bouton-jaune">Importer</button></form>
</section>
<?php endif; ?>
