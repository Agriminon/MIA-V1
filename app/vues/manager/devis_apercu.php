<?php require_once MIA_RACINE . '/app/lib/devis.php'; ?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($d['numero'] ?? 'Devis') . ' ' . ($client['nom'] ?? '')) ?></title>
<style>
  @page { size: A4; margin: 18mm 16mm; }
  body { font: 11pt/1.45 Arial, Helvetica, sans-serif; color: #1D1D1B; max-width: 800px; margin: 24px auto; padding: 0 16px; }
  .barre { border-top: 6px solid #E30613; margin-bottom: 18px; }
  .haut { display: flex; justify-content: space-between; gap: 24px; }
  .marque { font-size: 22pt; font-weight: 800; } .marque span { background: #FFE600; padding: 0 6px; }
  h1 { font-size: 18pt; margin: 28px 0 4px; }
  .client { border: 1px solid #D6D4CC; padding: 10px 14px; min-width: 240px; }
  table { width: 100%; border-collapse: collapse; margin-top: 18px; }
  th, td { padding: 6px 8px; border-bottom: 1px solid #E2E0D8; text-align: left; vertical-align: top; }
  th { background: #F4F2EC; font-size: 9.5pt; } .n { text-align: right; white-space: nowrap; }
  tfoot td { border: 0; } .total td { font-weight: 700; font-size: 12pt; border-top: 2px solid #1D1D1B; }
  .doux { color: #6B6A64; font-size: 9.5pt; }
  .actions { margin: 0 0 18px; } .actions button { font: inherit; padding: 8px 16px; background: #FFE600; border: 0; border-radius: 8px; cursor: pointer; }
  @media print { .actions { display: none; } body { margin: 0; max-width: none; } }
</style></head>
<body>
<div class="actions"><button onclick="window.print()">Imprimer ou enregistrer en PDF</button> <span class="doux">Modèle provisoire : logo et mentions définitives avec la fiche 17.</span></div>
<div class="barre"></div>
<div class="haut">
  <div><div class="marque"><span><?= e($entreprise['nom']) ?></span></div>
    <p class="doux">Travaux agricoles<?= $entreprise['adresse'] ? '<br>' . nl2br(e($entreprise['adresse'])) : '' ?><?= $entreprise['tva'] ? '<br>TVA ' . e($entreprise['tva']) : '' ?></p></div>
  <?php if ($client): ?><div class="client"><strong><?= e($client['nom']) ?></strong><br><?= e((string)$client['rue']) ?><br><?= e(trim($client['code_postal'] . ' ' . $client['localite'])) ?><?= $client['numero_tva'] ? '<br>TVA ' . e($client['numero_tva']) : '' ?></div><?php endif; ?>
</div>
<h1>Devis <?= e($d['numero'] ?? '(brouillon)') ?></h1>
<p>Date : <?= e(date_fr($d['date'])) ?> · Valable jusqu'au <?= e(date_fr($d['valable_jusqu_au'] ?: date('Y-m-d', strtotime($d['date'] . ' +' . validite_devis_jours() . ' days')))) ?></p>
<table>
  <thead><tr><th>Description</th><th class="n">Quantité</th><th>Unité</th><th class="n">Prix HT</th><th class="n">TVA</th><th class="n">Total HT</th></tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): ?><tr><td><?= e($l['description']) ?></td><td class="n"><?= e(nombre_fr($l['quantite'], 2)) ?></td><td><?= e((string)$l['unite']) ?></td><td class="n"><?= e(nombre_fr($l['prix_unitaire'], 2)) ?> €</td><td class="n"><?= e(tva_codes()[$l['tva_code']]['libelle'] ?? $l['tva_code']) ?></td><td class="n"><?= e(nombre_fr($l['total_ht'], 2)) ?> €</td></tr><?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr><td colspan="5" class="n">Total HT</td><td class="n"><?= e(nombre_fr($totaux['ht'], 2)) ?> €</td></tr>
    <?php foreach ($totaux['par_taux'] as $p): ?><tr><td colspan="5" class="n doux">TVA <?= e($p['libelle']) ?> sur <?= e(nombre_fr($p['base'], 2)) ?> €</td><td class="n"><?= e(nombre_fr($p['tva'], 2)) ?> €</td></tr><?php endforeach; ?>
    <tr class="total"><td colspan="5" class="n">Total TVAC</td><td class="n"><?= e(nombre_fr($totaux['tvac'], 2)) ?> €</td></tr>
  </tfoot>
</table>
<?php if ($d['remarque']): ?><p style="margin-top:18px;white-space:pre-line"><?= e($d['remarque']) ?></p><?php endif; ?>
<p class="doux" style="margin-top:28px">Prix hors TVA sauf mention contraire. Devis valable jusqu'à la date indiquée.</p>
</body></html>
