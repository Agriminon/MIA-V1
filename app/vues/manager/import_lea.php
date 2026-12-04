<?php
$nb = fn($v) => $v === null ? '–' : nombre_fr($v, 0);
$eur = fn($v) => $v === null ? '–' : nombre_fr($v, 2) . ' €';
?>
<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('parametres')) ?>">‹ Paramètres</a></p><h1>Import LÉA</h1></div></header>

<section class="carte">
  <h2>Dernier import</h2>
  <?php if ($dernier): ?>
    <p>N° <?= (int)$dernier['id'] ?>, le <?= e(date_fr($dernier['debut'])) ?> à <?= e(substr($dernier['debut'], 11, 5)) ?>,
      <?= $dernier['par'] !== '' ? 'lancé par ' . e($dernier['par']) : 'lancé par le script du serveur' ?>.
      <?= $dernier['statut'] === 'termine' ? etiquette('terminé', 'ok') : ($dernier['statut'] === 'erreur' ? etiquette('erreur', 'alerte') . ' ' . e($resume['erreur'] ?? '') : etiquette('en cours', 'nouveau')) ?></p>
  <?php else: ?>
    <p>Aucun import pour l'instant.</p>
  <?php endif; ?>
  <p class="aide">Déposez les fichiers CSV exportés de LÉA dans le dossier <code>fichiers/import_lea</code> du serveur (par FTP), puis lancez l'import.
    Ces fichiers contiennent de vraies données : ils restent sur le serveur, jamais dans le dépôt de code ni envoyés à une IA.
    On peut relancer l'import autant de fois que nécessaire : rien n'est mis en double. En production, faites d'abord une sauvegarde complète de la base.</p>
  <p class="aide">Fichiers trouvés : <?= $fichiers ? e(implode(', ', $fichiers)) : 'aucun' ?>.</p>
  <form method="post" onsubmit="return confirm('Lancer l\'import LÉA ? Cela peut prendre plusieurs minutes.')">
    <?= champ_csrf() ?>
    <button class="bouton bouton-jaune" name="action" value="lancer"<?= $fichiers ? '' : ' disabled' ?>>Lancer l'import</button>
  </form>
</section>

<section class="carte">
  <h2>Tableau de contrôle</h2>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Type</th><th class="nombre">Dans LÉA</th><th class="nombre">Ajoutés</th><th class="nombre">Mis à jour</th><th class="nombre">Refusés</th><th class="nombre">Dans Mia</th><th class="nombre">Écart</th></tr></thead>
    <tbody>
    <?php foreach ($controle as $r): ?>
      <tr><td><?= e($r['libelle']) ?> <span class="aide"><?= e($r['fichier']) ?></span></td>
        <td class="nombre"><?= $nb($r['lea']) ?></td><td class="nombre"><?= $nb($r['ajoutes']) ?></td><td class="nombre"><?= $nb($r['modifies']) ?></td>
        <td class="nombre"><?= $nb($r['refuses']) ?></td><td class="nombre"><?= $nb($r['mia']) ?></td>
        <td class="nombre"><?= $r['ecart'] === null ? '–' : ($r['ecart'] === 0 ? etiquette('0', 'ok') : etiquette((string)$r['ecart'], 'alerte')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="aide">Dans LÉA = lignes du fichier au dernier import. Un écart doit être expliqué (lignes refusées ci-dessous, clients fusionnés…) avant d'arrêter LÉA.</p>
</section>

<section class="carte">
  <h2>Total facturé par année (hors TVA)</h2>
  <?php if (!$annees): ?><p>Pas encore de factures importées.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Année</th><th class="nombre">LÉA</th><th class="nombre">Mia</th><th class="nombre">Écart</th></tr></thead>
    <tbody>
    <?php foreach ($annees as $a): $ecart = ($a['lea'] === null || $a['mia'] === null) ? null : round($a['lea'] - $a['mia'], 2); ?>
      <tr><td><?= e($a['annee']) ?></td><td class="nombre"><?= $eur($a['lea']) ?></td><td class="nombre"><?= $eur($a['mia']) ?></td>
        <td class="nombre"><?= $ecart === null ? '–' : (abs($ecart) < 0.01 ? etiquette('0', 'ok') : etiquette(nombre_fr($ecart, 2) . ' €', 'alerte')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="carte">
  <h2>Rapprochements à accepter ou refuser (<?= count($proposes) ?>)</h2>
  <?php if (!$proposes): ?><p>Rien à relire.</p><?php endif; ?>
  <?php foreach ($proposes as $c): ?>
    <form method="post" class="ligne-action" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:8px 0;border-bottom:1px solid var(--bordure, #ddd)">
      <?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <?php if ($c['type'] === 'unite'): ?>
        <span>Unité LÉA « <strong><?= e($c['valeur_lea']) ?></strong> » =</span>
        <select name="unite" aria-label="Unité Mia"><option value="">choisir…</option><?php foreach ($unites as $u): ?><option><?= e($u) ?></option><?php endforeach; ?></select>
      <?php else: ?>
        <span><?= $c['type'] === 'client' ? 'Client' : 'Outil' ?> « <strong><?= e($c['valeur_lea']) ?></strong> » fusionné avec « <strong><?= e($c['valeur_mia']) ?></strong> »</span>
      <?php endif; ?>
      <button class="bouton bouton-jaune" name="action" value="accepter">Accepter</button>
      <button class="bouton" name="action" value="refuser">Refuser</button>
    </form>
  <?php endforeach; ?>
  <p class="aide">Les noms qui ne diffèrent que par les espaces, accents ou majuscules sont proposés ici, jamais fusionnés sans votre accord.
    Une unité acceptée sert au prochain import : relancez-le pour reprendre les lignes refusées.</p>
  <?php if ($faits): ?>
    <details><summary>Déjà décidés (<?= count($faits) ?>)</summary><ul>
      <?php foreach ($faits as $c): ?><li><?= e($c['type']) ?> « <?= e($c['valeur_lea']) ?> » → « <?= e((string)$c['valeur_mia']) ?> » : <?= $c['statut'] === 'accepte' ? 'accepté' : 'refusé' ?>, le <?= e(date_fr($c['accepte_le'])) ?></li><?php endforeach; ?>
    </ul></details>
  <?php endif; ?>
</section>

<section class="carte">
  <h2>Lignes refusées ou remarques (<?= $nbRejets ?>)</h2>
  <?php if (!$rejets): ?><p>Aucune.</p><?php else: ?>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Fichier</th><th>Id LÉA</th><th>Raison</th></tr></thead>
    <tbody><?php foreach ($rejets as $r): ?><tr><td><?= e($r['table_nom']) ?></td><td><?= e((string)$r['id_lea']) ?></td><td><?= e($r['raison']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php if ($nbRejets > count($rejets)): ?><p class="aide">Seules les <?= count($rejets) ?> premières sont affichées.</p><?php endif; ?>
  <?php endif; ?>
</section>

<section class="carte">
  <h2>Format des fichiers</h2>
  <p class="aide">CSV en UTF-8, séparateur « ; », première ligne = noms des colonnes. Chaque fichier est facultatif. Les colonnes en gras sont obligatoires.</p>
  <ul>
  <?php foreach (IMPORT_LEA_FICHIERS as $f => [$t, $lib, $obl, $poss]): ?>
    <li><code><?= e($f) ?></code> : <strong><?= e(implode(', ', $obl)) ?></strong><?= $poss ? ', ' . e(implode(', ', $poss)) : '' ?></li>
  <?php endforeach; ?>
  </ul>
  <p class="aide">Les liens entre fichiers se font par l'identifiant LÉA (client_id_lea, parcelles_id_lea séparés par des virgules…). Contour d'une parcelle : GeoJSON, ou points « lat lon | lat lon | … ».</p>
</section>
