<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#2B2C28">
<title><?= e($titre ?? 'MIA') ?> · MIA</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('mia.css')) ?>">
</head>
<body class="simple">
<div class="bande-rouge"></div>
<?= $contenu ?>
</body>
</html>
