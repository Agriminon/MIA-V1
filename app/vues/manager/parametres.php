<header class="entete"><h1>Paramètres</h1></header>
<section class="compteurs">
  <?php if (table_existe('types_cultures')): ?><a class="compteur" href="<?= e(url('parametres-cultures')) ?>"><p>Listes</p><strong style="font-size:24px">Types de cultures</strong></a><?php endif; ?>
</section>
<p class="aide">Les autres réglages (utilisateurs et droits, tracteurs, outils, prix…) arrivent avec leurs fiches.</p>
