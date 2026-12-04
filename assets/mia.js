// MIA : petits comportements communs (sans bibliothèque).
(function () {
  'use strict';

  // Ligne de tableau cliquable : ouvre la fiche.
  document.addEventListener('click', function (ev) {
    var tr = ev.target.closest('tr[data-lien]');
    if (tr && !ev.target.closest('a, button, input, label')) {
      window.location = tr.getAttribute('data-lien');
    }
  });

  // Demande de confirmation avant une action (archiver, fusionner…).
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute('data-confirmer');
    if (msg && !window.confirm(msg)) {
      ev.preventDefault();
    }
  });

  // Recherche dès la première lettre : envoie le formulaire après une courte pause.
  document.querySelectorAll('[data-recherche-auto]').forEach(function (input) {
    var minuteur;
    input.addEventListener('input', function () {
      clearTimeout(minuteur);
      minuteur = setTimeout(function () {
        var form = input.form;
        var url = new URL(form.action || window.location.href, window.location.href);
        new FormData(form).forEach(function (v, k) { url.searchParams.set(k, v); });
        fetch(url, { headers: { 'X-Partiel': '1' } })
          .then(function (r) { return r.text(); })
          .then(function (html) {
            var cible = document.getElementById(input.getAttribute('data-recherche-auto'));
            if (cible) cible.innerHTML = html;
            history.replaceState(null, '', url);
          });
      }, 180);
    });
  });
})();
