<?php $u = moi(); ?>
<div id="appli" class="mobile-ecran"
     data-base="<?= e(url()) ?>"
     data-utilisateur="<?= (int)$u['id'] ?>"
     data-prenom="<?= e($u['prenom']) ?>"
     data-devis="<?= $u['peut_devis'] ? '1' : '0' ?>"
     data-deconnexion="<?= e(url('deconnexion')) ?>"
     data-sw="<?= e(rtrim((string)config('url_base', ''), '/') . '/sw.js') ?>">
  <header class="mobile-entete">
    <p class="mobile-bonjour">Bonjour <?= e($u['prenom']) ?></p>
    <p class="date-du-jour"><?= e(jour_fr()) ?></p>
  </header>
  <p class="mobile-aide">Chargement…</p>
  <noscript><p class="mobile-aide">MIA Mobile a besoin de JavaScript.</p></noscript>
</div>
<form method="post" action="<?= e(url('deconnexion')) ?>" id="form-deconnexion" hidden><?= champ_csrf() ?></form>
<script src="<?= e(asset('mobile.js')) ?>"></script>
