<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e('Fiche parcelle ' . $pa['nom'] . ' ' . $pa['client_nom']) ?></title>
<style>
  @page { size: A4; margin: 16mm 14mm; }
  body { font: 10.5pt/1.45 Arial, Helvetica, sans-serif; color: #1D1D1B; max-width: 820px; margin: 24px auto; padding: 0 16px; }
  .barre { border-top: 6px solid #E30613; margin-bottom: 16px; }
  .haut { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; }
  .marque { font-size: 20pt; font-weight: 800; } .marque span { background: #FFE600; padding: 0 6px; }
  h1 { font-size: 17pt; margin: 22px 0 2px; } h2 { font-size: 12pt; margin: 18px 0 6px; }
  table { width: 100%; border-collapse: collapse; } th, td { padding: 5px 6px; border-bottom: 1px solid #E2E0D8; text-align: left; vertical-align: top; }
  th { background: #F4F2EC; font-size: 9pt; } .doux { color: #6B6A64; font-size: 9pt; }
  .actions { margin: 0 0 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: end; }
  .actions button { font: inherit; padding: 8px 16px; background: #FFE600; border: 0; border-radius: 8px; cursor: pointer; }
  .actions label { font-size: 9pt; display: grid; gap: 2px; } .actions input { font: inherit; padding: 6px; }
  @media print { .actions { display: none; } body { margin: 0; max-width: none; } }
</style></head>
<body>
<form class="actions" method="get"><input type="hidden" name="p" value="parcelle-pdf"><input type="hidden" name="id" value="<?= (int)$pa['id'] ?>">
  <label>Du <input type="date" name="du" value="<?= e($du) ?>"></label><label>Au <input type="date" name="au" value="<?= e($au) ?>"></label>
  <button type="submit" style="background:#eee">Changer la période</button> <button type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button></form>
<div class="barre"></div>
<div class="haut">
  <div><div class="marque"><span><?= e($entreprise['nom']) ?></span></div><p class="doux">Travaux agricoles<?= $entreprise['adresse'] ? '<br>' . nl2br(e($entreprise['adresse'])) : '' ?></p></div>
  <div><strong><?= e($pa['client_nom']) ?></strong><br><span class="doux">Période du <?= e(date_fr($du)) ?> au <?= e(date_fr($au)) ?></span></div>
</div>
<h1>Fiche parcelle : <?= e($pa['nom']) ?></h1>
<p><?= e(nombre_fr($pa['surface_ha'])) ?> ha<?= $pa['numero'] ? ' · n° ' . e($pa['numero']) : '' ?></p>
<?php if ($assolements): ?><h2>Assolement</h2><p><?= implode('<br>', array_map(fn($a) => e($a['culture_nom'] . ' du ' . date_fr($a['debut']) . ' au ' . date_fr($a['fin']) . ($a['commentaire'] ? ' : ' . $a['commentaire'] : '')), $assolements)) ?></p><?php endif; ?>
<h2>Travaux</h2>
<?php if (!$travaux): ?><p class="doux">Aucun travail validé sur cette période.</p><?php else: ?>
<table>
  <thead><tr><th>Date</th><th>Chauffeur</th><th>Travail</th><th>Quantités</th><th>Produits (dose, NPK, matières actives)</th><th>Commentaire</th></tr></thead>
  <tbody>
  <?php foreach ($travaux as $t): ?><tr>
    <td><?= e(date_fr($t['date_debut'])) ?></td><td><?= e((string)$t['initiales']) ?></td><td><?= e((string)$t['outil_nom']) ?><br><span class="doux">bon <?= (int)$t['id'] ?></span></td>
    <td><?= e(implode(', ', array_map(fn($q) => nombre_fr($q['valeur']) . ' ' . $q['unite'], $t['quantites']))) ?></td>
    <td><?php foreach ($t['produits'] as $p): ?><div><strong><?= e($p['nom']) ?></strong><?= $p['dose'] !== null ? ' ' . e(nombre_fr($p['dose'])) . ' ' . e((string)$p['unite_dosage']) : '' ?>
      <?= $p['npk'] ? '<br><span class="doux">' . e($p['npk']) . '</span>' : '' ?><?= $p['substances'] ? '<br><span class="doux">' . e($p['substances']) . '</span>' : '' ?></div><?php endforeach; ?></td>
    <td><?= e((string)$t['remarque']) ?></td>
  </tr><?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<p class="doux" style="margin-top:24px">Document établi le <?= e(date('d/m/Y')) ?> par <?= e($entreprise['nom']) ?>.</p>
</body></html>
