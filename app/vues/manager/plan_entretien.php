<?php require_once MIA_RACINE . '/app/lib/entretiens.php'; $produitsChoisis = array_map('intval', (array)($v['produits'] ?? [])); ?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e($retour) ?>">‹ <?= e($materiel_nom) ?></a></p>
    <h1><?= $plan ? e($plan['type_nom'] . ' · ' . $materiel_nom) : "Ajouter au plan d'entretien" ?></h1>
    <p class="sous-titre"><?= e(MATERIEL_TYPES[$mat[0]] . ' ' . $materiel_nom) ?><?= $mat[0] === 'outil' ? ' · un outil n\'a pas de compteur : ses heures sont celles de ses travaux' : '' ?></p>
  </div>
  <?php if ($plan && peut('entretiens', 'supprimer')): ?>
  <div class="boutons"><form method="post"<?= $plan['archive_le'] ? '' : ' data-confirmer="Retirer cette ligne du plan ? Les entretiens déjà faits restent."' ?>><?= champ_csrf() ?>
    <button class="bouton<?= $plan['archive_le'] ? '' : ' bouton-danger' ?>" name="action" value="<?= $plan['archive_le'] ? 'desarchiver' : 'archiver' ?>"><?= $plan['archive_le'] ? 'Remettre dans le plan' : 'Retirer du plan' ?></button></form></div>
  <?php endif; ?>
</header>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?><input type="hidden" name="action" value="enregistrer">
  <div class="grille-champs">
    <div class="champ"><label for="type_id">Entretien <span class="requis">*</span></label>
      <select id="type_id" name="type_id" required><option value="">Choisir…</option>
        <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (int)($v['type_id'] ?? 0) === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nom']) ?></option><?php endforeach; ?></select></div>
    <div class="champ"><label for="tous_les_h">Toutes les … heures</label><input id="tous_les_h" name="tous_les_h" inputmode="numeric" placeholder="500" value="<?= e((string)($v['tous_les_h'] ?? '')) ?>"></div>
    <div class="champ"><label for="tous_les_jours">Ou tous les … jours</label><input id="tous_les_jours" name="tous_les_jours" inputmode="numeric" placeholder="365" value="<?= e((string)($v['tous_les_jours'] ?? '')) ?>"><p class="aide">Les deux : le premier atteint compte.</p></div>
    <div class="champ"><label for="prevenir_h">Prévenir … heures avant</label><input id="prevenir_h" name="prevenir_h" inputmode="numeric" value="<?= e((string)($v['prevenir_h'] ?? 50)) ?>"></div>
    <div class="champ"><label for="prevenir_jours">Prévenir … jours avant</label><input id="prevenir_jours" name="prevenir_jours" inputmode="numeric" value="<?= e((string)($v['prevenir_jours'] ?? 7)) ?>"></div>
  </div>
  <h2>Dernière fois qu'il a été fait (avant MIA)</h2>
  <p class="aide">Point de départ du calcul. Dès qu'un entretien de ce type est validé dans MIA, c'est lui qui compte.</p>
  <div class="grille-champs">
    <div class="champ"><label for="depart_date">Date</label><input id="depart_date" type="date" name="depart_date" max="<?= date('Y-m-d') ?>" value="<?= e((string)($v['depart_date'] ?? date('Y-m-d'))) ?>"></div>
    <?php if ($mat[0] === 'tracteur'): ?><div class="champ"><label for="depart_compteur">Compteur (h)</label><input id="depart_compteur" name="depart_compteur" inputmode="decimal" value="<?= isset($v['depart_compteur']) && $v['depart_compteur'] !== null && $v['depart_compteur'] !== '' ? e(is_numeric($v['depart_compteur']) ? nombre_fr($v['depart_compteur'], 1) : $v['depart_compteur']) : '' ?>"></div><?php endif; ?>
  </div>
  <h2>Produits habituels</h2>
  <p class="aide">Ils seront déjà cochés sur le téléphone quand le chauffeur encode cet entretien.</p>
  <div class="cases-colonnes">
    <?php $cat = null; foreach ($tous_produits as $p): if ($cat !== $p['categorie']): $cat = $p['categorie']; ?><p class="doux" style="margin:8px 0 2px"><?= e($cat) ?></p><?php endif; ?>
      <label class="case"><input type="checkbox" name="produits[]" value="<?= (int)$p['id'] ?>"<?= in_array((int)$p['id'], $produitsChoisis, true) ? ' checked' : '' ?>> <?= e($p['nom']) ?></label>
    <?php endforeach; ?>
  </div>
  <div class="boutons" style="margin-top:16px"><button class="bouton bouton-jaune">Enregistrer</button><a class="bouton" href="<?= e($retour) ?>">Annuler</a></div>
</form>
