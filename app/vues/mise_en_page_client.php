<?php
// Fiche 18 : mise en page de l'espace client (simple, lisible sur téléphone).
require_once MIA_RACINE . '/app/lib/acces_client.php';
$u = moi(); $f = flash(); $actif = $onglet_client ?? '';
$onglets = array_filter(['travaux' => client_peut('travaux') || client_peut('travaux_prevus') ? 'Mes travaux' : null,
    'factures' => client_peut('factures') || client_peut('fichiers') ? 'Mes factures' : null, 'parcelles' => client_peut('parcelles') ? 'Mes parcelles' : null,
    'commander' => client_peut('commander') ? 'Commander' : null, 'infos' => client_peut('infos') ? 'Mes infos' : null]);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#2B2C28">
<meta name="csrf" content="<?= e(jeton_csrf()) ?>">
<title><?= e($titre ?? 'Mon espace') ?> · Agri Minon</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('mia.css')) ?>">
</head>
<body class="espace-client">
<div class="bande-rouge"></div>
<header class="ec-entete">
  <div class="ec-marque">AGRI <span>MINON</span></div>
  <div class="ec-qui"><?= e($u['prenom'] ?? '') ?>
    <form method="post" action="<?= e(url('deconnexion')) ?>"><?= champ_csrf() ?><button class="lien-bouton">Se déconnecter</button></form></div>
</header>
<nav class="ec-onglets" aria-label="Mon espace">
  <?php foreach ($onglets as $k => $t): ?><a class="<?= $actif === $k ? 'actif' : '' ?>" href="<?= e(url('espace', ['onglet' => $k])) ?>"><?= e($t) ?></a><?php endforeach; ?>
</nav>
<main class="ec-contenu">
  <?php if ($f): ?><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['texte']) ?></div><?php endif; ?>
  <?= $contenu ?>
</main>
<script src="<?= e(asset('mia.js')) ?>"></script>
</body>
</html>
