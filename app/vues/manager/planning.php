<?php
$moisFr = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$joursFr = ['', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$couleurs = ['vert' => 'var(--vert)', 'orange' => 'var(--orange)', 'rouge' => 'var(--rouge-clair)', 'gris' => 'var(--gris)'];
$lien = fn(array $p) => url('planning', $p + ['vue' => $vue, 'par' => $par, 'date' => $date]);
$debut = $jours[0]; $fin = end($jours);
$periode = $vue === 'jour'
    ? jour_fr(strtotime($date))
    : 'Semaine du ' . (int)substr($debut, 8, 2) . ' ' . $moisFr[(int)substr($debut, 5, 2)] . ' au ' . (int)substr($fin, 8, 2) . ' ' . $moisFr[(int)substr($fin, 5, 2)];
?>
<header class="entete">
  <div><p class="date-du-jour"><?= e($periode) ?></p><h1>Planning</h1></div>
  <div class="entete-actions">
    <nav class="filtres" aria-label="Période">
      <a class="filtre<?= $vue === 'jour' ? ' actif' : '' ?>" href="<?= e($lien(['vue' => 'jour'])) ?>">Jour</a>
      <a class="filtre<?= $vue === 'semaine' ? ' actif' : '' ?>" href="<?= e($lien(['vue' => 'semaine'])) ?>">Semaine</a>
      <a class="filtre" href="<?= e($lien(['date' => $prec])) ?>" aria-label="Période précédente">‹</a>
      <a class="filtre" href="<?= e($lien(['date' => date('Y-m-d')])) ?>">Aujourd'hui</a>
      <a class="filtre" href="<?= e($lien(['date' => $suiv])) ?>" aria-label="Période suivante">›</a>
    </nav>
    <nav class="filtres" aria-label="Lignes">
      <a class="filtre<?= $par === 'ouvrier' ? ' actif' : '' ?>" href="<?= e($lien(['par' => 'ouvrier'])) ?>">Par ouvrier</a>
      <a class="filtre<?= $par === 'tracteur' ? ' actif' : '' ?>" href="<?= e($lien(['par' => 'tracteur'])) ?>">Par tracteur</a>
    </nav>
    <?php if ($peutAjouter): ?><a class="bouton bouton-jaune" href="<?= e(url('chantier', ['date' => $date])) ?>">Nouveau chantier</a><?php endif; ?>
  </div>
</header>
<?php if (!empty($commandes)): ?>
<section class="carte">
  <h2>Commandes à planifier <span class="badge"><?= count($commandes) ?></span></h2>
  <div class="tableau-boite"><table class="tableau">
    <thead><tr><th>Client</th><th>Travail souhaité</th><th>Période</th><th class="nombre">Hectares</th><th>Remarque</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($commandes as $co): ?>
      <tr>
        <td><a href="<?= e(url('client', ['id' => $co['client_id']])) ?>"><?= e($co['client_nom']) ?></a></td>
        <td><?= e($co['outil_nom'] ?? ('Autre : ' . $co['texte'])) ?></td>
        <td><?= e(date_fr($co['periode_du'])) ?> au <?= e(date_fr($co['periode_au'])) ?></td>
        <td class="nombre"><?= $co['ha'] > 0 ? e(nombre_fr($co['ha'])) : '' ?></td>
        <td><?= e((string)$co['remarque']) ?></td>
        <td class="boutons">
          <?php if ($peutAjouter): ?><a class="bouton bouton-petit bouton-jaune" href="<?= e(url('chantier', ['commande_id' => $co['id']])) ?>">Planifier</a>
          <details class="menu-plus"><summary class="bouton bouton-petit">Refuser</summary><div class="menu-plus-contenu">
            <form method="post" action="<?= e(url('commande-refuser')) ?>" class="formulaire"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$co['id'] ?>">
              <label for="refus-<?= (int)$co['id'] ?>">Message pour le client</label><input id="refus-<?= (int)$co['id'] ?>" name="message" maxlength="500" required placeholder="Pas possible cette semaine, rappelez-nous…">
              <button class="bouton bouton-danger">Refuser la commande</button></form></div></details><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<div class="planning-boite">
<table class="planning<?= $vue === 'jour' ? ' planning-jour' : '' ?>" data-planning data-par="<?= e($par) ?>" data-deplacer="<?= $peutModifier ? e(url('planning-deplacer')) : '' ?>">
  <thead>
    <tr><th class="planning-coin"><?= $par === 'tracteur' ? 'Tracteur' : 'Ouvrier' ?></th>
      <?php foreach ($jours as $i => $j): ?>
        <th class="<?= $j === date('Y-m-d') ? 'planning-aujourdhui' : '' ?>"><a href="<?= e($lien(['vue' => 'jour', 'date' => $j])) ?>"><?= e($joursFr[(int)date('N', strtotime($j))] . ' ' . date('d/m', strtotime($j))) ?></a>
          <span class="planning-charge" style="color:<?= $couleurs[$charges[$i]['couleur']] ?>" title="<?= e(nombre_fr($charges[$i]['heures'], 1)) ?> h prévues pour <?= e(nombre_fr($charges[$i]['dispo'], 1)) ?> h disponibles"><?= $charges[$i]['heures'] > 0 ? (int)$charges[$i]['pct'] . ' %' : '' ?></span></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
  <?php if (!$lignes): ?><tr><td colspan="<?= count($jours) + 1 ?>" class="vide"><?= $par === 'tracteur' ? 'Aucun tracteur.' : 'Aucun chauffeur actif : créez un accès Chauffeur dans Personnel.' ?></td></tr><?php endif; ?>
  <?php foreach ($lignes as $l): ?>
    <tr>
      <th class="planning-nom"><span class="pastille" style="background:<?= e($l['couleur'] ?: '#B9BAB3') ?>"></span><?= e($l['nom']) ?><?= $l['atelier'] ? ' ' . etiquette('atelier', 'orange') : '' ?></th>
      <?php foreach ($jours as $j): ?>
        <td class="planning-case<?= $j === date('Y-m-d') ? ' planning-aujourdhui' : '' ?>" data-date="<?= e($j) ?>" data-ligne="<?= (int)$l['id'] ?>"
          <?php if ($peutAjouter): ?>data-nouveau="<?= e(url('chantier', ['date' => $j] + ($par === 'tracteur' ? ($l['id'] ? ['tracteur_id' => $l['id']] : []) : ['ouvrier_id' => $l['id']]))) ?>"<?php endif; ?>>
          <?php foreach ($cases[$l['id']][$j] ?? [] as $c):
            $alerte = $conflits[(int)$c['id']] ?? null;
            if ($c['tracteur_id'] && $c['tracteur_etat'] === 'atelier') $alerte = trim(($alerte ? $alerte . ' ; ' : '') . 'le ' . $c['tracteur_nom'] . ' est à l\'atelier');
            $bouge = $peutModifier && $c['statut'] === 'prevu'; ?>
            <a class="chantier<?= $alerte ? ' chantier-alerte' : '' ?><?= $c['statut'] === 'fait' ? ' chantier-fait' : '' ?>" href="<?= e(url('chantier', ['id' => $c['id']])) ?>"
               data-id="<?= (int)$c['id'] ?>"<?= $bouge ? ' draggable="true"' : '' ?> style="border-left-color:<?= e($c['ouvrier_couleur'] ?: '#B9BAB3') ?>"<?= $alerte ? ' title="' . e($alerte) . '"' : '' ?>>
              <span class="chantier-heure"><?= e(substr($c['debut_prevu'], 0, 5) . '–' . substr($c['fin_prevue'], 0, 5)) ?><?= $c['statut'] === 'fait' ? ' · fait ✓' : '' ?></span>
              <strong><?= e($c['client_nom']) ?></strong>
              <span><?= e($c['outil_nom']) ?></span>
              <span class="doux"><?= e($par === 'tracteur' ? $c['ouvrier_prenom'] : ($c['tracteur_nom'] ?? 'sans tracteur')) ?></span>
              <?php if ($alerte): ?><span class="chantier-avert">⚠ <?= e($alerte) ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </td>
      <?php endforeach; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="aide">Cliquez dans une case vide pour planifier. Glissez un chantier vers un autre jour ou une autre ligne pour le déplacer, ou ouvrez-le pour changer ses champs. Bord orange : même ouvrier ou même tracteur aux mêmes heures, ou tracteur à l'atelier.</p>
