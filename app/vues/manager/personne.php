<?php
require_once MIA_RACINE . '/app/lib/personnel.php';
$id = (int)$p['id'];
$info = fn($v) => $v !== null && $v !== '' ? e($v) : '<span class="doux">—</span>';
$gerer = $u ? peut_gerer_compte($u) : (peut_gerer_compte(null) && !$p['archive_le']);
$v = $_POST ?? [];
?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('personnel')) ?>">‹ Personnel</a></p>
    <h1><span class="pastille pastille-grande" style="background:<?= e($p['couleur'] ?: '#B9BAB3') ?>" aria-hidden="true"></span> <?= e($p['prenom'] . ' ' . $p['nom']) ?> <?= $p['archive_le'] ? etiquette('archivé', 'archive') : '' ?></h1>
    <p class="sous-titre"><?= e($p['initiales']) ?><?= $p['fonction'] ? ' · ' . e($p['fonction']) : '' ?></p>
  </div>
  <div class="boutons">
    <?php if (!$p['archive_le'] && peut('personnel', 'modifier')): ?><a class="bouton" href="<?= e(url('personne-modifier', ['id' => $id])) ?>">Modifier</a><?php endif; ?>
    <?php if (peut('personnel', 'supprimer')): ?>
      <form method="post"<?= $p['archive_le'] ? '' : ' data-confirmer="Archiver ' . e($p['prenom'] . ' ' . $p['nom']) . ' ? Son accès à Mia sera désactivé. Ses travaux restent à son nom."' ?>><?= champ_csrf() ?><input type="hidden" name="action" value="<?= $p['archive_le'] ? 'desarchiver' : 'archiver' ?>"><button class="bouton<?= $p['archive_le'] ? '' : ' bouton-danger' ?>"><?= $p['archive_le'] ? 'Désarchiver' : 'Archiver' ?></button></form>
    <?php endif; ?>
  </div>
</header>

<nav class="onglets" aria-label="Onglets de la fiche">
  <?php foreach ($onglets as $cle => $l): ?><a class="onglet<?= $onglet === $cle ? ' actif' : '' ?>" href="<?= e(url('personne', ['id' => $id, 'onglet' => $cle])) ?>"><?= e($l) ?></a><?php endforeach; ?>
</nav>

<?php if ($onglet === 'infos'): ?>
<div class="infos">
  <section class="carte infos"><dl>
    <dt>Prénom</dt><dd><?= e($p['prenom']) ?></dd>
    <dt>Nom</dt><dd><?= e($p['nom']) ?></dd>
    <dt>Initiales</dt><dd><?= $info($p['initiales']) ?></dd>
    <dt>Téléphone</dt><dd><?= $p['telephone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $p['telephone'])) . '">' . e($p['telephone']) . '</a>' : $info(null) ?></dd>
    <dt>Fonction</dt><dd><?= $info($p['fonction']) ?></dd>
    <dt>Commentaire</dt><dd><?= $p['commentaire'] ? nl2br(e($p['commentaire'])) : $info(null) ?></dd>
  </dl></section>

  <section class="carte" aria-labelledby="titre-acces">
    <h2 id="titre-acces">Accès à Mia</h2>
    <?php if (!$u): ?>
      <?php if (!$gerer): ?><p class="vide">Pas d'accès. Seul le gérant (ou le bureau, pour un chauffeur) peut en créer un.</p>
      <?php else: ?>
      <form method="post" class="formulaire" novalidate>
        <?= champ_csrf() ?><input type="hidden" name="action" value="creer_acces">
        <p class="aide">Pas encore d'accès. Créez-le, puis donnez l'identifiant et le mot de passe provisoire de vive voix. Mia demandera d'en choisir un nouveau à la première connexion.</p>
        <?= champ('identifiant', 'Identifiant', ['identifiant' => $v['identifiant'] ?? preg_replace('/[^a-z0-9.-]/', '', normaliser($p['prenom']) . '.' . normaliser($p['nom']))], $erreursAcces, ['requis' => true, 'attrs' => 'maxlength="100" autocomplete="off"', 'aide' => 'prénom.nom ou e-mail']) ?>
        <?= champ('mdp', 'Mot de passe provisoire', [], $erreursAcces, ['type' => 'password', 'requis' => true, 'attrs' => 'minlength="8" autocomplete="new-password"', 'aide' => '8 caractères minimum. Il ne sera plus jamais affiché.']) ?>
        <?= champ('role', 'Rôle', ['role' => $v['role'] ?? 'chauffeur'], $erreursAcces, ['type' => 'select', 'requis' => true, 'choix' => est_gerant() ? ROLES : ['chauffeur' => 'Chauffeur']]) ?>
        <div><button class="bouton bouton-jaune">Créer un accès</button></div>
      </form>
      <?php endif; ?>
    <?php else: ?>
      <dl class="infos-dl">
        <dt>Identifiant</dt><dd><?= e($u['identifiant']) ?></dd>
        <dt>Rôle</dt><dd><?= e(ROLES[$u['role']] ?? $u['role']) ?> <?= $u['actif'] ? '' : etiquette('désactivé', 'archive') ?></dd>
        <?php if ($u['role'] === 'chauffeur'): ?>
          <dt>Devis</dt><dd><?= $u['peut_devis'] ? 'peut dicter un devis' : 'non' ?></dd>
          <dt>Planning</dt><dd><?= e(PLANNING_VISIBLE[$u['planning_visible']] ?? '') ?></dd>
        <?php endif; ?>
        <dt>Dernière connexion</dt><dd><?= $u['derniere_connexion'] ? e(date_fr($u['derniere_connexion'])) . ' ' . e(substr($u['derniere_connexion'], 11, 5)) : '<span class="doux">jamais</span>' ?></dd>
        <?php if ($u['doit_changer_mdp']): ?><dt></dt><dd><?= etiquette('mot de passe provisoire') ?></dd><?php endif; ?>
      </dl>
      <h3>Téléphones connectés</h3>
      <?php if (!$appareils): ?><p class="vide">Aucun.</p><?php else: ?>
      <ul class="liste-appareils">
        <?php foreach ($appareils as $a): ?>
          <li><span><?= e(nom_appareil($a['nom'])) ?> <span class="doux">· utilisé le <?= e(date_fr($a['dernier_acces'])) ?></span></span>
            <?php if ($gerer): ?><form method="post" data-confirmer="Déconnecter ce téléphone ? La personne devra se reconnecter."><?= champ_csrf() ?><input type="hidden" name="action" value="deconnecter"><input type="hidden" name="appareil_id" value="<?= (int)$a['id'] ?>"><button class="bouton bouton-petit">Déconnecter</button></form><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($gerer): ?>
        <form method="post" class="ligne-formulaire" novalidate>
          <?= champ_csrf() ?><input type="hidden" name="action" value="nouveau_mdp">
          <?= champ('mdp', 'Nouveau mot de passe provisoire', [], ['mdp' => $erreursAcces['nouveau_mdp'] ?? null], ['id' => 'nouveau_mdp', 'type' => 'password', 'attrs' => 'minlength="8" autocomplete="new-password"', 'aide' => 'Dictez-le à la personne ; Mia lui en fera choisir un autre.']) ?>
          <div><button class="bouton">Nouveau mot de passe</button></div>
        </form>
        <div class="boutons">
          <form method="post"<?= $u['actif'] ? ' data-confirmer="Désactiver l\'accès ? Ses téléphones seront déconnectés."' : '' ?>><?= champ_csrf() ?><input type="hidden" name="action" value="<?= $u['actif'] ? 'desactiver' : 'activer' ?>"><button class="bouton<?= $u['actif'] ? ' bouton-danger' : '' ?>"><?= $u['actif'] ? 'Désactiver l\'accès' : 'Réactiver l\'accès' ?></button></form>
          <?php if (est_gerant()): ?><a class="bouton" href="<?= e(url('utilisateur', ['id' => $u['id']])) ?>">Rôle et droits</a><?php endif; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
<?php elseif ($onglet === 'travaux'): ?><?= rendre('partiels/travaux_fiche', ['travaux' => $travaux]) ?>
<?php elseif ($onglet === 'statistiques'): ?>
  <?= rendre('partiels/statistiques', ['fiche' => 'personne', 'id' => (int)$p['id']]) ?>
<?php elseif (in_array($onglet, ['travaux', 'heures', 'statistiques'], true)): ?>
  <section class="carte"><p class="vide"><?= $onglet === 'heures' ? 'Les relevés d\'heures arrivent avec la fiche 10.' : 'Les statistiques arrivent avec une prochaine fiche.' ?></p></section>
<?php elseif ($onglet === 'notes'): ?><?= rendre('partiels/notes', ['notes' => $notes, 'module' => 'personnel']) ?>
<?php elseif ($onglet === 'fichiers'): ?><?= rendre('partiels/fichiers', ['fichiers' => $fichiers, 'module' => 'personnel']) ?>
<?php elseif ($onglet === 'historique'): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?>
<?php endif; ?>
