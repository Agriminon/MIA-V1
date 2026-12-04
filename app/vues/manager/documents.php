<header class="entete"><h1>Documents</h1></header>
<nav class="filtres" aria-label="Documents">
  <a class="filtre<?= $onglet === 'fichiers' ? ' actif' : '' ?>" href="<?= e(url('documents')) ?>">Fichiers</a>
  <a class="filtre<?= $onglet === 'factures' ? ' actif' : '' ?>" href="<?= e(url('documents', ['onglet' => 'factures'])) ?>">Factures</a>
</nav>
<?php if ($onglet === 'factures'): ?>
<section class="carte"><p class="vide">Les factures définitives, notes de crédit et bordereaux arrivent avec la suite de la fiche 17. En attendant, les pro forma sont dans <a href="<?= e(url('pro-formas')) ?>">Pro forma et devis</a>.</p></section>
<?php else: ?>
<section class="carte">
  <?php if (peut('documents', 'ajouter')): ?>
  <form method="post" enctype="multipart/form-data" class="boutons">
    <?= champ_csrf() ?><input type="hidden" name="action" value="envoyer_fichier">
    <label class="cache" for="fichier-envoi">Fichier</label><input id="fichier-envoi" type="file" name="fichier" required>
    <button class="bouton bouton-jaune">Ajouter un document</button>
  </form>
  <p class="aide">Pour un document lié à un client, un tracteur… ajoutez-le plutôt depuis sa fiche (onglet Fichiers) : il apparaîtra aussi ici.</p>
  <?php endif; ?>
  <form method="get" action="<?= e(url('')) ?>" class="boutons" role="search">
    <input type="hidden" name="p" value="documents">
    <label class="cache" for="recherche-doc">Rechercher</label>
    <input id="recherche-doc" class="recherche" name="q" value="<?= e($q) ?>" placeholder="Nom du fichier…" autocomplete="off">
  </form>
  <?php if (!$fichiers): ?><p class="vide">Aucun fichier.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Fichier</th><th>Lié à</th><th>Ajouté le</th><th>Par</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($fichiers as $f): ?>
      <tr>
        <td><a href="<?= e(url('fichier', ['id' => $f['id']])) ?>"><?= e($f['nom_origine']) ?></a> <span class="doux"><?= e(nombre_fr($f['taille'] / 1024, 0)) ?> Ko</span></td>
        <td><?= $f['lien'] ? '<a href="' . e($f['lien']) . '">' . e($f['lie_a']) . '</a>' : '<span class="doux">' . e($f['lie_a']) . '</span>' ?></td>
        <td><?= e(date_fr($f['cree_le'], true)) ?></td>
        <td><?= e($f['auteur'] ?? '') ?></td>
        <td><?php if ($f['fiche'] === 'document' && peut('documents', 'supprimer')): ?><form method="post" data-confirmer="Archiver ce document ?"><?= champ_csrf() ?><input type="hidden" name="action" value="archiver_fichier"><input type="hidden" name="fichier_id" value="<?= (int)$f['id'] ?>"><button class="bouton bouton-petit">Archiver</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
