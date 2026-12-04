<?php require_once MIA_RACINE . '/app/lib/devis.php'; ?>
<header class="entete"><h1>Pro forma et devis</h1></header>
<?= sous_menu_proforma('a_facturer') ?>
<section class="carte">
  <h2>Clients avec des travaux à facturer</h2>
  <p class="aide">Seuls les travaux validés, non archivés et facturables apparaissent ici. Ouvrez un client pour cocher les travaux à mettre sur sa pro forma.</p>
  <nav class="filtres" aria-label="Tri">
    <?php foreach (['ancien' => 'Plus ancien d\'abord', 'montant' => 'Plus gros montant', 'nom' => 'Nom'] as $k => $l): ?>
      <a class="filtre<?= $tri === $k ? ' actif' : '' ?>" href="<?= e(url('proforma', ['tri' => $k])) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$clients): ?><p class="vide">Rien à facturer pour l'instant.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Client facturé</th><th>Localité</th><th class="nombre">Travaux</th><th>Plus ancien</th><th class="nombre">Total HT</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($clients as $c): $lien = url('pro-forma-creer', ['client' => $c['id']]); ?>
      <tr class="cliquable" data-lien="<?= e($lien) ?>">
        <td><a href="<?= e($lien) ?>"><strong><?= e($c['nom']) ?></strong></a></td>
        <td><?= e((string)$c['localite']) ?></td>
        <td class="nombre"><?= (int)$c['nb'] ?></td>
        <td><?= e(date_fr($c['plus_ancien'])) ?><?= strtotime((string)$c['plus_ancien']) < strtotime('-60 days') ? ' ' . etiquette('+ de 60 jours', 'alerte') : '' ?></td>
        <td class="nombre"><?= (float)$c['total'] > 0 ? e(montant((float)$c['total'])) . ' €' : '<span class="doux">pas de prix</span>' ?></td>
        <td><?php if (peut('proforma', 'ajouter')): ?><a class="bouton bouton-petit" href="<?= e($lien) ?>">Préparer la pro forma</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="4" class="nombre">Total</td><td class="nombre"><strong><?= e(montant(array_sum(array_map(fn($c) => (float)$c['total'], $clients)))) ?> €</strong></td><td></td></tr></tfoot>
  </table></div>
  <?php endif; ?>
</section>
