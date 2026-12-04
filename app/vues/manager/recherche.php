<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('accueil')) ?>">‹ Accueil</a></p><h1>Recherche : « <?= e($q) ?> »</h1></div></header>
<?php $groupes = ['clients' => 'Clients', 'parcelles' => 'Parcelles', 'travaux' => 'Travaux']; $rien = true; ?>
<div class="infos">
<?php foreach ($groupes as $k => $titre): if (!$res[$k]) continue; $rien = false; ?>
  <section class="carte"><h2><?= e($titre) ?></h2>
    <ul class="liste-surveiller"><?php foreach ($res[$k] as $r): ?><li><a href="<?= e($r['url']) ?>"><strong><?= e($r['titre']) ?></strong></a> <span class="doux"><?= e($r['detail']) ?></span></li><?php endforeach; ?></ul>
  </section>
<?php endforeach; ?>
<?php if ($rien): ?><section class="carte"><p class="vide"><?= mb_strlen(trim($q)) < 2 ? 'Tapez au moins 2 lettres.' : 'Rien trouvé.' ?></p></section><?php endif; ?>
</div>
