<?php
// Fiche 11 : onglet « Entretiens » d'un tracteur ou d'un outil : plan, entretiens faits, pleins.
require_once MIA_RACINE . '/app/lib/entretiens.php';
$cle = $type . ':' . $id;
?>
<section class="carte">
  <div class="entete" style="margin:0 0 8px"><h2 style="margin:0">Plan d'entretien</h2>
    <?php if (peut('entretiens', 'ajouter')): ?><a class="bouton" href="<?= e(url('plan-entretien', ['materiel' => $cle])) ?>">Ajouter au plan</a><?php endif; ?></div>
  <?php if (!$plans): ?><p class="vide">Pas encore de plan. Exemple : « Vidange moteur toutes les 500 h, prévenir 50 h avant ».</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th></th><th>Entretien</th><th>Fréquence</th><th>Produits habituels</th><th>Dernier fait</th><th>Prochain</th><th></th></tr></thead><tbody>
    <?php foreach ($plans as $p): $et = $p['etat']; ?>
      <tr<?= $p['archive_le'] ? ' class="plan-ligne-archive"' : '' ?>>
        <td><?= $p['archive_le'] ? '' : pastille_echeance($et['couleur']) ?></td>
        <td><?= e($p['type_nom']) ?><?= $p['archive_le'] ? ' ' . etiquette('retiré', 'archive') : '' ?></td>
        <td class="doux"><?= e(texte_frequence($p)) ?><br><span style="font-size:13px">prévenir <?= (int)$p['prevenir_h'] ?> h / <?= (int)$p['prevenir_jours'] ?> j avant</span></td>
        <td class="doux"><?= e(implode(', ', array_column($p['produits'], 'nom'))) ?></td>
        <td><?= e(date_fr($et['dernier_date'])) ?><?= $et['dernier_compteur'] !== null ? '<br><span class="doux">à ' . e(nombre_fr($et['dernier_compteur'], 0)) . ' h</span>' : '' ?></td>
        <td><?php if (!$p['archive_le']): ?><strong<?= $et['couleur'] === 'rouge' ? ' class="manque"' : '' ?>><?= e($et['texte']) ?></strong>
          <?php if ($et['prochain_h'] !== null): ?><br><span class="doux">à <?= e(nombre_fr($et['prochain_h'], 0)) ?> h</span><?php endif; ?>
          <?php if ($et['prochain_date'] !== null): ?><br><span class="doux">le <?= e(date_fr($et['prochain_date'])) ?></span><?php endif; ?><?php endif; ?></td>
        <td class="boutons">
          <?php if (!$p['archive_le'] && peut('entretiens', 'ajouter')): ?><a class="bouton bouton-petit bouton-jaune" href="<?= e(url('entretien', ['materiel' => $cle, 'type_id' => $p['type_id']])) ?>">Encoder</a><?php endif; ?>
          <?php if (peut('entretiens', 'modifier')): ?><a class="bouton bouton-petit" href="<?= e(url('plan-entretien', ['id' => $p['id']])) ?>">Modifier</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php if ($type === 'tracteur' && $compteur === null): ?><p class="aide">Le compteur de ce tracteur est inconnu : donnez-le dans « Modifier », ou il viendra du prochain plein ou entretien validé.</p><?php endif; ?>
  <?php endif; ?>
</section>
<section class="carte">
  <div class="entete" style="margin:0 0 8px"><h2 style="margin:0">Entretiens faits</h2>
    <?php if (peut('entretiens', 'ajouter')): ?><a class="bouton" href="<?= e(url('entretien', ['materiel' => $cle])) ?>">Nouvel entretien</a><?php endif; ?></div>
  <?php if (!$entretiens): ?><p class="vide">Aucun entretien encodé.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau tableau-travaux"><thead><tr><th>Date</th><th>Entretien</th><th>Qui</th><th class="nombre">Compteur</th><th>Produits</th><th class="nombre">Coût</th><th>Statut</th></tr></thead><tbody>
    <?php foreach ($entretiens as $x): $lien = url('entretien', ['id' => $x['id']]); ?>
      <tr class="cliquable" data-lien="<?= e($lien) ?>"><td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(date_fr($x['date'])) ?></a></td><td><?= e($x['type_nom']) ?></td><td><?= e($x['prenom'] ?? '') ?></td>
        <td class="nombre"><?= $x['compteur'] !== null ? e(nombre_fr($x['compteur'], 0)) . ' h' : '' ?></td><td class="doux"><?= e(mb_strimwidth((string)$x['produits_noms'], 0, 40, '…')) ?></td>
        <td class="nombre"><?= $x['cout'] !== null ? e(nombre_fr($x['cout'], 2)) . ' €' : '' ?></td><td><?= $x['statut'] === 'valide' ? '<span class="doux">validé</span>' : etiquette('à valider') ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php if ($type === 'tracteur' && peut('pleins')): ?>
<section class="carte">
  <div class="entete" style="margin:0 0 8px"><h2 style="margin:0">Pleins</h2>
    <?php if (peut('pleins', 'ajouter')): ?><a class="bouton" href="<?= e(url('plein', ['tracteur_id' => $id])) ?>">Nouveau plein</a><?php endif; ?></div>
  <?php if (!$pleins): ?><p class="vide">Aucun plein encodé.</p><?php else:
    $avecConso = array_filter($pleins, fn($p) => $p['conso_l_h'] !== null);
    $moy = $avecConso ? array_sum(array_column($avecConso, 'litres')) / array_sum(array_map(fn($p) => (float)$p['litres'] / (float)$p['conso_l_h'], $avecConso)) : null; ?>
  <?php if ($moy): ?><p>Consommation moyenne : <strong><?= e(nombre_fr($moy, 1)) ?> L/h</strong> <span class="doux">sur <?= count($avecConso) ?> plein(s) avec compteur</span></p><?php endif; ?>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Date</th><th class="nombre">Litres</th><th>Citerne</th><th class="nombre">Compteur</th><th class="nombre">Conso</th><th>Qui</th></tr></thead><tbody>
    <?php foreach ($pleins as $p): $lien = url('plein', ['id' => $p['id']]); ?>
      <tr class="cliquable" data-lien="<?= e($lien) ?>"><td class="sans-retour"><a href="<?= e($lien) ?>"><?= e(date_fr($p['date'])) ?></a></td><td class="nombre"><?= e(nombre_fr($p['litres'], 0)) ?> L</td><td><?= e($p['citerne_nom'] ?? '') ?></td>
        <td class="nombre"><?= $p['compteur'] !== null ? e(nombre_fr($p['compteur'], 0)) . ' h' : '' ?></td><td class="nombre"><?= $p['conso_l_h'] !== null ? e(nombre_fr($p['conso_l_h'], 1)) . ' L/h' : '' ?></td><td><?= e($p['prenom'] ?? '') ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
