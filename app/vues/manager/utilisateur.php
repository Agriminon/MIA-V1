<?php require_once MIA_RACINE . '/app/lib/personnel.php'; ?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('utilisateurs')) ?>">‹ Utilisateurs et droits</a></p>
    <h1><?= e($u['prenom'] . ' ' . $u['nom']) ?> <?= $u['actif'] ? '' : etiquette('désactivé', 'archive') ?></h1>
    <p class="sous-titre"><?= e($u['identifiant']) ?> · <?= e(ROLES[$u['role']] ?? $u['role']) ?></p>
  </div>
  <div class="boutons"><a class="bouton" href="<?= e(url('personne', ['id' => $u['personne_id']])) ?>">Fiche du personnel</a></div>
</header>

<form method="post" class="carte formulaire">
  <?= champ_csrf() ?><input type="hidden" name="action" value="compte">
  <h2>Rôle</h2>
  <div class="grille-champs">
    <?= champ('role', 'Rôle', $u, [], ['type' => 'select', 'requis' => true, 'choix' => ROLES, 'aide' => 'Chauffeur : Mia Mobile seulement. Bureau : Mia Manager selon les cases. Gérant : tout.']) ?>
    <?php if ($u['role'] === 'chauffeur'): ?>
      <?= champ('planning_visible', 'Planning visible', $u, [], ['type' => 'select', 'requis' => true, 'choix' => PLANNING_VISIBLE]) ?>
      <?= champ('peut_devis', 'Peut dicter un devis', $u, [], ['type' => 'checkbox']) ?>
    <?php endif; ?>
  </div>
  <div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button></div>
</form>

<?php if ($u['role'] === 'bureau'): ?>
<section class="carte">
  <h2>Droits par module</h2>
  <?php if ($autresBureau): ?>
  <form method="post" class="boutons" data-confirmer="Remplacer tous les droits de <?= e($u['prenom']) ?> ?">
    <?= champ_csrf() ?><input type="hidden" name="action" value="copier">
    <label for="source_id">Copier les droits de</label>
    <select id="source_id" name="source_id" class="recherche"><?php foreach ($autresBureau as $k => $n): ?><option value="<?= (int)$k ?>"><?= e($n) ?></option><?php endforeach; ?></select>
    <button class="bouton">Copier</button>
  </form>
  <?php endif; ?>
  <form method="post">
    <?= champ_csrf() ?><input type="hidden" name="action" value="droits">
    <div class="tableau-boite"><table class="tableau tableau-droits">
      <thead><tr><th>Module</th><?php foreach (ACTIONS as $a => $l): ?><th class="centre"><?= e($l) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach (MODULES as $m => $lm): ?>
        <tr><td><?= e($lm) ?></td>
          <?php foreach (ACTIONS as $a => $l): ?><td class="centre"><input type="checkbox" name="droits[<?= e($m) ?>][<?= e($a) ?>]" value="1"<?= $droits[$m][$a] ? ' checked' : '' ?> aria-label="<?= e($lm . ' : ' . $l) ?>"></td><?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="aide">Un bouton que la personne n'a pas le droit d'utiliser n'apparaît pas. Le serveur vérifie aussi le droit à chaque action.</p>
    <div class="boutons"><button class="bouton bouton-jaune">Enregistrer les droits</button></div>
  </form>
</section>
<?php endif; ?>

<?= rendre('partiels/historique', ['historique' => $historique]) ?>
