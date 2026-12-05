<?php require_once MIA_RACINE . '/app/lib/releves.php'; ?>
<header class="entete"><h1>Personnel et heures</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('releves', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('releve', ['nouveau' => 1])) ?>">Nouveau relevé</a><?php endif; ?></header>
<?= sous_menu_personnel('releves') ?>
<section class="carte">
  <nav class="filtres" aria-label="Statut">
    <?php foreach (['a_valider' => 'À valider', 'valides' => 'Validés', 'archives' => 'Archivés'] as $k => $l): ?>
      <a class="filtre<?= $onglet === $k ? ' actif' : '' ?>" href="<?= e(url('releves', ['onglet' => $k])) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" action="<?= e(url('')) ?>" class="filtres-travaux" role="search" style="margin-top:12px">
    <input type="hidden" name="p" value="releves"><input type="hidden" name="onglet" value="<?= e($onglet) ?>">
    <input type="hidden" name="q" value="" data-recherche-auto="tableau-releves">
    <label>Ouvrier <select name="ouvrier_id" data-envoi-auto><option value="">Tous</option>
      <?php foreach ($ouvriers as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$f['ouvrier_id'] === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Type <select name="type_id" data-envoi-auto><option value="">Tous</option>
      <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)$f['type_id'] === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Du <input type="date" name="du" value="<?= e($f['du']) ?>" data-envoi-auto></label>
    <label>Au <input type="date" name="au" value="<?= e($f['au']) ?>" data-envoi-auto></label>
    <noscript><button class="bouton">Filtrer</button></noscript>
  </form>
  <div id="tableau-releves"><?= rendre('manager/releves_tableau', get_defined_vars()) ?></div>
</section>
