<?php require_once MIA_RACINE . '/app/lib/personnel.php'; ?>
<header class="entete"><h1>Paramètres</h1></header>
<?= sous_menu_parametres('parametres') ?>
<section class="compteurs">
  <?php if (table_existe('types_cultures')): ?><a class="compteur" href="<?= e(url('parametres-cultures')) ?>"><p>Listes</p><strong style="font-size:24px">Types de cultures</strong></a><?php endif; ?>
  <?php if (table_existe('produits_categories')): ?><a class="compteur" href="<?= e(url('produits-categories')) ?>"><p>Listes</p><strong style="font-size:24px">Catégories de produits</strong></a><?php endif; ?>
  <?php if (table_existe('releves_types')): ?><a class="compteur" href="<?= e(url('parametres-releves')) ?>"><p>Listes</p><strong style="font-size:24px">Types de relevé d'heures</strong></a><?php endif; ?>
  <?php if (table_existe('citernes')): ?><a class="compteur" href="<?= e(url('parametres-entretiens')) ?>"><p>Matériel</p><strong style="font-size:24px">Entretiens et citernes</strong></a><?php endif; ?>
  <?php if (est_gerant()): ?><a class="compteur" href="<?= e(url('utilisateurs')) ?>"><p>Accès</p><strong style="font-size:24px">Utilisateurs et droits</strong></a><?php endif; ?>
  <a class="compteur" href="<?= e(url('droits-mia')) ?>"><p>Mobile</p><strong style="font-size:24px">Droits de Mia</strong></a>
  <a class="compteur" href="<?= e(url('parametres-accueil')) ?>"><p>Planning</p><strong style="font-size:24px">Heures et seuils de charge</strong></a>
  <?php if (table_existe('commandes')): ?><a class="compteur" href="<?= e(url('parametres-acces-client')) ?>"><p>Clients</p><strong style="font-size:24px">Accès client</strong></a><?php endif; ?>
  <?php if (table_existe('factures')): ?><a class="compteur" href="<?= e(url('parametres-facturation')) ?>"><p>Facturation</p><strong style="font-size:24px">Échéance, suppléments, entreprise</strong></a><?php endif; ?>
  <?php if (est_gerant() && table_existe('imports')): ?><a class="compteur" href="<?= e(url('import-lea')) ?>"><p>Reprise</p><strong style="font-size:24px">Import LÉA</strong></a><?php endif; ?>
  <?php if (table_existe('ia_appels')): ?><a class="compteur" href="<?= e(url('parametres-ia')) ?>"><p>Mia</p><strong style="font-size:24px">Consignes et coût de l'IA</strong></a><?php endif; ?>
</section>
