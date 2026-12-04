<?php $u = moi(); $actif = $menu_actif ?? ''; $f = flash(); ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? 'MIA') ?> · MIA Manager</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('mia.css')) ?>">
<meta name="csrf" content="<?= e(jeton_csrf()) ?>">
</head>
<body class="manager">
<div class="bande-rouge"></div>
<div class="cadre">
  <nav class="menu" aria-label="Menu principal">
    <a class="logo" href="<?= e(url('accueil')) ?>"><span class="jaune">AGRI</span> MINON<br><small>MIA MANAGER</small></a>
    <?php foreach (menu_manager() as $m): ?>
      <?php if (!empty($m['bientot'])): ?>
        <span class="menu-lien menu-inactif"><?= e($m['titre']) ?> <small>bientôt</small></span>
      <?php else: ?>
        <a class="menu-lien<?= $actif === $m['cle'] ? ' actif' : '' ?>" href="<?= e(url($m['page'])) ?>">
          <?= e($m['titre']) ?>
          <?php if (!empty($m['badge'])): ?><span class="badge"><?= (int)$m['badge'] ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
    <div class="espace"></div>
    <a class="menu-lien menu-discret<?= $actif === 'parametres' ? ' actif' : '' ?>" href="<?= e(url('parametres')) ?>">Paramètres</a>
    <a class="menu-lien menu-discret" href="<?= e(url('mobile')) ?>">Ouvrir MIA Mobile</a>
    <form method="post" action="<?= e(url('deconnexion')) ?>"><?= champ_csrf() ?><button class="menu-lien menu-discret lien-bouton">Se déconnecter (<?= e($u['prenom'] ?? '') ?>)</button></form>
  </nav>
  <main class="contenu">
    <?php if ($f): ?><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['texte']) ?></div><?php endif; ?>
    <?= $contenu ?>
  </main>
</div>
<script src="<?= e(asset('mia.js')) ?>"></script>
</body>
</html>
