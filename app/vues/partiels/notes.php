<?php /** @var array $notes @var string $module */ ?>
<section class="carte">
  <h2>Notes</h2>
  <?php if (peut($module, 'modifier')): ?>
  <form method="post" class="formulaire">
    <?= champ_csrf() ?><input type="hidden" name="action" value="ajouter_note">
    <div class="champ"><label for="note-texte">Nouvelle note</label><textarea id="note-texte" name="texte" rows="3" required></textarea></div>
    <div><button class="bouton bouton-jaune">Ajouter la note</button></div>
  </form>
  <?php endif; ?>
  <?php if (!$notes): ?><p class="vide">Pas encore de note.</p><?php endif; ?>
  <?php foreach ($notes as $n): ?>
    <article class="note">
      <p class="doux"><?= e(date_fr($n['cree_le'], true)) ?> · <?= e($n['auteur'] ?? '') ?></p>
      <p><?= nl2br(e($n['texte'])) ?></p>
      <?php if (peut($module, 'supprimer')): ?>
      <form method="post" data-confirmer="Archiver cette note ?"><?= champ_csrf() ?><input type="hidden" name="action" value="archiver_note"><input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>"><button class="bouton bouton-petit">Archiver</button></form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
