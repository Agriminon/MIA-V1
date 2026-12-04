<?php require_once MIA_RACINE . '/app/lib/personnel.php'; ?>
<header class="entete"><h1>Paramètres</h1></header>
<?= sous_menu_parametres('utilisateurs') ?>
<section class="carte">
  <p class="aide">Pour donner un accès à quelqu'un, ouvrez sa fiche dans <a href="<?= e(url('personnel')) ?>">Personnel et heures</a> puis « Créer un accès ».</p>
  <?php if (!$utilisateurs): ?><p class="vide">Aucun compte.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Actif</th><th class="nombre">Téléphones</th><th>Dernière connexion</th></tr></thead>
    <tbody>
    <?php foreach ($utilisateurs as $u): ?>
      <tr class="cliquable<?= $u['actif'] ? '' : ' doux' ?>" data-lien="<?= e(url('utilisateur', ['id' => $u['id']])) ?>">
        <td><a href="<?= e(url('utilisateur', ['id' => $u['id']])) ?>"><strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong></a></td>
        <td><?= e($u['identifiant']) ?></td>
        <td><?= e(ROLES[$u['role']] ?? $u['role']) ?></td>
        <td><?= $u['actif'] ? 'oui' : etiquette('désactivé', 'archive') ?></td>
        <td class="nombre"><?= (int)$u['nb_appareils'] ?></td>
        <td><?= $u['derniere_connexion'] ? e(date_fr($u['derniere_connexion'])) : '<span class="doux">jamais</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
