<?php require_once MIA_RACINE . '/app/lib/tracteurs.php'; $id = (int)$t['id']; $info = fn($v) => $v !== null && $v !== '' ? e($v) : '<span class="doux">—</span>'; ?>
<header class="fiche-entete">
  <div>
    <p class="date-du-jour"><a href="<?= e(url('tracteurs')) ?>">‹ Tracteurs</a></p>
    <h1><?= e($t['nom']) ?> <?= $t['archive_le'] ? etiquette('archivé', 'archive') : '' ?></h1>
    <p class="sous-titre"><?= e(trim(($t['marque_nom'] ?? '') . ' ' . ($t['modele'] ?? ''))) ?> · <?= pastille_etat($t['etat']) ?><?= $t['compteur_h'] !== null ? ' · ' . e(nombre_fr($t['compteur_h'], 0)) . ' h' : '' ?></p>
  </div>
  <div class="boutons">
    <?php if (!$t['archive_le'] && peut('tracteurs', 'modifier')): ?>
      <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="etat"><button class="bouton bouton-jaune"><?= $t['etat'] === 'atelier' ? 'Remettre en service' : "Mettre à l'atelier" ?></button></form>
      <a class="bouton" href="<?= e(url('tracteur-modifier', ['id' => $id])) ?>">Modifier</a>
    <?php endif; ?>
    <?php if (peut('tracteurs', 'supprimer')): ?>
      <?php if (!$t['archive_le']): ?>
        <form method="post" data-confirmer="Archiver <?= e($t['nom']) ?> ? Il disparaîtra du mobile. Son historique reste."><?= champ_csrf() ?><input type="hidden" name="action" value="archiver"><button class="bouton bouton-danger">Archiver</button></form>
      <?php else: ?>
        <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="desarchiver"><button class="bouton">Désarchiver</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</header>
<nav class="onglets" aria-label="Onglets de la fiche">
  <?php foreach ($onglets as $cle => $l): ?><a class="onglet<?= $onglet === $cle ? ' actif' : '' ?>" href="<?= e(url('tracteur', ['id' => $id, 'onglet' => $cle])) ?>"><?= e($l) ?></a><?php endforeach; ?>
</nav>
<?php if ($onglet === 'infos'): ?>
<div class="infos">
  <section class="carte"><h2>Tracteur</h2><dl>
    <dt>Nom</dt><dd><?= e($t['nom']) ?></dd>
    <dt>Genre</dt><dd><?= e(GENRES_TRACTEUR[$t['genre']]) ?></dd>
    <dt>Marque</dt><dd><?= $info($t['marque_nom']) ?></dd>
    <dt>Modèle</dt><dd><?= $info($t['modele']) ?></dd>
    <dt>Année</dt><dd><?= $info($t['annee']) ?></dd>
    <dt>Compteur</dt><dd><?= $t['compteur_h'] !== null ? e(nombre_fr($t['compteur_h'], 1)) . ' h' : $info(null) ?></dd>
    <dt>Commentaire</dt><dd><?= $t['commentaire'] ? nl2br(e($t['commentaire'])) : $info(null) ?></dd>
  </dl></section>
  <section class="carte"><h2>Organisation</h2><dl>
    <dt>Heures dispo par jour</dt><dd><?= $t['heures_dispo_jour'] !== null ? e(nombre_fr($t['heures_dispo_jour'], 1)) . ' h' : $info(null) ?></dd>
    <dt>Outil habituel</dt><dd><?= $t['outil_habituel_id'] && $t['outil_habituel_nom'] ? '<a href="' . e(url('outil', ['id' => $t['outil_habituel_id']])) . '">' . e($t['outil_habituel_nom']) . '</a>' : $info(null) ?></dd>
    <dt>Surnoms</dt><dd><?= $t['surnoms'] ? nl2br(e($t['surnoms'])) : $info(null) ?></dd>
    <dt>Boîtier connecté</dt><dd><?= $info($t['boitier_id']) ?></dd>
    <?php if (isset($prixSpeciaux)): ?>
    <dt>Prix spécial sur</dt><dd><?php if (!$prixSpeciaux): ?><span class="doux">aucun outil</span><?php else: foreach ($prixSpeciaux as $o): ?><a href="<?= e(url('outil', ['id' => $o['id'], 'onglet' => 'prix'])) ?>"><?= e($o['nom']) ?></a><br><?php endforeach; endif; ?></dd>
    <?php endif; ?>
  </dl></section>
</div>
<?php elseif ($onglet === 'travaux'): ?><?= rendre('partiels/travaux_fiche', ['travaux' => $travaux]) ?>
<?php elseif ($onglet === 'entretiens' && isset($entretiensMateriel)): ?><?= $entretiensMateriel ? rendre('partiels/entretiens_materiel', $entretiensMateriel) : '<section class="carte"><p class="vide">Vous n\'avez pas accès aux entretiens.</p></section>' ?>
<?php elseif ($onglet === 'statistiques'): ?>
  <?= rendre('partiels/statistiques', ['fiche' => 'tracteur', 'id' => (int)$t['id']]) ?>
<?php elseif (in_array($onglet, ['travaux', 'entretiens', 'statistiques'], true)): ?>
  <section class="carte"><p class="vide"><?= $onglet === 'entretiens' ? 'Les entretiens et pleins arrivent avec la fiche 11.' : 'Les statistiques arrivent avec une prochaine fiche.' ?></p></section>
<?php elseif ($onglet === 'notes'): ?><?= rendre('partiels/notes', ['notes' => $notes, 'module' => 'tracteurs']) ?>
<?php elseif ($onglet === 'fichiers'): ?><?= rendre('partiels/fichiers', ['fichiers' => $fichiers, 'module' => 'tracteurs']) ?>
<?php elseif ($onglet === 'historique'): ?><?= rendre('partiels/historique', ['historique' => $historique]) ?>
<?php endif; ?>
