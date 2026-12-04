<?php $u = moi(); $f = flash(); ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#2B2C28">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="manifest" href="<?= e(rtrim((string)config('url_base', ''), '/') . '/manifest.webmanifest') ?>">
<link rel="icon" href="<?= e(asset('icone.svg')) ?>">
<title><?= e($titre ?? 'MIA') ?> · MIA Mobile</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('mia.css')) ?>">
<meta name="csrf" content="<?= e(jeton_csrf()) ?>">
</head>
<body class="mobile">
<div class="bande-rouge"></div>
<?php if ($f): ?><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['texte']) ?></div><?php endif; ?>
<?= $contenu ?>
<script src="<?= e(asset('mia.js')) ?>"></script>
</body>
</html>
