<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; ?>
<header class="entete"><h1>Matériel</h1>
  <?php if (peut('pleins', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('plein')) ?>">Nouveau plein</a><?php endif; ?></header>
<?= sous_menu_materiel('pleins') ?>
<section class="carte">
  <nav class="filtres" aria-label="Statut">
    <?php foreach ($onglets as $k => $l): ?>
      <a class="filtre<?= $onglet === $k ? ' actif' : '' ?>" href="<?= e(url('pleins', ['onglet' => $k])) ?>"><?= e($l) ?><?= $k === 'a_valider' && $nb ? ' <span class="badge">' . $nb . '</span>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" action="<?= e(url('')) ?>" class="filtres-travaux" role="search" style="margin-top:12px">
    <input type="hidden" name="p" value="pleins"><input type="hidden" name="onglet" value="<?= e($onglet) ?>">
    <input type="hidden" name="q" value="" data-recherche-auto="tableau-pleins">
    <label>Tracteur <select name="tracteur_id" data-envoi-auto><option value="">Tous</option>
      <?php foreach ($tracteurs as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)$f['tracteur_id'] === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Citerne <select name="citerne_id" data-envoi-auto><option value="">Toutes</option>
      <?php foreach ($citernes as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$f['citerne_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Du <input type="date" name="du" value="<?= e($f['du']) ?>" data-envoi-auto></label>
    <label>Au <input type="date" name="au" value="<?= e($f['au']) ?>" data-envoi-auto></label>
    <noscript><button class="bouton">Filtrer</button></noscript>
  </form>
  <?php if (!citernes()): ?><p class="avertissement">Aucune citerne encore. <?php if (peut('parametres', 'ajouter')): ?><a href="<?= e(url('parametres-entretiens')) ?>">Ajouter une citerne</a> pour que les chauffeurs puissent encoder leurs pleins.<?php endif; ?></p><?php endif; ?>
  <div id="tableau-pleins"><?= rendre('manager/pleins_tableau', get_defined_vars()) ?></div>
</section>
