<?php require_once MIA_RACINE . '/app/lib/devis.php'; ?>
<header class="entete"><h1>Pro forma et devis</h1>
  <?php if (peut('devis', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('devis', ['nouveau' => 1])) ?>">Nouveau devis</a><?php endif; ?></header>
<?= sous_menu_proforma('devis') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="devis-liste"><input type="hidden" name="statut" value="<?= e($f['statut']) ?>">
    <label class="cache" for="recherche-devis">Rechercher</label>
    <input id="recherche-devis" class="recherche" name="q" value="<?= e($f['q']) ?>" placeholder="Numéro, client, texte…" autocomplete="off" data-recherche-auto="tableau-devis">
    <nav class="filtres" aria-label="Statut">
      <a class="filtre<?= $f['statut'] === '' ? ' actif' : '' ?>" href="<?= e(url('devis-liste')) ?>">Tous</a>
      <?php foreach (STATUTS_DEVIS + ['archives' => 'Archivés'] as $k => $l): ?>
        <a class="filtre<?= $f['statut'] === $k ? ' actif' : '' ?>" href="<?= e(url('devis-liste', ['statut' => $k])) ?>"><?= e($k === 'recu' ? 'Reçus' : $l) ?><?= $k === 'recu' && $nb_recus ? ' <span class="badge">' . $nb_recus . '</span>' : '' ?></a>
      <?php endforeach; ?>
    </nav>
  </form>
  <div id="tableau-devis"><?= rendre('manager/devis_tableau', get_defined_vars()) ?></div>
</section>
