<header class="entete"><div><p class="date-du-jour"><a href="<?= e(url('accueil')) ?>">‹ Accueil</a></p><h1>Demander à Mia</h1></div></header>
<section class="carte discussion">
  <?php if (!$messages): ?>
    <p class="vide">Posez une question : « Quand est la prochaine vidange du Case ? », « Quel réglage pour la herse ? »<?= $branche ? '' : '<br>Sans clé d\'IA, Mia répond seulement sur les entretiens et les notes de réglage.' ?></p>
  <?php endif; ?>
  <?php foreach ($messages as $m): ?>
    <div class="bulle bulle-<?= $m['auteur'] === 'mia' ? 'mia' : 'moi' ?>"><?= nl2br(e($m['message'])) ?><span class="bulle-heure"><?= e(substr($m['le'], 11, 5)) ?></span></div>
  <?php endforeach; ?>
  <form method="post" class="discussion-champ">
    <?= champ_csrf() ?>
    <label class="cache" for="question">Votre question</label>
    <input id="question" name="question" maxlength="1000" required autocomplete="off" autofocus placeholder="Votre question…">
    <button class="bouton bouton-jaune">Envoyer</button>
  </form>
  <p class="aide">Mia lit seulement ce que vos droits permettent. Elle ne modifie jamais rien.</p>
</section>
