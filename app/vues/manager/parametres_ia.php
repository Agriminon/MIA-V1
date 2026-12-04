<?php $modif = peut('parametres', 'modifier'); $usages = ['dictee' => 'Dictée', 'discussion' => 'Discussion', 'controle' => 'Contrôle']; ?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Mia et l'IA</h1></div></header>
<div class="infos">
<section class="carte">
  <h2>État</h2>
  <?php if ($branche): ?>
    <p><?= etiquette('branchée', 'ok') ?> Mia utilise l'IA (modèle <?= e($modele) ?>) pour comprendre les dictées et répondre aux questions.</p>
  <?php else: ?>
    <p><?= etiquette('mots-clés seulement', 'nouveau') ?> Aucune clé d'IA n'est installée sur le serveur. Mia comprend déjà les noms, surnoms, nombres et heures. Pour les phrases plus libres, il faut une clé de l'API Claude, à mettre dans le fichier de configuration du serveur (jamais dans MIA ni par message).</p>
  <?php endif; ?>
  <p class="aide">Sur deux semaines, <?= $dictees['total'] ?> travail(s) dicté(s), dont <?= $dictees['corriges'] ?> corrigé(s) au bureau.</p>
</section>
<form method="post" class="carte formulaire">
  <?= champ_csrf() ?>
  <h2>Consignes pour Mia</h2>
  <p class="aide">Vocabulaire de l'entreprise, règles de facturation… Mia les lit à chaque dictée et chaque question. Exemple : « Le Puma, c'est la Herse rotative 4 m. Le déchaumage chez Dubois se facture à l'heure. »</p>
  <div class="champ"><label for="consignes">Consignes</label><textarea id="consignes" name="consignes" rows="8" maxlength="5000"<?= $modif ? '' : ' disabled' ?>><?= e($consignes) ?></textarea></div>
  <p class="aide">Ne mettez ici ni adresse, ni téléphone, ni mot de passe.</p>
  <?php if ($modif): ?><div class="boutons"><button class="bouton bouton-jaune">Enregistrer</button></div><?php endif; ?>
</form>
<section class="carte">
  <h2>Coût de l'IA</h2>
  <?php if (!$couts): ?><p class="vide">Aucun appel à l'IA pour l'instant.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau"><thead><tr><th>Mois</th><th>Usage</th><th class="nombre">Appels</th><th class="nombre">Échecs</th><th class="nombre">Coût estimé</th></tr></thead><tbody>
  <?php foreach ($couts as $c): ?>
    <tr><td><?= e($c['mois']) ?></td><td><?= e($usages[$c['usage_ia']] ?? $c['usage_ia']) ?></td><td class="nombre"><?= (int)$c['appels'] ?></td><td class="nombre"><?= (int)$c['erreurs'] ?: '' ?></td><td class="nombre"><?= e(nombre_fr($c['cout'], 2)) ?> $</td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <p class="aide">Estimation en dollars, d'après le nombre de mots envoyés et reçus. La facture réelle est chez le fournisseur.</p>
  <?php endif; ?>
</section>
<section class="carte">
  <h2>Ce que Mia a appris</h2>
  <?php if (!$corrections): ?><p class="vide">Pas encore de correction. Quand le bureau corrige un champ dicté, Mia garde l'exemple pour la suite.</p><?php else: ?>
  <ul class="liste-surveiller">
  <?php foreach ($corrections as $c): ?>
    <li>« <?= e(mb_strimwidth($c['texte'], 0, 120, '…')) ?> » : <?= e($c['champ']) ?> compris <strong><?= e($c['valeur_comprise']) ?></strong>, corrigé en <strong><?= e($c['valeur_corrigee']) ?></strong> <span class="doux">(<?= e(date_fr($c['corrige_le'])) ?>)</span></li>
  <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
</div>
