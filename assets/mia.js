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
            li.addEventListener('click', function () { cache.value = c.id; texte.value = c.nom; fermer(); boite.dispatchEvent(new CustomEvent('choisi', { bubbles: true, detail: c })); });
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

// Filtres des listes (listes déroulantes, dates) : même rafraîchissement que la recherche.
document.addEventListener('change', function (ev) {
  var el = ev.target.closest('[data-envoi-auto]');
  if (!el) return;
  var rech = el.form && el.form.querySelector('[data-recherche-auto]');
  if (rech) rech.dispatchEvent(new Event('input')); else if (el.form) el.form.submit();
});

// Fiche 8 : la liste « À valider » se met à jour toute seule ; les nouveaux travaux sont surlignés une minute.
(function () {
  'use strict';
  var boite = document.querySelector('[data-en-direct]');
  if (!boite) return;
  var secondes = parseInt(boite.getAttribute('data-en-direct'), 10) || 20;
  function ids() {
    var r = {};
    boite.querySelectorAll('tr[data-id]').forEach(function (tr) { r[tr.getAttribute('data-id')] = true; });
    return r;
  }
  setInterval(function () {
    if (document.hidden) return;
    var avant = ids();
    fetch(window.location.href, { headers: { 'X-Partiel': '1' } })
      .then(function (r) { return r.ok ? r.text() : null; })
      .then(function (html) {
        if (html === null) return;
        boite.innerHTML = html;
        var tbody = boite.querySelector('tbody');
        boite.querySelectorAll('tr[data-id]').forEach(function (tr) {
          if (!avant[tr.getAttribute('data-id')]) {
            tr.classList.add('arrive');
            if (tbody) tbody.insertBefore(tr, tbody.firstChild);   // en haut
            setTimeout(function () { tr.classList.remove('arrive'); }, 60000);
          }
        });
      })
      .catch(function () {});
  }, secondes * 1000);
})();

// Fiche 8 : le travail ouvert au bureau.
(function () {
  'use strict';
  var form = document.querySelector('form[data-travail]');
  if (!form) return;
  var modifie = false;
  form.addEventListener('input', function () { modifie = true; });
  form.addEventListener('change', function () { modifie = true; });
  document.addEventListener('submit', function () { envoi = true; });
  document.addEventListener('click', function (ev) { if (ev.target.closest('button[form="form-travail"]')) envoi = true; });
  var envoi = false;
  window.addEventListener('beforeunload', function (ev) { if (modifie && !envoi) { ev.preventDefault(); ev.returnValue = ''; } });

  function envoyer() {
    var a = document.createElement('input');
    a.type = 'hidden'; a.name = 'action'; a.value = 'enregistrer';
    form.appendChild(a);
    envoi = true;
    form.submit();
  }

  // Outil changé : quantités et options vidées après confirmation, puis la page se recharge avec le nouvel outil.
  var outil = form.querySelector('[data-change-outil]');
  if (outil) {
    var depart = outil.value;
    outil.addEventListener('change', function () {
      var rempli = Array.prototype.some.call(form.querySelectorAll('input[name^="quantites["], select[name^="options["]'), function (el) { return el.value !== ''; });
      if (rempli && !window.confirm('Changer d\'outil vide les quantités et les options. Continuer ?')) { outil.value = depart; return; }
      envoyer();
    });
  }

  // Client changé : les parcelles d'un autre client sont retirées, après confirmation.
  form.addEventListener('choisi', function (ev) {
    if (!ev.target.closest('[data-choix-client]') || !ev.target.querySelector('input[name="client_id"]')) return;
    var depart = form.getAttribute('data-client-depart');
    if (String(ev.detail.id) === depart) return;
    var coches = form.querySelectorAll('input[name="parcelles[]"]:checked').length;
    if (coches && !window.confirm('Changer de client retire les ' + coches + ' parcelle(s) cochée(s). Continuer ?')) return;
    envoyer();
  });

  // Durée = fin − début − pause.
  var debut = form.querySelector('[data-heure="debut"]'), fin = form.querySelector('[data-heure="fin"]'), pause = form.querySelector('[data-heure="pause"]');
  var sortie = form.querySelector('[data-duree]');
  function duree() {
    if (!debut || !fin || !sortie) return;
    var d = Date.parse(debut.value), f = Date.parse(fin.value);
    if (isNaN(d) || isNaN(f)) { sortie.textContent = ''; return; }
    var min = Math.round((f - d) / 60000) - (parseInt(pause && pause.value, 10) || 0);
    if (f <= d) { sortie.textContent = 'la fin est avant le début'; return; }
    sortie.textContent = Math.floor(min / 60) + ' h ' + String(min % 60).padStart(2, '0');
  }
  [debut, fin, pause].forEach(function (el) { if (el) el.addEventListener('input', duree); });
})();

// Fiche 10 : durée du relevé = fin − début − pause (une fin plus tôt que le début tombe le lendemain).
(function () {
  'use strict';
  var form = document.querySelector('form[data-releve]');
  if (!form) return;
  var debut = form.querySelector('[data-heure-r="debut"]'), fin = form.querySelector('[data-heure-r="fin"]'), pause = form.querySelector('[data-heure-r="pause"]');
  var sortie = form.querySelector('[data-duree-r]');
  function min(h) { var p = (h || '').split(':'); return p.length === 2 ? (+p[0]) * 60 + (+p[1]) : null; }
  function maj() {
    var d = min(debut.value), f = min(fin.value);
    if (d === null || f === null) return;
    if (f <= d) f += 1440;
    var m = f - d - (pause ? parseInt(pause.value, 10) || 0 : 0);
    sortie.textContent = Math.floor(m / 60) + ' h ' + String(m % 60).padStart(2, '0') + (min(fin.value) <= d ? ' (fin le lendemain)' : '');
  }
  [debut, fin, pause].forEach(function (el) { if (el) el.addEventListener('input', maj); });
})();

// Fiche 12 : total de chaque ligne du devis pendant la frappe.
(function () {
  'use strict';
  var t = document.querySelector('[data-lignes-devis]');
  if (!t) return;
  function nombre(v) { v = String(v || '').replace(/\s/g, '').replace(',', '.'); return v === '' || isNaN(v) ? null : parseFloat(v); }
  t.addEventListener('input', function (ev) {
    var tr = ev.target.closest('tr'); if (!tr) return;
    var q = tr.querySelector('[data-q]'), pu = tr.querySelector('[data-pu]'), out = tr.querySelector('[data-total]'), re = tr.querySelector('[data-remise]');
    if (!q || !pu || !out) return;
    var a = nombre(q.value), b = nombre(pu.value), r = re ? nombre(re.value) : null;
    if (b === null) { out.textContent = ''; return; }
    var tot = Math.round((a === null ? 1 : a) * b * (1 - Math.min(100, Math.max(0, r || 0)) / 100) * 100) / 100;
    out.textContent = tot.toLocaleString('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
  });
})();

// Fiche 14 : recherche de l'en-tête (clients, parcelles, travaux). 2 lettres au moins, Entrée ouvre le premier.
(function () {
  'use strict';
  var form = document.querySelector('[data-recherche-globale]');
  if (!form) return;
  var champ = form.querySelector('input[name="q"]');
  var boite = form.querySelector('.recherche-resultats');
  var adresse = form.getAttribute('data-recherche-globale');
  var minuterie = null; var dernier = '';
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fermer() { boite.hidden = true; champ.setAttribute('aria-expanded', 'false'); }
  function montrer(r) {
    var groupes = [['clients', 'Clients'], ['parcelles', 'Parcelles'], ['travaux', 'Travaux']];
    var h = '';
    groupes.forEach(function (g) {
      if (!r[g[0]] || !r[g[0]].length) return;
      h += '<h3>' + g[1] + '</h3>' + r[g[0]].map(function (x) { return '<a href="' + esc(x.url) + '">' + esc(x.titre) + (x.detail ? '<span>' + esc(x.detail) + '</span>' : '') + '</a>'; }).join('');
    });
    boite.innerHTML = h || '<p class="vide">Rien trouvé.</p>';
    boite.hidden = false; champ.setAttribute('aria-expanded', 'true');
  }
  champ.addEventListener('input', function () {
    var q = champ.value.trim();
    clearTimeout(minuterie);
    if (q.length < 2) { fermer(); return; }
    minuterie = setTimeout(function () {
      dernier = q;
      fetch(adresse + '&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (r) { if (r && dernier === q) montrer(r); })
        .catch(function () {});
    }, 200);
  });
  form.addEventListener('submit', function (ev) {
    var premier = boite.hidden ? null : boite.querySelector('a');
    if (premier) { ev.preventDefault(); window.location = premier.getAttribute('href'); }
  });
  champ.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') fermer(); });
  document.addEventListener('click', function (ev) { if (!form.contains(ev.target)) fermer(); });
})();

// Fiche 15 : planning. Clic dans une case vide = nouveau chantier ; glisser un chantier = le déplacer.
(function () {
  'use strict';
  var table = document.querySelector('[data-planning]');
  if (!table) return;
  var url = table.getAttribute('data-deplacer'), par = table.getAttribute('data-par');
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  table.addEventListener('click', function (ev) {
    var td = ev.target.closest('td[data-nouveau]');
    if (td && !ev.target.closest('a')) window.location = td.getAttribute('data-nouveau');
  });
  if (!url) return;
  var glisse = null;
  table.addEventListener('dragstart', function (ev) {
    var a = ev.target.closest('.chantier[draggable]'); if (!a) return;
    glisse = a; a.classList.add('glisse');
    ev.dataTransfer.effectAllowed = 'move'; ev.dataTransfer.setData('text/plain', a.getAttribute('data-id'));
  });
  table.addEventListener('dragend', function () { if (glisse) glisse.classList.remove('glisse'); glisse = null; });
  table.addEventListener('dragover', function (ev) {
    var td = ev.target.closest('td[data-date]'); if (!td || !glisse) return;
    ev.preventDefault();
    table.querySelectorAll('.survol').forEach(function (x) { if (x !== td) x.classList.remove('survol'); });
    td.classList.add('survol');
  });
  table.addEventListener('dragleave', function (ev) { var td = ev.target.closest('td[data-date]'); if (td && !td.contains(ev.relatedTarget)) td.classList.remove('survol'); });
  table.addEventListener('drop', function (ev) {
    var td = ev.target.closest('td[data-date]'); if (!td || !glisse) return;
    ev.preventDefault(); td.classList.remove('survol');
    var a = glisse, depart = a.parentNode;
    if (depart === td) return;
    td.appendChild(a);
    var f = new FormData();
    f.append('_csrf', csrf); f.append('id', a.getAttribute('data-id')); f.append('date', td.getAttribute('data-date'));
    f.append('ligne', td.getAttribute('data-ligne')); f.append('par', par);
    fetch(url, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { depart.appendChild(a); window.alert(j.erreur || 'Déplacement refusé.'); return; }
      window.location.reload();   // charge du jour et conflits recalculés
    }).catch(function () { depart.appendChild(a); window.alert('Pas de réponse du serveur. Réessayez.'); });
  });
})();

// Fiche 15 : formulaire d'un chantier (tracteur proposé, options de l'outil, parcelles du client, durée).
(function () {
  'use strict';
  var form = document.querySelector('[data-chantier]');
  if (!form) return;
  var outils = JSON.parse(form.getAttribute('data-outils') || '{}');
  var habituel = JSON.parse(form.getAttribute('data-habituel') || '{}');
  var choisies = JSON.parse(form.getAttribute('data-options') || '{}');
  var selOutil = form.querySelector('[data-outil]'), selTracteur = form.querySelector('[data-tracteur]');
  var zoneOpt = form.querySelector('[data-zone-options]'), zonePar = form.querySelector('[data-zone-parcelles]');
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function options() {
    var o = outils[selOutil.value];
    if (!o) { zoneOpt.innerHTML = '<p class="vide">Choisissez d\'abord l\'outil.</p>'; return; }
    if (!o.listes.length) { zoneOpt.innerHTML = '<p class="vide">Cet outil n\'a pas d\'option.</p>'; return; }
    zoneOpt.innerHTML = o.listes.map(function (l) {
      return '<div class="champ"><label for="opt' + l.id + '">' + esc(l.libelle) + '</label><select id="opt' + l.id + '" name="options[' + l.id + ']"><option value="">Pas encore connu</option>' +
        l.valeurs.map(function (x) { return '<option value="' + x.id + '"' + (+choisies[l.id] === x.id ? ' selected' : '') + '>' + esc(x.libelle) + '</option>'; }).join('') + '</select></div>';
    }).join('');
  }
  if (selOutil) {
    options();
    selOutil.addEventListener('change', function () {
      choisies = {};
      options();
      var t = habituel[selOutil.value];
      if (t && selTracteur && !selTracteur.value) selTracteur.value = String(t);
    });
  }
  form.addEventListener('choisi', function (ev) {
    var cid = ev.detail && ev.detail.id; if (!cid || !zonePar) return;
    var url = form.getAttribute('data-parcelles-url') + '&client_id=' + encodeURIComponent(cid) + '&date=' + encodeURIComponent(form.querySelector('[name="date"]').value);
    fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (l) {
      zonePar.innerHTML = l.length ? l.map(function (p) {
        return '<label class="case-parcelle"><input type="checkbox" name="parcelles[]" value="' + p.id + '"><span><strong>' + esc(p.nom) + '</strong><br><span class="doux">' +
          Number(p.surface_ha).toLocaleString('fr-BE', { maximumFractionDigits: 2 }) + ' ha' + (p.culture ? ' · ' + esc(p.culture) : '') + '</span></span></label>';
      }).join('') : '<p class="vide">Ce client n\'a pas de parcelle.</p>';
    });
  });
  // Durée = fin − début (en heures), tant qu'on ne l'a pas changée à la main.
  var deb = form.querySelector('[data-h="debut"]'), fin = form.querySelector('[data-h="fin"]'), dur = form.querySelector('[data-h="duree"]');
  var manuel = false;
  function calc() {
    if (manuel || !deb.value || !fin.value) return;
    var m = (parseInt(fin.value.slice(0, 2), 10) * 60 + parseInt(fin.value.slice(3), 10)) - (parseInt(deb.value.slice(0, 2), 10) * 60 + parseInt(deb.value.slice(3), 10));
    if (m > 0) dur.value = (Math.round(m / 60 * 100) / 100).toLocaleString('fr-BE');
  }
  if (deb && fin && dur) {
    if (!dur.value) calc();
    deb.addEventListener('input', calc); fin.addEventListener('input', calc);
    dur.addEventListener('input', function () { manuel = true; });
  }
})();

// Fiche 16 : inventaire, l'écart se calcule pendant qu'on tape.
document.querySelectorAll('[data-inventaire] tbody tr').forEach(function (tr) {
  var input = tr.querySelector('input'), calc = tr.querySelector('[data-calcule]'), sortie = tr.querySelector('[data-ecart]');
  if (!input || !calc || !sortie) return;
  input.addEventListener('input', function () {
    var v = parseFloat(input.value.replace(/\s/g, '').replace(',', '.'));
    if (isNaN(v)) { sortie.textContent = ''; return; }
    var e = Math.round((v - parseFloat(calc.getAttribute('data-calcule'))) * 1000) / 1000;
    sortie.textContent = (e > 0 ? '+' : '') + e.toLocaleString('fr-BE');
    sortie.className = 'nombre ' + (e < 0 ? 'texte-rouge' : '');
  });
});

// Fiche 17 : cocher les travaux d'une pro forma (tout cocher, total coché).
(function () {
  'use strict';
  var f = document.querySelector('[data-pro-forma-creer]');
  if (!f) return;
  var tout = f.querySelector('[data-tout-cocher]'), sortie = f.querySelector('[data-total-coche]');
  var cases = Array.prototype.slice.call(f.querySelectorAll('input[name="travaux[]"]'));
  function maj() {
    var t = 0; cases.forEach(function (c) { if (c.checked) t += parseFloat(c.getAttribute('data-total')) || 0; });
    sortie.textContent = t.toLocaleString('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
    tout.checked = cases.every(function (c) { return c.checked; });
  }
  tout.addEventListener('change', function () { cases.forEach(function (c) { c.checked = tout.checked; }); maj(); });
  cases.forEach(function (c) { c.addEventListener('change', maj); });
})();

// Fiche 18 : total des hectares cochés dans la commande du client.
(function () {
  'use strict';
  var f = document.querySelector('[data-commande-parcelles]');
  if (!f) return;
  var sortie = f.querySelector('[data-total-ha]');
  function maj() {
    var t = 0; f.querySelectorAll('input[type=checkbox]').forEach(function (c) { if (c.checked) t += parseFloat(c.getAttribute('data-ha')) || 0; });
    sortie.textContent = t ? '(' + t.toLocaleString('fr-BE', { maximumFractionDigits: 2 }) + ' ha cochés)' : '';
  }
  f.addEventListener('change', maj); maj();
})();
