<?php
// Liste de choix d'un client avec recherche (dès la première lettre).
// Variables : $nom (nom du champ caché), $libelle, $id_valeur, $texte_valeur, $sauf (id à exclure), $erreur
$idChamp = 'choix_' . $nom;
?>
<div class="champ choix-client<?= !empty($erreur) ? ' champ-erreur' : '' ?>" data-choix-client="<?= e(url('clients-chercher')) ?>" data-sauf="<?= (int)($sauf ?? 0) ?>">
  <label for="<?= e($idChamp) ?>"><?= e($libelle) ?></label>
  <input type="hidden" name="<?= e($nom) ?>" value="<?= e($id_valeur ?? '') ?>">
  <input id="<?= e($idChamp) ?>" type="text" value="<?= e($texte_valeur ?? '') ?>" placeholder="Tapez le nom…" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">
  <ul class="choix-liste" role="listbox" hidden></ul>
  <?php if (!empty($erreur)): ?><p class="message-erreur"><?= e($erreur) ?></p><?php endif; ?>
</div>
