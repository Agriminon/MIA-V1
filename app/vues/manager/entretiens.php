<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; ?>
<header class="entete"><h1>Matériel</h1>
  <?php if (peut('entretiens', 'ajouter')): ?><a class="bouton bouton-jaune" href="<?= e(url('entretien')) ?>">Nouvel entretien</a><?php endif; ?></header>
<?= sous_menu_materiel('entretiens') ?>
<section class="carte">
  <nav class="filtres" aria-label="Statut">
    <?php foreach ($onglets as $k => $l): ?>
      <a class="filtre<?= $onglet === $k ? ' actif' : '' ?>" href="<?= e(url('entretiens', ['onglet' => $k])) ?>"><?= e($l) ?><?= $k === 'a_valider' && $nb ? ' <span class="badge">' . $nb . '</span>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($onglet !== 'a_faire'): ?>
  <form method="get" action="<?= e(url('')) ?>" class="filtres-travaux" role="search" style="margin-top:12px">
    <input type="hidden" name="p" value="entretiens"><input type="hidden" name="onglet" value="<?= e($onglet) ?>">
    <input type="hidden" name="q" value="" data-recherche-auto="tableau-entretiens">
    <label>Matériel <select name="materiel" data-envoi-auto><option value="">Tout</option>
      <?php foreach ($choix as $groupe => $opts): ?><optgroup label="<?= e($groupe) ?>"><?php foreach ($opts as $val => $nom): ?><option value="<?= e($val) ?>"<?= $materiel === $val ? ' selected' : '' ?>><?= e($nom) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
    <label>Type <select name="type_id" data-envoi-auto><option value="">Tous</option>
      <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)$f['type_id'] === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Du <input type="date" name="du" value="<?= e($f['du']) ?>" data-envoi-auto></label>
    <label>Au <input type="date" name="au" value="<?= e($f['au']) ?>" data-envoi-auto></label>
    <noscript><button class="bouton">Filtrer</button></noscript>
  </form>
  <?php else: ?>
  <p class="aide" style="margin-top:12px">Entretiens dus (rouge) ou bientôt dus (orange), d'après le plan d'entretien de chaque tracteur et outil.
    <a href="<?= e(url('entretiens', ['onglet' => 'a_faire'] + ($tous ? [] : ['tous' => 1]))) ?>"><?= $tous ? 'Voir seulement les urgents' : 'Voir tout le plan' ?></a></p>
  <?php endif; ?>
  <div id="tableau-entretiens"><?= rendre('manager/entretiens_tableau', get_defined_vars()) ?></div>
</section>
