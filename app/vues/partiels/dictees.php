<?php
// Fiche 13 : phrases dictées par le chauffeur pour cet élément (rien si aucune).
if (empty($uuid) || !table_existe('dictees')) return;
require_once MIA_RACINE . '/app/lib/ia.php';
$liste = dictees_de($type, $uuid);
if (!$liste) return;
?>
<section class="carte"><h2>Dicté par le chauffeur</h2>
  <ul class="dictees">
    <?php foreach ($liste as $d): ?>
      <li><span class="doux"><?= e(substr((string)($d['dite_le'] ?: $d['cree_le']), 11, 5)) ?></span>
        <?= $d['texte'] !== null ? '« ' . e($d['texte']) . ' »' : '<em>Son enregistré sans réseau</em>' ?>
        <?php if ($d['audio_chemin']): ?><audio controls preload="none" src="<?= e(url('dictee-son', ['id' => $d['id']])) ?>"></audio><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
