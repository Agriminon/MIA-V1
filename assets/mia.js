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

// Liste de choix d'un client avec recherche (fiche 1).
(function () {
  'use strict';
  document.querySelectorAll('[data-choix-client]').forEach(function (boite) {
    var url = boite.getAttribute('data-choix-client');
    var sauf = boite.getAttribute('data-sauf');
    var cache = boite.querySelector('input[type=hidden]');
    var texte = boite.querySelector('input[type=text]');
    var liste = boite.querySelector('.choix-liste');
    var minuteur;
    function fermer() { liste.hidden = true; texte.setAttribute('aria-expanded', 'false'); }
    texte.addEventListener('input', function () {
      cache.value = '';
      clearTimeout(minuteur);
      var q = texte.value.trim();
      if (!q) { fermer(); return; }
      minuteur = setTimeout(function () {
        fetch(url + '&q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (res) {
          liste.innerHTML = '';
          res.filter(function (c) { return String(c.id) !== sauf; }).forEach(function (c) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.tabIndex = 0;
            li.textContent = c.nom + (c.localite ? ' · ' + c.localite : '');
            li.addEventListener('click', function () { cache.value = c.id; texte.value = c.nom; fermer(); });
            li.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); li.click(); } });
            liste.appendChild(li);
          });
          if (!res.length) { var li = document.createElement('li'); li.className = 'doux'; li.textContent = 'Aucun client trouvé'; liste.appendChild(li); }
          liste.hidden = false;
          texte.setAttribute('aria-expanded', 'true');
        });
      }, 150);
    });
    document.addEventListener('click', function (ev) { if (!boite.contains(ev.target)) fermer(); });
  });
})();

// Total des hectares cochés (assolements, et plus tard le mobile).
(function () {
  'use strict';
  document.querySelectorAll('[data-total-ha]').forEach(function (boite) {
    var form = boite.closest('form') || document;
    var sortie = form.querySelector('[data-total-coche]');
    function maj() {
      var n = 0, ha = 0;
      boite.querySelectorAll('input[type=checkbox][data-ha]:checked').forEach(function (c) { n++; ha += parseFloat(c.getAttribute('data-ha')) || 0; });
      if (sortie) sortie.textContent = n ? n + (n > 1 ? ' parcelles · ' : ' parcelle · ') + ha.toLocaleString('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ha' : '';
    }
    boite.addEventListener('change', maj);
    maj();
  });
})();

// Bouton qui montre une ligne cachée (ex. « Ajouter une 4e quantité »).
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('[data-montrer]');
  if (!b) return;
  document.querySelectorAll(b.getAttribute('data-montrer')).forEach(function (el) { el.hidden = false; });
  b.hidden = true;
});
