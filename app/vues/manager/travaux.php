<?php $peutAjouter = peut('travaux_a_valider', 'ajouter'); ?>
<header class="entete"><h1>Travaux</h1>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if ($peutAjouter): ?><a class="bouton bouton-jaune" href="<?= e(url('travail', ['nouveau' => 1])) ?>">Nouveau travail</a><?php endif; ?></header>
<?= sous_menu_travaux($onglet, $nb_a_valider) ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="filtres-travaux" role="search">
    <input type="hidden" name="p" value="travaux"><input type="hidden" name="onglet" value="<?= e($onglet) ?>">
    <?php if ($f['client_id']): ?><input type="hidden" name="client_id" value="<?= (int)$f['client_id'] ?>"><?php endif; ?>
    <label class="cache" for="recherche-travaux">Rechercher</label>
    <input id="recherche-travaux" class="recherche" name="q" value="<?= e($f['q']) ?>" placeholder="Client, outil, tracteur, ouvrier, remarque…" autocomplete="off" data-recherche-auto="tableau-travaux">
    <label>Ouvrier <select name="ouvrier_id" data-envoi-auto><option value="">Tous</option>
      <?php foreach ($ouvriers as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$f['ouvrier_id'] === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Outil <select name="outil_id" data-envoi-auto><option value="">Tous</option>
      <?php foreach ($outils as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$f['outil_id'] === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Du <input type="date" name="du" value="<?= e($f['du']) ?>" data-envoi-auto></label>
    <label>Au <input type="date" name="au" value="<?= e($f['au']) ?>" data-envoi-auto></label>
    <?php if ($onglet === 'realises'): ?>
    <label>Facturation <select name="facturation" data-envoi-auto><option value="">Tous</option>
      <?php foreach (STATUTS_FACTURATION as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['facturation'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <?php if ($client_nom): ?><a class="filtre actif" href="<?= e(url('travaux', ['onglet' => $onglet])) ?>" title="Retirer ce filtre">Client : <?= e($client_nom) ?> ✕</a><?php endif; ?>
    <noscript><button class="bouton">Filtrer</button></noscript>
  </form>
  <div id="tableau-travaux"<?= $onglet === 'a_valider' ? ' data-en-direct="20"' : '' ?>><?= rendre('manager/travaux_tableau', get_defined_vars()) ?></div>
</section>
