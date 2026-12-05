<header class="entete">
  <div>
    <h1>Clients et parcelles</h1>
  </div>
  <?php require_once MIA_RACINE . '/app/lib/exports.php'; ?><?= bouton_export() ?>
  <?php if (peut('clients', 'ajouter')): ?>
    <a class="bouton bouton-jaune" href="<?= e(url('client-modifier')) ?>">Nouveau client</a>
  <?php endif; ?>
</header>
<?= sous_menu_clients('clients') ?>
<section class="carte">
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="clients">
    <input type="hidden" name="filtre" value="<?= e($filtre) ?>">
    <label class="cache" for="recherche-clients">Rechercher un client</label>
    <input id="recherche-clients" class="recherche" name="q" value="<?= e($q) ?>" placeholder="Nom, surnom, localité, n° TVA…" autocomplete="off" data-recherche-auto="tableau-clients" autofocus>
    <nav class="filtres" aria-label="Filtres">
      <a class="filtre<?= $filtre === 'actifs' ? ' actif' : '' ?>" href="<?= e(url('clients', ['q' => $q])) ?>">Actifs</a>
      <a class="filtre<?= $filtre === 'nouveaux' ? ' actif' : '' ?>" href="<?= e(url('clients', ['q' => $q, 'filtre' => 'nouveaux'])) ?>">Nouveaux à vérifier <?php if ($nbNouveaux): ?><span class="etiquette etiquette-nouveau"><?= $nbNouveaux ?></span><?php endif; ?></a>
      <a class="filtre<?= $filtre === 'archives' ? ' actif' : '' ?>" href="<?= e(url('clients', ['q' => $q, 'filtre' => 'archives'])) ?>">Archivés</a>
    </nav>
  </form>
  <div id="tableau-clients"><?= rendre('manager/clients_tableau', get_defined_vars()) ?></div>
</section>
