// MIA Mobile : l'appli du chauffeur (fiche 7).
// Tout marche sans réseau : les listes et les travaux sont gardés sur le téléphone (IndexedDB)
// et partent seuls quand le réseau revient. Sans bibliothèque.
(function () {
  'use strict';
  var racine = document.getElementById('appli');
  if (!racine) return;

  var BASE = racine.getAttribute('data-base');
  var UTILISATEUR = racine.getAttribute('data-utilisateur');
  var PRENOM = racine.getAttribute('data-prenom');
  var PEUT_DEVIS = racine.getAttribute('data-devis') === '1';
  var PHOTOS_MAX = 5;
  var api = function (p) { return BASE + '?p=' + p; };

  /* ================= Petits outils ================= */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
  function uuid() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    var b = new Uint8Array(16); crypto.getRandomValues(b);
    b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
    var h = Array.prototype.map.call(b, function (x) { return (x + 256).toString(16).slice(1); }).join('');
    return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
  }
  function nb(n, dec) {
    if (n == null || n === '' || isNaN(n)) return '';
    return Number(n).toLocaleString('fr-BE', { minimumFractionDigits: dec == null ? 2 : dec, maximumFractionDigits: dec == null ? 2 : dec });
  }
  function nbLibre(n) { // 4,3 ou 12 (sans zéros inutiles)
    if (n == null || n === '' || isNaN(n)) return '';
    return Number(n).toLocaleString('fr-BE', { maximumFractionDigits: 2 });
  }
  function lireNombre(s) {
    if (s == null) return null;
    s = String(s).trim().replace(/\s/g, '').replace(',', '.');
    if (s === '' || isNaN(s)) return null;
    return Number(s);
  }
  function arrondi2(n) { return Math.round(n * 100) / 100; }
  function deuxChiffres(n) { return (n < 10 ? '0' : '') + n; }
  function dateIso(d) { return d.getFullYear() + '-' + deuxChiffres(d.getMonth() + 1) + '-' + deuxChiffres(d.getDate()); }
  function heureArrondie(d) { // 14h22 devient 14h20
    var m = Math.floor(d.getMinutes() / 5) * 5;
    return deuxChiffres(d.getHours()) + ':' + deuxChiffres(m);
  }
  function decalerHeure(h, minutes) {
    if (!h) return h;
    var p = h.split(':'); var t = (+p[0]) * 60 + (+p[1]) + minutes;
    t = ((t % 1440) + 1440) % 1440;
    return deuxChiffres(Math.floor(t / 60)) + ':' + deuxChiffres(t % 60);
  }
  function dateFr(iso) { if (!iso) return ''; var p = iso.slice(0, 10).split('-'); return p[2] + '/' + p[1]; }
  function jourTexte(iso) {
    var auj = dateIso(new Date()); var hier = dateIso(new Date(Date.now() - 86400000));
    return iso === auj ? "Aujourd'hui" : iso === hier ? 'Hier' : dateFr(iso);
  }
  function dureeTexte(min) {
    if (min == null) return '';
    var neg = min < 0; min = Math.abs(min);
    return (neg ? '−' : '') + Math.floor(min / 60) + 'h' + deuxChiffres(min % 60);
  }

  /* ================= Mémoire du téléphone (IndexedDB) ================= */
  var db = null;
  function ouvrirDb() {
    return new Promise(function (ok, ko) {
      var r = indexedDB.open('mia-' + UTILISATEUR, 2);
      r.onupgradeneeded = function () {
        var d = r.result;
        if (!d.objectStoreNames.contains('cle')) d.createObjectStore('cle');
        if (!d.objectStoreNames.contains('elements')) d.createObjectStore('elements', { keyPath: 'uuid' });
        if (!d.objectStoreNames.contains('photos')) d.createObjectStore('photos', { keyPath: 'uuid' });
        if (!d.objectStoreNames.contains('sons')) d.createObjectStore('sons', { keyPath: 'uuid' });   // fiche 13 : dictées sans réseau
      };
      r.onsuccess = function () { db = r.result; ok(); };
      r.onerror = function () { ko(r.error); };
    });
  }
  function tx(store, mode, fn) {
    return new Promise(function (ok, ko) {
      var t = db.transaction(store, mode); var s = t.objectStore(store); var res;
      var r = fn(s); if (r) r.onsuccess = function () { res = r.result; };
      t.oncomplete = function () { ok(res); }; t.onerror = function () { ko(t.error); };
    });
  }
  var lire = function (store, cle) { return tx(store, 'readonly', function (s) { return s.get(cle); }); };
  var ecrire = function (store, val, cle) { return tx(store, 'readwrite', function (s) { return cle === undefined ? s.put(val) : s.put(val, cle); }); };
  var effacer = function (store, cle) { return tx(store, 'readwrite', function (s) { return s.delete(cle); }); };
  var tous = function (store) { return tx(store, 'readonly', function (s) { return s.getAll(); }); };

  /* ================= État ================= */
  var L = null;             // listes du serveur (clients, parcelles, outils…)
  var elements = [];        // travaux validés mais pas encore partis
  var nouveaux = [];        // clients et parcelles créés sur le téléphone, pas encore partis
  var envoyesLocaux = [];   // ce qui est parti de ce téléphone (pour « Envoyés ces 7 derniers jours »)
  var vusPlanning = {};     // fiche 15 : version de chaque chantier déjà vue
  var pile = [];            // écrans ouverts
  var t = null;             // travail en cours de modification
  var tAvant = '';          // pour savoir s'il a changé
  var enLigne = navigator.onLine;
  var envoiEnCours = false;
  var message = null;       // petit message en haut (après un envoi…)

  /* ================= Listes ================= */
  function clientsTous() {
    var res = (L ? L.clients : []).map(function (c) { return { cle: 'c' + c.id, id: c.id, uuid: null, nom: c.nom, localite: c.localite, nouveau: c.nouveau }; });
    nouveaux.forEach(function (n) { if (n.sorte === 'client') res.push({ cle: 'u' + n.uuid, id: null, uuid: n.uuid, nom: n.donnees.nom, localite: n.donnees.localite, nouveau: true }); });
    return res;
  }
  function clientDe(e) {
    if (!e) return null;
    return clientsTous().filter(function (c) { return (e.client_id && c.id === e.client_id) || (e.client_uuid && c.uuid === e.client_uuid); })[0] || null;
  }
  function parcellesDuClient(e) {
    var res = [];
    if (!e || (!e.client_id && !e.client_uuid)) return res;
    if (e.client_id && L) L.parcelles.forEach(function (p) { if (p.client_id === e.client_id) res.push({ cle: 'p' + p.id, id: p.id, uuid: null, nom: p.nom, surface_ha: p.surface_ha, culture: p.culture, culture_id: p.culture_id, nouveau: p.nouveau }); });
    nouveaux.forEach(function (n) {
      if (n.sorte !== 'parcelle') return;
      var d = n.donnees;
      if ((e.client_id && d.client_id === e.client_id) || (e.client_uuid && d.client_uuid === e.client_uuid)) {
        res.push({ cle: 'u' + n.uuid, id: null, uuid: n.uuid, nom: d.nom, surface_ha: d.surface_ha, culture: null, culture_id: null, nouveau: true });
      }
    });
    res.sort(function (a, b) { return a.nom.localeCompare(b.nom, 'fr'); });
    return res;
  }
  function outil(id) { return L ? L.outils.filter(function (o) { return o.id === id; })[0] || null : null; }
  function tracteur(id) { return L ? L.tracteurs.filter(function (x) { return x.id === id; })[0] || null : null; }
  function produitInfo(id) {
    var r = null;
    (L ? L.produits : []).forEach(function (c) { c.produits.forEach(function (p) { if (p.id === id) r = p; }); });
    return r;
  }

  function chargerListes() {
    if (!navigator.onLine) return Promise.resolve(false);
    return fetch(api('api-listes'), { credentials: 'same-origin', headers: { 'X-MIA': '1' } })
      .then(function (r) {
        if (r.status === 401) { reconnecter(); throw new Error('401'); }
        if (!r.ok) throw new Error('http ' + r.status);
        return r.json();
      })
      .then(function (l) { L = l; retenirNouveauxChantiers(); return ecrire('cle', l, 'listes'); })
      .then(function () { majReseau(true); return true; })
      .catch(function () { majReseau(navigator.onLine); return false; });
  }
  function reconnecter() {
    message = { type: 'erreur', texte: 'Votre connexion a expiré. Reconnectez-vous : vos travaux restent sur le téléphone.' };
    window.location = BASE + '?p=connexion&retour=' + encodeURIComponent(location.pathname + location.search);
  }

  /* ================= Travail : valeurs calculées ================= */
  function nouveauTravail() {
    var maintenant = new Date();
    var e = {
      uuid: uuid(), type: 'travail', cree_le: new Date().toISOString(), etat: 'en_cours',
      date: dateIso(maintenant), debut: heureArrondie(maintenant), fin: '', fin_lendemain: false,
      arrets: { pause: 0, panne: 0, attente: 0, deplacement: 0, entretien: 0 },
      compteur_debut: '', compteur_fin: '',
      client_id: null, client_uuid: null, tracteur_id: null, outil_id: null,
      quantites: {}, options: {}, parcelles: [], produits: [], remarque: '', photos: []
    };
    // Tracteur : le dernier utilisé ; outil : l'outil habituel de ce tracteur (fiches 3 et 4).
    var dernier = L ? L.tracteurs.filter(function (x) { return x.recent; })[0] : null;
    if (dernier) { e.tracteur_id = dernier.id; if (dernier.outil_habituel_id && outil(dernier.outil_habituel_id)) e.outil_id = dernier.outil_habituel_id; }
    return e;
  }
  /* ================= Prestation (fiche 10) : la journée du chauffeur ================= */
  // Début proposé : l'heure du premier travail encodé ce jour-là par ce chauffeur.
  function premierDebut(date) {
    var h = [];
    elements.forEach(function (x) { if (x.type !== 'prestation' && x.date === date && x.debut) h.push(x.debut); });
    if (t && t.type === 'travail' && t.date === date && t.debut) h.push(t.debut);
    ((L && L.envoyes) || []).forEach(function (x) { if (x.type !== 'prestation' && (x.date_debut || '').slice(0, 10) === date) h.push(x.date_debut.slice(11, 16)); });
    return h.sort()[0] || '';
  }
  function nouvellePrestation() {
    var auj = dateIso(new Date());
    return {
      uuid: uuid(), type: 'prestation', cree_le: new Date().toISOString(), etat: 'en_cours',
      date: auj, debut: premierDebut(auj), debut_auto: true, fin: '', fin_lendemain: false,
      arrets: { pause: 0, panne: 0, entretien: 0 }, commentaire: '',
      quantites: {}, options: {}, parcelles: [], produits: [], photos: []
    };
  }
  /* ================= Entretien et plein (fiche 11) ================= */
  function materielDe(cle) {
    if (!L || !cle) return null;
    var p = cle.split(':'); var id = +p[1];
    var x = p[0] === 'outil' ? outil(id) : tracteur(id);
    return x ? { cle: cle, sorte: p[0], id: id, nom: x.nom } : null;
  }
  function compteurConnu(cle) {
    var m = materielDe(cle);
    if (!m || m.sorte !== 'tracteur' || !L.compteurs) return '';
    var c = L.compteurs[String(m.id)];
    return c != null ? nbLibre(c) : '';
  }
  function typeEntretien(id) { return ((L && L.entretiens_types) || []).filter(function (x) { return x.id === id; })[0] || null; }
  function planDe(cle, typeId) { return ((L && L.plans) || []).filter(function (p) { return p.materiel === cle && (typeId == null || p.type_id === typeId); }); }
  function nouvelEntretien() {
    var maintenant = new Date();
    var dernier = L ? L.tracteurs.filter(function (x) { return x.recent; })[0] : null;
    var cle = dernier ? 'tracteur:' + dernier.id : '';
    return {
      uuid: uuid(), type: 'entretien', cree_le: new Date().toISOString(), etat: 'en_cours',
      date: dateIso(maintenant), debut: heureArrondie(maintenant), fin: '', fin_lendemain: false,
      arrets: { pause: 0 }, materiel: cle, compteur: compteurConnu(cle), type_id: null,
      quantites: {}, options: {}, parcelles: [], produits: [], remarque: '', photos: []
    };
  }
  // Produits habituels du type choisi (plan d'entretien), déjà cochés.
  function produitsHabituels(e) {
    e.produits = e.produits.filter(function (x) { return !x.auto || x.total != null; });   // retire ceux proposés pour l'ancien choix
    if (!e.type_id) return;
    planDe(e.materiel, e.type_id).forEach(function (p) {
      p.produits.forEach(function (pid) {
        var info = produitInfo(pid);
        if (info && !e.produits.some(function (x) { return x.produit_id === pid; })) e.produits.push({ produit_id: pid, nom: info.nom, unite_dosage: info.unite_dosage, sans_dosage: info.sans_dosage, dose: null, total: null, total_manuel: false, auto: true });
      });
    });
  }
  function nouveauPlein() {
    var maintenant = new Date();
    var dernier = L ? L.tracteurs.filter(function (x) { return x.recent; })[0] : null;
    var cits = (L && L.citernes) || [];
    var citerne = L && L.derniere_citerne && cits.some(function (c) { return c.id === L.derniere_citerne; }) ? L.derniere_citerne : (cits.length === 1 ? cits[0].id : null);
    return {
      uuid: uuid(), type: 'plein', cree_le: new Date().toISOString(), etat: 'en_cours',
      date: dateIso(maintenant), debut: heureArrondie(maintenant), fin: '',
      arrets: { pause: 0 }, tracteur_id: dernier ? dernier.id : null, litres: '', citerne_id: citerne,
      compteur: dernier ? compteurConnu('tracteur:' + dernier.id) : '', remarque: '',
      quantites: {}, options: {}, parcelles: [], produits: [], photos: []
    };
  }
  /* ================= Devis (fiche 12) : seulement pour les chauffeurs autorisés ================= */
  function nouveauDevis() {
    var maintenant = new Date();
    return {
      uuid: uuid(), type: 'devis', cree_le: new Date().toISOString(), etat: 'en_cours',
      date: dateIso(maintenant), debut: heureArrondie(maintenant), fin: '', arrets: { pause: 0 },
      client_id: null, client_uuid: null, texte: '', prix: '', remarque: '',
      quantites: {}, options: {}, parcelles: [], produits: [], photos: []
    };
  }
  var FORMULAIRES = ['travail', 'prestation', 'entretien', 'plein', 'devis'];
  var NOMS = { travail: 'ce travail', prestation: 'cette prestation', entretien: 'cet entretien', plein: 'ce plein', devis: 'ce devis' };

  function hectares(e) { return arrondi2(e.parcelles.reduce(function (s, p) { return s + (Number(p.surface_ha) || 0); }, 0)); }
  function dureeMin(e) {
    if (!e.debut || !e.fin) return null;
    var d = e.debut.split(':'), f = e.fin.split(':');
    var m = (+f[0]) * 60 + (+f[1]) - ((+d[0]) * 60 + (+d[1])) + (e.fin_lendemain ? 1440 : 0);
    return m - (e.arrets.pause || 0);   // la panne n'est pas déduite (à confirmer, cahier 13)
  }
  function finAvantDebut(e) {
    if (!e.debut || !e.fin) return false;
    var d = e.debut.split(':'), f = e.fin.split(':');
    return (+f[0]) * 60 + (+f[1]) + (e.fin_lendemain ? 1440 : 0) <= (+d[0]) * 60 + (+d[1]);
  }
  // Quantités Surface et Durée remplies toutes seules, sauf si le chauffeur a tapé une valeur.
  function recalculer(e) {
    if (e.type !== 'travail') return;
    var o = outil(e.outil_id); var ha = hectares(e);
    if (o) o.quantites.forEach(function (q) {
      var v = e.quantites[q.id] || (e.quantites[q.id] = { valeur: null, manuel: false });
      if (v.manuel) return;
      if (q.type === 'surface') v.valeur = ha > 0 ? ha : null;
      if (q.type === 'duree') { var d = dureeMin(e); v.valeur = d != null && d > 0 ? arrondi2(d / 60) : null; }
    });
    e.produits.forEach(function (p) {
      if (p.total_manuel || p.sans_dosage || p.dose == null) return;
      p.total = ha > 0 ? arrondi2(p.dose * ha) : null;
    });
  }
  // Contrôle avant envoi (cahier 4.5). La même règle tourne sur le serveur (manques_travail).
  function manques(e) {
    var m = [];
    if ((e.sons && e.sons.length) || (e.dictees_attente && e.dictees_attente.length)) m.push('dictée en attente');
    if (e.type === 'entretien') {
      if (!materielDe(e.materiel)) m.push('matériel');
      if (!typeEntretien(e.type_id)) m.push('type');
      if (!e.debut) m.push('début');
      if (!e.fin) m.push('fin'); else if (finAvantDebut(e)) m.push('la fin est avant le début');
      return m;
    }
    if (e.type === 'devis') {
      if (!e.client_id && !e.client_uuid) m.push('client');
      if (!String(e.texte || '').trim()) m.push('travail');
      return m;
    }
    if (e.type === 'plein') {
      if (!e.date) m.push('date');
      if (!tracteur(e.tracteur_id)) m.push('tracteur');
      if (!(lireNombre(e.litres) > 0)) m.push('litres');
      if (!((L && L.citernes) || []).some(function (c) { return c.id === e.citerne_id; })) m.push('citerne');
      return m;
    }
    if (e.type === 'prestation') {
      if (!e.date) m.push('date');
      if (!e.debut) m.push('début');
      if (!e.fin) m.push('fin'); else if (finAvantDebut(e)) m.push('la fin est avant le début');
      return m;
    }
    if (!e.client_id && !e.client_uuid) m.push('client');
    var o = outil(e.outil_id);
    if (!o) m.push('outil');
    if (!e.debut) m.push('début');
    if (!e.fin) m.push('fin');
    else if (finAvantDebut(e)) m.push('la fin est avant le début');
    if (o) {
      o.quantites.forEach(function (q) { var v = e.quantites[q.id]; if (q.obligatoire && !(v && v.valeur > 0)) m.push('quantité ' + q.unite); });
      o.listes.forEach(function (l) { if (l.obligatoire && !e.options[l.id]) m.push(l.libelle.toLowerCase()); });
    }
    return m;
  }
  function optionsParDefaut(e) {
    var o = outil(e.outil_id); if (!o || !L) return;
    var rec = (e.client_id && L.options_recentes[e.client_id]) || {};
    o.listes.forEach(function (l) {
      if (e.options[l.id]) return;
      var v = rec[l.id];
      if (v && l.valeurs.some(function (x) { return x.id === v; })) e.options[l.id] = v;
    });
  }

  /* ================= Envoi ================= */
  function postJson(p, donnees) {
    return fetch(api(p), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-MIA': '1' },
      body: JSON.stringify(donnees)
    }).then(function (r) {
      if (r.status === 401) { reconnecter(); throw new Error('401'); }
      return r.json().catch(function () { return { ok: false, erreur: 'Réponse illisible' }; }).then(function (j) { j._code = r.status; return j; });
    });
  }
  function charge(e) {
    var c = chargeBase(e);
    c.dictees = (e.dictees || []).map(function (d) { return { texte: d.texte, le: d.le, source: d.source, champs: d.champs, langue: d.langue, duree_ms: d.duree_ms }; });
    return c;
  }
  function chargeBase(e) {
    var o = outil(e.outil_id);
    var debut = e.date + ' ' + e.debut;
    var dFin = e.fin_lendemain ? dateIso(new Date(new Date(e.date + 'T12:00:00').getTime() + 86400000)) : e.date;
    if (e.type === 'entretien') {
      var mt = materielDe(e.materiel);
      return { type: 'entretien', uuid: e.uuid, materiel_type: mt ? mt.sorte : null, materiel_id: mt ? mt.id : null, type_id: e.type_id,
        date_debut: debut, date_fin: e.fin ? dFin + ' ' + e.fin : null, compteur: lireNombre(e.compteur), remarque: e.remarque,
        produits: e.produits.map(function (p) { return { produit_id: p.produit_id, quantite: p.total }; }) };
    }
    if (e.type === 'devis') {
      return { type: 'devis', uuid: e.uuid, client_id: e.client_id, client_uuid: e.client_uuid, texte: e.texte, prix_global: lireNombre(e.prix), remarque: e.remarque };
    }
    if (e.type === 'plein') {
      return { type: 'plein', uuid: e.uuid, date: e.date, tracteur_id: e.tracteur_id, citerne_id: e.citerne_id,
        litres: lireNombre(e.litres), compteur: lireNombre(e.compteur), remarque: e.remarque };
    }
    if (e.type === 'prestation') {
      return { type: 'prestation', uuid: e.uuid, date_debut: debut, date_fin: e.fin ? dFin + ' ' + e.fin : null,
        pause_min: e.arrets.pause, panne_min: e.arrets.panne, entretien_min: e.arrets.entretien, commentaire: e.commentaire };
    }
    return {
      type: 'travail', uuid: e.uuid,
      date_debut: debut, date_fin: e.fin ? dFin + ' ' + e.fin : null,
      pause_min: e.arrets.pause, panne_min: e.arrets.panne, attente_min: e.arrets.attente,
      deplacement_min: e.arrets.deplacement, entretien_min: e.arrets.entretien,
      compteur_debut: lireNombre(e.compteur_debut), compteur_fin: lireNombre(e.compteur_fin),
      client_id: e.client_id, client_uuid: e.client_uuid, tracteur_id: e.tracteur_id, outil_id: e.outil_id, planning_id: e.planning_id || null,
      quantites: o ? o.quantites.map(function (q) { var v = e.quantites[q.id]; return { quantite_id: q.id, valeur: v ? v.valeur : null }; }) : [],
      options: Object.keys(e.options).map(function (lid) {
        var l = o ? o.listes.filter(function (x) { return x.id === +lid; })[0] : null;
        var v = l ? l.valeurs.filter(function (x) { return x.id === e.options[lid]; })[0] : null;
        return { liste_id: +lid, valeur_id: e.options[lid], libelle: v ? v.libelle : null };
      }),
      parcelles: e.parcelles.map(function (p) { return { parcelle_id: p.id, parcelle_uuid: p.uuid, surface_ha: p.surface_ha, culture: p.culture }; }),
      produits: e.produits.map(function (p) { return { produit_id: p.produit_id, dose: p.dose, total: p.total }; }),
      remarque: e.remarque, nb_photos: e.photos.length
    };
  }
  // Envoie d'abord les clients et parcelles « nouveaux », puis les travaux, puis leurs photos.
  function toutEnvoyer() {
    if (envoiEnCours || !navigator.onLine) return Promise.resolve();
    if (elements.some(function (e) { return (e.sons && e.sons.length) || (e.dictees_attente && e.dictees_attente.length); })) {
      return traiterAttentes().then(function () { return toutEnvoyerSuite(); });
    }
    return toutEnvoyerSuite();
  }
  function toutEnvoyerSuite() {
    var aFaire = elements.filter(function (e) { return e.etat === 'a_envoyer' || e.etat === 'photos'; });
    if (!aFaire.length) return Promise.resolve();
    envoiEnCours = true;
    var chaine = Promise.resolve();
    nouveaux.slice().sort(function (a, b) { return a.sorte === 'client' ? -1 : 1; }).forEach(function (n) {
      chaine = chaine.then(function () {
        return postJson(n.sorte === 'client' ? 'api-clients' : 'api-parcelles', Object.assign({ uuid: n.uuid }, n.donnees)).then(function (r) {
          if (r.ok) { nouveaux = nouveaux.filter(function (x) { return x.uuid !== n.uuid; }); return ecrire('cle', nouveaux, 'nouveaux'); }
        });
      });
    });
    aFaire.forEach(function (e) {
      chaine = chaine.then(function () {
        if (e.etat === 'photos') return envoyerPhotos(e);
        return postJson('api-elements', charge(e)).then(function (r) {
          if (r.ok) { e.etat = 'photos'; e.erreur = null; return ecrire('elements', e).then(function () { return envoyerPhotos(e); }); }
          if (r._code === 422) {   // refusé : il manque quelque chose, il redevient modifiable
            e.etat = 'en_cours'; e.erreur = r.manque ? 'Manque : ' + r.manque.join(', ') : (r.erreur || 'Refusé par le serveur');
            return ecrire('elements', e);
          }
        });
      });
    });
    return chaine.catch(function () { /* pas de réseau : on réessaiera */ })
      .then(function () { envoiEnCours = false; return rechargerElements(); })
      .then(function () { return chargerListes(); })
      .then(function () { afficher(); });
  }
  function envoyerPhotos(e) {
    var chaine = Promise.resolve();
    (e.photos || []).slice().forEach(function (pid) {
      chaine = chaine.then(function () { return lire('photos', pid); }).then(function (ph) {
        if (!ph) return;
        var fd = new FormData();
        fd.append('travail_uuid', e.uuid); fd.append('uuid', pid); fd.append('photo', ph.blob, pid + '.jpg');
        return fetch(api('api-photos'), { method: 'POST', credentials: 'same-origin', headers: { 'X-MIA': '1' }, body: fd })
          .then(function (r) { return r.json(); })
          .then(function (j) { if (j.ok || j.erreur === 'Déjà 5 photos.') return effacer('photos', pid); });
      });
    });
    return chaine.then(function () {
      return tous('photos').then(function (ph) {
        var reste = ph.filter(function (x) { return x.element === e.uuid; });
        if (reste.length) return;   // une photo n'est pas partie : on réessaiera
        envoyesLocaux.unshift({ uuid: e.uuid, resume: resume(e), envoye_le: new Date().toISOString(), planning_id: e.planning_id || null });
        envoyesLocaux = envoyesLocaux.filter(function (x) { return Date.now() - new Date(x.envoye_le).getTime() < 7 * 86400000; }).slice(0, 100);
        return ecrire('cle', envoyesLocaux, 'envoyes').then(function () { return effacer('elements', e.uuid); });
      });
    });
  }
  function rechargerElements() {
    return tous('elements').then(function (l) {
      elements = l.sort(function (a, b) { return (a.date + a.debut).localeCompare(b.date + b.debut); });
    });
  }
  function resume(e) {
    if (e.type === 'entretien') { var me = materielDe(e.materiel); var te = typeEntretien(e.type_id); return { client: 'Entretien ' + (me ? me.nom : ''), outil: te ? te.nom : '', date: e.date, debut: e.debut, fin: e.fin }; }
    if (e.type === 'devis') { var cd = clientDe(e); return { client: 'Devis ' + (cd ? cd.nom : ''), outil: String(e.texte || '').slice(0, 40), date: e.date, debut: e.debut, fin: '' }; }
    if (e.type === 'plein') { var tp = tracteur(e.tracteur_id); return { client: 'Plein ' + (tp ? tp.nom : ''), outil: e.litres ? e.litres + ' L' : '', date: e.date, debut: e.debut, fin: '' }; }
    if (e.type === 'prestation') { var d = dureeMin(e); return { client: 'Prestation', outil: d != null ? dureeTexte(d) : '', date: e.date, debut: e.debut, fin: e.fin }; }
    var c = clientDe(e); var o = outil(e.outil_id);
    return { client: c ? c.nom : '', outil: o ? o.nom : '', date: e.date, debut: e.debut, fin: e.fin };
  }

  /* ================= Photos : réduites à ~1 600 px avant l'envoi ================= */
  function reduirePhoto(fichier) {
    return new Promise(function (ok) {
      var img = new Image(); var u = URL.createObjectURL(fichier);
      img.onload = function () {
        var max = 1600, w = img.naturalWidth, h = img.naturalHeight;
        if (w > max || h > max) { var k = max / Math.max(w, h); w = Math.round(w * k); h = Math.round(h * k); }
        var c = document.createElement('canvas'); c.width = w; c.height = h;
        c.getContext('2d').drawImage(img, 0, 0, w, h);
        URL.revokeObjectURL(u);
        c.toBlob(function (b) { ok(b || fichier); }, 'image/jpeg', 0.82);
      };
      img.onerror = function () { URL.revokeObjectURL(u); ok(fichier); };
      img.src = u;
    });
  }

  /* ================= Dictée (fiche 13) ================= */
  // Le téléphone transforme la voix en texte ; le serveur de Mia comprend le texte (IA, sinon mots-clés).
  // Sans réseau : le son est gardé sur le téléphone et part au retour du réseau.
  var Reco = window.SpeechRecognition || window.webkitSpeechRecognition;
  var dictee = null;        // écoute en cours
  var fileDictee = Promise.resolve();
  var flashes = {};         // lignes remplies par la voix (clignotent une fois)
  var conv = { messages: [], formulaires: [], brouillon: '', attente: false, charge: false };

  function basFormulaire() {
    var actif = dictee && dictee.pour === 'formulaire';
    return '<div class="m-bas"><button class="m-bouton m-micro' + (actif ? ' m-ecoute' : '') + '" data-a="dicter" aria-pressed="' + (actif ? 'true' : 'false') + '">' +
      (actif ? '■ Arrêter' : '🎤 Enregistrer') + '</button><button class="m-bouton m-bouton-jaune" data-a="valider">Valider</button></div>';
  }
  var compris = null;       // ce que Mia a compris de la dernière dictée (reste affiché sur le formulaire)
  function bandeauDictee() {
    if ((!dictee || dictee.pour !== 'formulaire') && compris && t && compris.uuid === t.uuid) {
      return '<p class="m-message m-message-' + compris.type + ' m-compris" role="status">' + esc(compris.texte) + '</p>';
    }
    if (!dictee || dictee.pour !== 'formulaire') return '';
    var txt = dictee.mode === 'son' ? 'Enregistrement du son (sans réseau)… Appuyez sur Arrêter quand vous avez fini.' : (dictee.vu || '') + (dictee.interim ? ' <em>' + esc(dictee.interim) + '</em>' : '');
    return '<div class="m-dictee" role="status" aria-live="polite"><span class="m-dictee-point"></span>' + (txt || 'Je vous écoute…') + '</div>';
  }
  function majBandeau() {
    var b = racine.querySelector('.m-dictee');
    if (b) b.outerHTML = bandeauDictee(); else if (dictee) afficher();
  }
  function etatPour(e) { return { client_id: e.client_id || null, outil_id: e.outil_id || null, tracteur_id: e.tracteur_id || null }; }

  function demarrerDictee() {
    if (!t) return;
    if (!navigator.onLine || !Reco) { enregistrerSon(); return; }
    compris = null;
    var cible = t;
    ecouter('formulaire', function (phrase) { comprendrePhrase(cible, phrase); });
  }
  function ecouter(pour, surPhrase) {
    var r = new Reco();
    r.lang = 'fr-BE'; r.continuous = true; r.interimResults = true;
    dictee = { pour: pour, mode: 'texte', reco: r, interim: '', vu: '', timer: null, debut: Date.now() };
    var d = dictee;
    r.onresult = function (ev) {
      var interim = '';
      for (var i = ev.resultIndex; i < ev.results.length; i++) {
        var txt = ev.results[i][0].transcript;
        if (ev.results[i].isFinal) { d.vu = (d.vu ? d.vu + ' ' : '') + esc(txt.trim()); surPhrase(txt.trim()); } else interim += txt;
      }
      d.interim = interim; silence(d, 3000);
      if (pour === 'formulaire') majBandeau(); else { var q = document.getElementById('m-question'); if (q) q.value = (conv.brouillon ? conv.brouillon + ' ' : '') + interim; }
    };
    r.onerror = function (ev) {
      if (ev.error === 'not-allowed' || ev.error === 'service-not-allowed') message = { type: 'erreur', texte: 'Le micro est refusé. Autorisez-le dans les réglages du navigateur, ou tapez les informations.' };
      else if (ev.error === 'network' && pour === 'formulaire') { dictee = null; enregistrerSon(); return; }
    };
    r.onend = function () { if (dictee === d) { clearTimeout(d.timer); dictee = null; if (pour === 'mia' && conv.brouillon.trim()) envoyerQuestion(); afficher(); } };
    try { r.start(); } catch (e) { dictee = null; return; }
    silence(d, 8000);   // le temps de commencer à parler
    afficher();
  }
  function silence(d, ms) { clearTimeout(d.timer); d.timer = setTimeout(function () { if (dictee === d) arreterDictee(); }, ms); }
  function arreterDictee() {
    var d = dictee; if (!d) return;
    clearTimeout(d.timer);
    if (d.mode === 'son') { if (d.rec && d.rec.state !== 'inactive') d.rec.stop(); return; }
    dictee = null;
    try { d.reco.stop(); } catch (e) { /* déjà arrêtée */ }
    afficher();
  }

  // Une phrase → le serveur → les champs. Chaque dictée complète sans effacer, sauf ce qui est redit.
  function comprendrePhrase(cible, phrase) {
    if (!phrase) return;
    var le = new Date().toISOString(); var debut = Date.now();
    fileDictee = fileDictee.then(function () {
      var ctrl = window.AbortController ? new AbortController() : null;
      var minuterie = setTimeout(function () { if (ctrl) ctrl.abort(); }, 12000);
      return fetch(api('api-comprendre'), {
        method: 'POST', credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined,
        headers: { 'Content-Type': 'application/json', 'X-MIA': '1' },
        body: JSON.stringify({ type: cible.type, texte: phrase, etat: etatPour(cible) })
      }).then(function (r) {
        clearTimeout(minuterie);
        if (r.status === 401) { reconnecter(); throw new Error('401'); }
        return r.json();
      }).then(function (r) {
        if (!r.ok) throw new Error(r.erreur || 'refus');
        cible.dictees = cible.dictees || [];
        cible.dictees.push({ texte: phrase, le: le, source: r.source, champs: r.champs, langue: 'fr-BE', duree_ms: Date.now() - debut });
        appliquer(cible, r.champs);
        var txt = (r.trouves.length ? 'Compris : ' + r.trouves.join(', ') + '.' : 'Rien compris dans « ' + phrase + ' ».') + (r.non_trouves.length ? ' ' + r.non_trouves.join(' ; ') + '.' : '');
        compris = { uuid: cible.uuid, type: r.non_trouves.length || !r.trouves.length ? 'erreur' : 'ok', texte: txt };
        if (t === cible) afficher();
      }).catch(function () {
        clearTimeout(minuterie);
        cible.dictees_attente = cible.dictees_attente || [];
        cible.dictees_attente.push({ texte: phrase, le: le });
        compris = { uuid: cible.uuid, type: 'erreur', texte: 'Mia n\'a pas pu répondre. La phrase est gardée : elle sera comprise au retour du réseau.' };
        if (t === cible) afficher();
      });
    });
    return fileDictee;
  }

  function appliquer(e, ch) {
    if (!ch) return;
    var f = function (k) { flashes[k] = true; };
    if (ch.debut) { e.debut = ch.debut; e.debut_auto = false; f('heures'); }
    if (ch.fin) { e.fin = ch.fin; f('heures'); }
    if (ch.arrets) Object.keys(ch.arrets).forEach(function (k) { if (e.arrets && k in e.arrets) { e.arrets[k] = ch.arrets[k]; f('heures'); } });
    if (ch.client_id && ch.client_id !== e.client_id) {
      if (e.parcelles) e.parcelles = []; e.options = {};
      e.client_id = ch.client_id; e.client_uuid = null; f('client');
      if (e.type === 'travail') optionsParDefaut(e);
    }
    if (ch.tracteur_id) {
      e.tracteur_id = ch.tracteur_id; f('tracteur');
      if (e.type === 'plein' && ch.compteur == null) e.compteur = compteurConnu('tracteur:' + ch.tracteur_id);
    }
    if (ch.outil_id && ch.outil_id !== e.outil_id) { e.quantites = {}; e.options = {}; e.outil_id = ch.outil_id; f('outil'); optionsParDefaut(e); }
    if (ch.parcelles) { e.parcelles = ch.parcelles.map(function (p) { return { id: p.id, uuid: null, nom: p.nom, surface_ha: p.surface_ha, culture: p.culture }; }); f('parcelles'); }
    if (ch.quantites) Object.keys(ch.quantites).forEach(function (q) { e.quantites[q] = { valeur: ch.quantites[q], manuel: true }; f('quantite' + q); });
    if (ch.options) Object.keys(ch.options).forEach(function (l) { e.options[l] = ch.options[l]; f('option' + l); });
    if (ch.produits) ch.produits.forEach(function (p) {
      var info = produitInfo(p.produit_id); if (!info) return;
      var x = e.produits.filter(function (y) { return y.produit_id === p.produit_id; })[0];
      if (!x) { x = { produit_id: p.produit_id, nom: info.nom, unite_dosage: info.unite_dosage, sans_dosage: info.sans_dosage, dose: null, total: null, total_manuel: false }; e.produits.push(x); }
      if (p.dose != null) x.dose = p.dose;
      if (p.total != null) { x.total = p.total; x.total_manuel = true; }
      f('produits');
    });
    var ajouter = function (champ, txt) { if (!txt) return; var avant = String(e[champ] || ''); if (avant.indexOf(txt) < 0) e[champ] = (avant ? avant + '\n' : '') + txt; };
    if (ch.remarque) { ajouter('remarque', ch.remarque); f('remarque'); }
    if (ch.commentaire) ajouter('commentaire', ch.commentaire);
    if (ch.materiel && ch.materiel !== e.materiel) { e.materiel = ch.materiel; e.compteur = compteurConnu(ch.materiel); f('materiel'); }
    if (ch.type_id) e.type_id = ch.type_id;
    if (e.type === 'entretien' && (ch.materiel || ch.type_id)) produitsHabituels(e);
    if (ch.compteur != null) e.compteur = nbLibre(ch.compteur);
    if (ch.litres != null) e.litres = nbLibre(ch.litres);
    if (ch.citerne_id) e.citerne_id = ch.citerne_id;
    if (ch.texte) { if (!String(e.texte || '').trim()) e.texte = ch.texte; else ajouter('texte', ch.texte); }
    if (ch.prix != null) e.prix = nbLibre(ch.prix);
    recalculer(e);
  }

  // Sans réseau : on garde le son. Il part au retour du réseau (cahier 4.6).
  function enregistrerSon() {
    if (!navigator.mediaDevices || !window.MediaRecorder) { window.alert('Ce téléphone ne peut pas enregistrer le son ici. Tapez les informations.'); return; }
    var cible = t;
    navigator.mediaDevices.getUserMedia({ audio: true }).then(function (flux) {
      var rec = new MediaRecorder(flux); var morceaux = [];
      dictee = { pour: 'formulaire', mode: 'son', rec: rec, timer: null };
      var d = dictee;
      rec.ondataavailable = function (ev) { if (ev.data && ev.data.size) morceaux.push(ev.data); };
      rec.onstop = function () {
        flux.getTracks().forEach(function (x) { x.stop(); });
        clearTimeout(d.timer); if (dictee === d) dictee = null;
        if (!morceaux.length) { afficher(); return; }
        var id = uuid();
        ecrire('sons', { uuid: id, element: cible.uuid, type: cible.type, blob: new Blob(morceaux, { type: rec.mimeType || 'audio/webm' }), le: new Date().toISOString() }).then(function () {
          cible.sons = cible.sons || []; cible.sons.push(id);
          compris = { uuid: cible.uuid, type: 'ok', texte: 'Pas de réseau : le son est gardé. Validez, il sera envoyé au retour du réseau.' };
          if (t === cible) afficher();
        });
      };
      rec.start();
      d.timer = setTimeout(function () { if (rec.state !== 'inactive') rec.stop(); }, 90000);   // 1 min 30 au plus
      afficher();
    }).catch(function () { window.alert('Le micro est refusé. Autorisez-le dans les réglages du navigateur, ou tapez les informations.'); });
  }

  // Au retour du réseau : les phrases gardées sont comprises, les sons sont envoyés.
  function traiterAttentes() {
    var chaine = Promise.resolve();
    elements.forEach(function (e) {
      (e.dictees_attente || []).slice().forEach(function (d) {
        chaine = chaine.then(function () {
          e.dictees_attente = e.dictees_attente.filter(function (x) { return x !== d; });
          var avant = (e.dictees_attente || []).length;
          return comprendrePhrase(e, d.texte).then(function () {
            if ((e.dictees_attente || []).length > avant) throw new Error('reseau');   // remise en attente : on arrête
            return ecrire('elements', e);
          });
        });
      });
      (e.sons || []).slice().forEach(function (sid) {
        chaine = chaine.then(function () { return lire('sons', sid); }).then(function (son) {
          if (!son) { e.sons = e.sons.filter(function (x) { return x !== sid; }); return ecrire('elements', e); }
          var fd = new FormData();
          fd.append('type', e.type); fd.append('element_uuid', e.uuid); fd.append('uuid', sid); fd.append('son', son.blob, sid + '.webm');
          return fetch(api('api-dictee-audio'), { method: 'POST', credentials: 'same-origin', headers: { 'X-MIA': '1' }, body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) {
              if (!j.ok) return;
              e.sons = e.sons.filter(function (x) { return x !== sid; });
              var suite = j.texte ? comprendrePhrase(e, j.texte) : Promise.resolve(e.note_son = 'Son envoyé au bureau. Complétez les champs à la main ou dictez à nouveau.');
              return suite.then(function () { return effacer('sons', sid); }).then(function () { return ecrire('elements', e); });
            });
        });
      });
    });
    return chaine.catch(function () { /* pas de réseau : on réessaiera */ }).then(rechargerElements);
  }

  /* ================= Discuter avec Mia (fiche 13) ================= */
  function chargerConversation() {
    if (!navigator.onLine) return;
    fetch(api('api-discuter'), { credentials: 'same-origin', headers: { 'X-MIA': '1' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.ok) { conv.messages = j.messages.map(function (m) { return { auteur: m.auteur, message: m.message }; }); conv.formulaires = []; conv.charge = true; if (ecran().nom === 'discuter') afficher(); }
    }).catch(function () {});
  }
  function envoyerQuestion() {
    var q = conv.brouillon.trim();
    if (!q || conv.attente) return;
    if (!navigator.onLine) { message = { type: 'erreur', texte: 'Mia a besoin du réseau pour répondre.' }; afficher(); return; }
    conv.messages.push({ auteur: 'utilisateur', message: q }); conv.brouillon = ''; conv.attente = true; afficher();
    postJson('api-discuter', { question: q }).then(function (r) {
      conv.attente = false;
      if (!r.ok) { conv.messages.push({ auteur: 'mia', message: r.erreur || 'Je n\'ai pas compris.' }); }
      else {
        var i = r.formulaire ? conv.formulaires.push(r.formulaire) - 1 : null;
        conv.messages.push({ auteur: 'mia', message: r.reponse, formulaire: i });
      }
      if (ecran().nom === 'discuter') { afficher(); window.scrollTo(0, document.body.scrollHeight); }
    }).catch(function () { conv.attente = false; conv.messages.push({ auteur: 'mia', message: 'Pas de réponse. Vérifiez le réseau.' }); afficher(); });
  }
  function demarrerDicteeMia() {
    if (!Reco || !navigator.onLine) { window.alert(navigator.onLine ? 'Ce navigateur ne sait pas écouter. Tapez votre question.' : 'Mia a besoin du réseau pour répondre.'); return; }
    conv.brouillon = '';
    ecouter('mia', function (phrase) { conv.brouillon = (conv.brouillon ? conv.brouillon + ' ' : '') + phrase; var q = document.getElementById('m-question'); if (q) q.value = conv.brouillon; });
  }
  // Mia a préparé un formulaire : on l'ouvre rempli, le chauffeur vérifie et valide lui-même.
  function ouvrirFormulaire(i) {
    var f = conv.formulaires[i]; if (!f || !L) return;
    var fab = { travail: nouveauTravail, prestation: nouvellePrestation, entretien: nouvelEntretien, plein: nouveauPlein, devis: nouveauDevis }[f.type];
    if (!fab || (f.type === 'devis' && !PEUT_DEVIS)) return;
    t = fab(); tAvant = JSON.stringify(t);
    appliquer(t, f.champs);
    t.dictees = [{ texte: f.texte, le: new Date().toISOString(), source: f.source, champs: f.champs, langue: 'fr-BE' }];
    if (f.non_trouves && f.non_trouves.length) message = { type: 'erreur', texte: f.non_trouves.join(' ; ') + '.' };
    ouvrir(f.type, { existant: false });
  }
  function vueDiscuter() {
    var ecoute = dictee && dictee.pour === 'mia';
    var h = entete('Discuter avec Mia') + bandeauMessage();
    if (!enLigne) h += '<p class="m-horsreseau">Hors réseau : Mia ne peut pas répondre.</p>';
    h += '<div class="m-bulles" aria-live="polite">';
    if (!conv.messages.length) h += '<p class="m-doux">Exemples : « Quand est la prochaine vidange du Case ? », « Quel réglage pour la herse ? », « Prépare un plein de 120 litres pour le Fendt 724 ».</p>';
    conv.messages.forEach(function (m) {
      h += '<div class="m-bulle m-bulle-' + (m.auteur === 'mia' ? 'mia' : 'moi') + '">' + esc(m.message).replace(/\n/g, '<br>') +
        (m.formulaire != null ? '<button class="m-bouton m-bouton-jaune m-petit" data-a="ouvrir_formulaire" data-i="' + m.formulaire + '">Ouvrir le formulaire</button>' : '') + '</div>';
    });
    if (conv.attente) h += '<div class="m-bulle m-bulle-mia m-doux">…</div>';
    h += '</div><p class="m-doux">Mia lit seulement ce que le bureau autorise. Elle ne valide jamais rien.</p>';
    h += '<div class="m-bas m-bas-question"><textarea id="m-question" class="m-input" rows="2" data-champ="question" maxlength="1000" placeholder="Votre question…">' + esc(conv.brouillon) + '</textarea>' +
      '<button class="m-bouton m-micro' + (ecoute ? ' m-ecoute' : '') + '" data-a="micro_mia" aria-label="' + (ecoute ? 'Arrêter' : 'Parler') + '">' + (ecoute ? '■' : '🎤') + '</button>' +
      '<button class="m-bouton m-bouton-jaune" data-a="envoyer_question">Envoyer</button></div>';
    return h;
  }

  /* ================= Navigation ================= */
  function ouvrir(nom, params) {
    pile.push(Object.assign({ nom: nom }, params || {}));
    history.pushState({ n: pile.length }, '');
    afficher(); window.scrollTo(0, 0);
  }
  function retour() { history.back(); }
  window.addEventListener('popstate', function () {
    var haut = pile[pile.length - 1];
    if (dictee) arreterDictee();
    if (haut && FORMULAIRES.indexOf(haut.nom) >= 0 && t && JSON.stringify(t) !== tAvant) {
      if (!window.confirm(haut.existant ? 'Abandonner les changements ?' : 'Abandonner ' + NOMS[haut.nom] + ' ?')) {
        history.pushState({ n: pile.length }, ''); return;
      }
    }
    if (pile.length > 1) pile.pop();
    if (FORMULAIRES.indexOf(pile[pile.length - 1].nom) < 0 && !estSousEcran(pile[pile.length - 1].nom)) t = null;
    afficher();
  });
  function estSousEcran(n) { return ['heures', 'client', 'nouveau_client', 'tracteur', 'outil', 'quantite', 'option', 'parcelles', 'nouvelle_parcelle', 'produits', 'produits_cat', 'remarque', 'photos', 'materiel'].indexOf(n) >= 0; }
  function ecran() { return pile[pile.length - 1]; }

  /* ================= Affichage ================= */
  function entete(titre, droite) {
    return '<header class="m-entete"><button class="m-retour" data-a="retour" aria-label="Retour">‹</button><h1>' + esc(titre) + '</h1>' + (droite || '') + '</header>';
  }
  function badge(e) {
    var m = manques(e);
    return m.length ? '<span class="m-etat m-etat-rouge">À compléter</span>' : '<span class="m-etat m-etat-vert">Complet</span>';
  }
  function ligne(action, nom, valeur, obligatoireVide, extra) {
    var mid = /data-id="(\d+)"/.exec(extra || ''); var cle = action + (mid ? mid[1] : '');
    var flash = flashes[cle]; if (flash) delete flashes[cle];
    return '<button class="m-ligne' + (obligatoireVide ? ' m-ligne-vide' : '') + (flash ? ' m-flash' : '') + '" data-a="' + action + '"' + (extra || '') + '>' +
      '<span class="m-ligne-nom">' + esc(nom) + '</span>' +
      '<span class="m-ligne-val">' + (valeur ? valeur : (obligatoireVide ? 'à remplir' : '<span class="m-doux">—</span>')) + '</span>' +
      '<span class="m-chevron" aria-hidden="true">›</span></button>';
  }
  function bandeauMessage() {
    if (!message) return '';
    var h = '<p class="m-message m-message-' + message.type + '" role="status">' + esc(message.texte) + '</p>';
    message = null; return h;
  }

  var vues = {};
  vues.discuter = vueDiscuter;   // fiche 13

  vues.accueil = function () {
    var rouges = elements.filter(function (e) { return e.etat === 'en_cours' && manques(e).length; }).length;
    var verts = elements.filter(function (e) { return e.etat === 'en_cours' && !manques(e).length; }).length;
    var attente = elements.filter(function (e) { return e.etat !== 'en_cours'; }).length;
    return '<header class="mobile-entete"><p class="mobile-bonjour">Bonjour ' + esc(PRENOM) + '</p><p class="date-du-jour">' + esc(new Date().toLocaleDateString('fr-BE', { weekday: 'long', day: 'numeric', month: 'long' })) + '</p></header>' +
      bandeauMessage() +
      '<nav class="mobile-boutons" aria-label="Actions">' +
      '<button class="gros-bouton gros-bouton-jaune" data-a="volet">Nouveau</button>' +
      '<button class="gros-bouton" data-a="discuter">Discuter avec Mia</button>' +
      '<button class="gros-bouton" data-a="encours">En cours' +
      (rouges ? ' <span class="m-pastille m-pastille-rouge" aria-label="' + rouges + ' à compléter">' + rouges + '</span>' : '') +
      (verts ? ' <span class="m-pastille m-pastille-verte" aria-label="' + verts + ' prêts à envoyer">' + verts + '</span>' : '') +
      (attente ? ' <span class="m-pastille m-pastille-attente" aria-label="' + attente + ' en attente de réseau">' + attente + '</span>' : '') +
      '</button></nav>' +
      chargeMobile() + carteProchain() +
      '<footer class="mobile-pied">' + (enLigne ? '' : '<p class="m-horsreseau">Hors réseau</p>') +
      (!L ? '<p class="m-doux">Listes pas encore chargées : connectez-vous une fois au réseau.</p>' : '') +
      '<button class="lien-bouton" data-a="deconnecter">Se déconnecter</button></footer>' +
      (ecran().volet ? voletNouveau() : '');
  };
  function chargeMobile() {
    var c = L && L.charge;
    if (!c) return '';
    var pos = Math.max(0, Math.min(100, c.pct));
    return '<section class="m-charge" aria-label="Charge du jour"><p>Charge du jour <strong>' + c.pct + ' %</strong> · ' + c.roulent + ' tracteur' + (c.roulent > 1 ? 's' : '') + ' sur ' + c.total + '</p>' +
      '<div class="charge-barre" style="background:linear-gradient(90deg,#6FCF73 0%,#6FCF73 ' + c.orange + '%,#FFB020 ' + c.orange + '%,#FFB020 ' + c.rouge + '%,#FF5A5F ' + c.rouge + '%,#FF5A5F 100%)"><span class="charge-curseur" style="left:' + pos + '%"></span></div></section>';
  }
  /* ================= Planning (fiche 15) ================= */
  // vusPlanning : la version (modifie_le) de chaque chantier que le chauffeur a déjà vue. Changée depuis : étiquette « modifié ».
  function chantiers() { return (L && L.planning) || []; }
  function chantier(id) { return chantiers().filter(function (c) { return c.id === id; })[0] || null; }
  function chantierCommence(id) {
    return elements.some(function (e) { return e.planning_id === id; }) || envoyesLocaux.some(function (x) { return x.planning_id === id; });
  }
  function retenirNouveauxChantiers() {
    var change = false;
    chantiers().forEach(function (c) { if (!(c.id in vusPlanning)) { vusPlanning[c.id] = c.modifie_le; change = true; } });
    if (change) ecrire('cle', vusPlanning, 'planning_vus');
  }
  function modifie(c, vus) { return (vus || vusPlanning)[c.id] && (vus || vusPlanning)[c.id] !== c.modifie_le; }
  function marquerVus(liste) {
    liste.forEach(function (c) { vusPlanning[c.id] = c.modifie_le; });
    return ecrire('cle', vusPlanning, 'planning_vus');
  }
  function prochainChantier() {
    var auj = dateIso(new Date());
    return chantiers().filter(function (c) { return c.mien && c.date >= auj && !chantierCommence(c.id); })[0] || null;
  }
  function nomsParcelles(c) {
    return (c.parcelles || []).map(function (pid) { var p = L.parcelles.filter(function (x) { return x.id === pid; })[0]; return p ? p.nom : null; }).filter(Boolean);
  }
  function jourPlan(iso) {
    var auj = dateIso(new Date()); var dem = dateIso(new Date(Date.now() + 86400000));
    if (iso === auj) return "Aujourd'hui"; if (iso === dem) return 'Demain';
    return ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'][new Date(iso + 'T12:00:00').getDay()] + ' ' + dateFr(iso);
  }
  function detailChantier(c, vus) {
    var parc = nomsParcelles(c);
    return '<p class="m-chantier-heure">' + esc(jourPlan(c.date)) + ' · ' + esc(c.debut) + '–' + esc(c.fin) + (modifie(c, vus) ? ' <span class="m-nouveau">modifié</span>' : '') + '</p>' +
      '<p class="m-chantier-client">' + esc(c.client) + '</p>' +
      '<p>' + esc(c.outil) + (c.tracteur ? ' · ' + esc(c.tracteur) : '') + '</p>' +
      (parc.length ? '<p class="m-doux">' + esc(parc.join(', ')) + '</p>' : '') +
      (c.consignes ? '<p class="m-consignes">' + esc(c.consignes) + '</p>' : '');
  }
  function carteProchain() {
    if (!L) return '';
    var c = prochainChantier();
    var lien = '<button class="lien-bouton m-lien-planning" data-a="mon_planning">Mon planning' + (chantiers().some(function (x) { return modifie(x); }) ? ' <span class="m-nouveau">modifié</span>' : '') + '</button>';
    if (!c) return '<section class="m-chantier m-chantier-vide" aria-label="Planning"><p class="m-doux">Pas de chantier prévu pour vous.</p>' + lien + '</section>';
    return '<section class="m-chantier" aria-label="Prochain chantier"><h2 class="m-titre">Prochain chantier</h2>' + detailChantier(c) +
      '<button class="gros-bouton gros-bouton-jaune m-commencer" data-a="commencer" data-id="' + c.id + '">Commencer</button>' + lien + '</section>';
  }
  vues.planning = function () {
    var vus = ecran().vus || vusPlanning;
    var liste = chantiers(); var h = entete('Mon planning');
    if (!liste.length) return h + '<p class="m-doux">Aucun chantier sur les 7 prochains jours.</p>';
    var jour = '';
    liste.forEach(function (c) {
      if (c.date !== jour) { jour = c.date; h += '<h2 class="m-titre">' + esc(jourPlan(c.date)) + '</h2>'; }
      var fait = chantierCommence(c.id);
      h += '<div class="m-chantier' + (c.mien ? '' : ' m-chantier-autre') + '">' + (c.mien ? '' : '<p class="m-sous">' + esc(c.ouvrier) + '</p>') + detailChantier(c, vus) +
        (c.mien && !fait ? '<button class="m-bouton m-bouton-jaune" data-a="commencer" data-id="' + c.id + '">Commencer</button>' : '') +
        (fait ? '<p class="m-doux">Commencé sur ce téléphone.</p>' : '') + '</div>';
    });
    return h;
  };
  // « Commencer » : le formulaire Travail arrive déjà rempli (client, outil, tracteur, options, parcelles, début maintenant).
  function commencer(id) {
    var c = chantier(id);
    if (!c) return;
    var e = nouveauTravail();
    e.planning_id = c.id;
    if (L.clients.some(function (x) { return x.id === c.client_id; })) e.client_id = c.client_id;
    if (c.tracteur_id && tracteur(c.tracteur_id)) e.tracteur_id = c.tracteur_id;
    if (outil(c.outil_id)) {
      e.outil_id = c.outil_id; e.options = {};
      optionsParDefaut(e);
      Object.keys(c.options || {}).forEach(function (lid) { e.options[lid] = c.options[lid]; });
    }
    e.parcelles = (c.parcelles || []).map(function (pid) { return L.parcelles.filter(function (p) { return p.id === pid; })[0]; }).filter(Boolean)
      .map(function (p) { return { id: p.id, uuid: null, nom: p.nom, surface_ha: p.surface_ha, culture: p.culture }; });
    recalculer(e);
    marquerVus([c]);
    t = e; tAvant = JSON.stringify(t); ouvrir('travail', { existant: false });
  }
  // Règle 3 : sans « Commencer », le client et l'outil du chantier du jour sont mis en tête.
  function chantiersDuJour() { var auj = dateIso(new Date()); return chantiers().filter(function (c) { return c.mien && c.date === auj; }); }

  function voletNouveau() {
    var choix = [['travail', 'Travail', true], ['entretien', 'Entretien', !!(L && L.entretiens_types)], ['prestation', 'Prestation', true], ['plein', 'Plein carburant', !!(L && L.citernes && L.citernes.length)]];
    if (PEUT_DEVIS) choix.push(['devis', 'Devis', true]);
    return '<div class="m-voile" data-a="fermer_volet"></div><div class="m-volet" role="dialog" aria-label="Nouveau">' +
      choix.map(function (c) { return '<button class="gros-bouton' + (c[0] === 'travail' ? ' gros-bouton-jaune' : '') + '"' + (c[2] ? ' data-a="nouveau_' + c[0] + '"' : ' disabled') + '>' + esc(c[1]) + (c[2] ? '' : ' <span class="m-bientot">bientôt</span>') + '</button>'; }).join('') +
      '<button class="lien-bouton m-annuler" data-a="fermer_volet">Annuler</button></div>';
  }

  vues.travail = function () {
    recalculer(t);
    var o = outil(t.outil_id); var c = clientDe(t); var tr = tracteur(t.tracteur_id);
    var d = dureeMin(t); var ha = hectares(t);
    var h = entete('Travail', badge(t)) + bandeauMessage();
    if (t.erreur) h += '<p class="m-message m-message-erreur">' + esc(t.erreur) + '</p>';
    var ch = t.planning_id ? chantier(t.planning_id) : null;
    if (ch && ch.consignes) h += '<p class="m-consignes">Consignes : ' + esc(ch.consignes) + '</p>';
    var heures = esc(jourTexte(t.date)) + ' · ' + esc(t.debut || '?') + ' → ' + (t.fin ? esc(t.fin) + (t.fin_lendemain ? ' (lendemain)' : '') : '<span class="m-rouge">fin ?</span>') + (d != null && !finAvantDebut(t) ? ' · ' + dureeTexte(d) : '');
    if (finAvantDebut(t)) heures += '<br><span class="m-rouge">La fin est avant le début</span>';
    h += '<div class="m-lignes">';
    h += ligne('heures', 'Heures', heures, !t.debut || !t.fin || finAvantDebut(t));
    h += ligne('client', 'Client', c ? esc(c.nom) + (c.nouveau ? ' <span class="m-nouveau">nouveau</span>' : '') : '', !c);
    h += ligne('tracteur', 'Tracteur', tr ? esc(tr.nom) : '', false);
    h += ligne('outil', 'Outil', o ? esc(o.nom) : '', !o);
    if (o) {
      o.quantites.forEach(function (q) {
        var v = t.quantites[q.id];
        h += ligne('quantite', 'Quantité ' + q.unite, v && v.valeur != null ? nbLibre(v.valeur) + ' ' + esc(q.unite) : '', q.obligatoire && !(v && v.valeur > 0), ' data-id="' + q.id + '"');
      });
      o.listes.forEach(function (l) {
        var v = l.valeurs.filter(function (x) { return x.id === t.options[l.id]; })[0];
        h += ligne('option', l.libelle, v ? esc(v.libelle) : '', l.obligatoire && !v, ' data-id="' + l.id + '"');
      });
    }
    h += ligne('parcelles', 'Parcelles', t.parcelles.length ? t.parcelles.length + (t.parcelles.length > 1 ? ' parcelles · ' : ' parcelle · ') + nb(ha) + ' ha' : (c ? '' : '<span class="m-doux">choisir d\'abord le client</span>'), false);
    h += ligne('produits', 'Produits', t.produits.length ? t.produits.map(function (p) { return esc(p.nom); }).join(', ') : '', false);
    h += ligne('remarque', 'Remarque', t.remarque ? esc(t.remarque.length > 60 ? t.remarque.slice(0, 60) + '…' : t.remarque) : '', false);
    h += ligne('photos', 'Photo', t.photos.length ? t.photos.length + ' photo' + (t.photos.length > 1 ? 's' : '') : '', false);
    h += '</div>';
    h += '' + basFormulaire() + '';
    return h;
  };

  vues.prestation = function () {
    var d = dureeMin(t); var auj = dateIso(new Date()); var hier = dateIso(new Date(Date.now() - 86400000));
    var heure = function (nom, val) {
      return '<div class="m-heure"><label class="m-etiquette" for="h-' + nom + '">' + (nom === 'debut' ? 'Début' : 'Fin') + '</label>' +
        '<div class="m-heure-ligne"><button class="m-bouton m-petit" data-a="decaler" data-champ="' + nom + '" data-min="-15">−15 min</button>' +
        '<input id="h-' + nom + '" class="m-input m-input-heure" type="time" step="300" value="' + esc(val) + '" data-champ="' + nom + '">' +
        '<button class="m-bouton m-petit" data-a="decaler" data-champ="' + nom + '" data-min="15">+15 min</button></div>' +
        (nom === 'fin' ? '<button class="m-bouton m-maintenant" data-a="maintenant" data-champ="fin">Maintenant</button>' : '') + '</div>';
    };
    var h = entete('Prestation', badge(t)) + bandeauMessage();
    if (t.erreur) h += '<p class="m-message m-message-erreur">' + esc(t.erreur) + '</p>';
    h += '<div class="m-choix-ligne">' +
      '<button class="m-bouton' + (t.date === auj ? ' m-actif' : '') + '" data-a="date" data-val="' + auj + '">Aujourd\'hui</button>' +
      '<button class="m-bouton' + (t.date === hier ? ' m-actif' : '') + '" data-a="date" data-val="' + hier + '">Hier</button>' +
      '<label class="m-bouton m-date' + (t.date !== auj && t.date !== hier ? ' m-actif' : '') + '">' + (t.date !== auj && t.date !== hier ? dateFr(t.date) : 'Autre date') +
      '<input type="date" class="m-date-input" value="' + esc(t.date) + '" max="' + auj + '" data-champ="date"></label></div>';
    h += heure('debut', t.debut);
    if (t.debut_auto && t.debut) h += '<p class="m-doux">Début repris de votre premier travail du jour.</p>';
    h += heure('fin', t.fin);
    h += '<label class="m-case"><input type="checkbox" data-champ="fin_lendemain"' + (t.fin_lendemain ? ' checked' : '') + '> Fin le lendemain (nuit)</label>';
    if (finAvantDebut(t)) h += '<p class="m-message m-message-erreur">La fin est avant le début.</p>';
    ['pause', 'panne', 'entretien'].forEach(function (k) {
      h += '<div class="m-arret"><span>' + esc(L.arrets[k]) + '</span><button class="m-bouton m-petit" data-a="arret" data-k="' + k + '" data-min="-15">−15</button><strong>' + dureeTexte(t.arrets[k]) + '</strong><button class="m-bouton m-petit" data-a="arret" data-k="' + k + '" data-min="15">+15</button></div>';
    });
    h += '<label class="m-etiquette" for="p-commentaire">Commentaire</label><textarea id="p-commentaire" class="m-input m-texte m-texte-court" data-champ="commentaire" maxlength="2000">' + esc(t.commentaire) + '</textarea>';
    h += '<p class="m-duree" aria-live="polite">' + (d != null && !finAvantDebut(t) ? dureeTexte(d) : '–') + '</p>';
    h += '<p class="m-doux" style="text-align:center">Durée = fin − début − pause.</p>';
    h += '' + basFormulaire() + '';
    return h;
  };

  vues.entretien = function () {
    var m = materielDe(t.materiel); var d = dureeMin(t);
    var h = entete('Entretien', badge(t)) + bandeauMessage();
    if (t.erreur) h += '<p class="m-message m-message-erreur">' + esc(t.erreur) + '</p>';
    var heures = esc(jourTexte(t.date)) + ' · ' + esc(t.debut || '?') + ' → ' + (t.fin ? esc(t.fin) : '<span class="m-rouge">fin ?</span>') + (d != null && !finAvantDebut(t) ? ' · ' + dureeTexte(d) : '');
    if (finAvantDebut(t)) heures += '<br><span class="m-rouge">La fin est avant le début</span>';
    h += '<div class="m-lignes">';
    h += ligne('heures', 'Heures', heures, !t.debut || !t.fin || finAvantDebut(t));
    h += ligne('materiel', 'Matériel', m ? esc(m.nom) : '', !m);
    if (m && m.sorte === 'tracteur') h += '<label class="m-etiquette">Compteur (h)<input class="m-input" inputmode="decimal" value="' + esc(t.compteur) + '" data-champ="compteur" placeholder="facultatif"></label>';
    h += '</div><p class="m-etiquette" id="m-type-titre">Type' + (!t.type_id ? ' <span class="m-rouge">à choisir</span>' : '') + '</p><div class="m-liste" role="group" aria-labelledby="m-type-titre">';
    var plan = planDe(t.materiel);
    var types = (L.entretiens_types || []).slice().sort(function (a, b) {
      var pa = plan.filter(function (p) { return p.type_id === a.id; })[0], pb = plan.filter(function (p) { return p.type_id === b.id; })[0];
      var rang = function (p) { return p ? (p.du ? 0 : p.bientot ? 1 : 2) : 3; };
      return rang(pa) - rang(pb);
    });
    types.forEach(function (x) {
      var p = plan.filter(function (y) { return y.type_id === x.id; })[0];
      h += '<button class="m-choix' + (t.type_id === x.id ? ' m-actif' : '') + '" data-a="choisir_type_entretien" data-id="' + x.id + '">' + esc(x.nom) +
        (p && p.du ? ' <span class="m-sous m-rouge">dû</span>' : p && p.bientot ? ' <span class="m-sous">bientôt</span>' : p ? ' <span class="m-sous">au plan</span>' : '') + '</button>';
    });
    h += '</div><div class="m-lignes" style="margin-top:12px">';
    h += ligne('produits', 'Produits', t.produits.length ? t.produits.map(function (p) { return esc(p.nom) + (p.total != null ? ' ' + nbLibre(p.total) : ''); }).join(', ') : '', false);
    h += ligne('remarque', 'Remarque', t.remarque ? esc(t.remarque.length > 60 ? t.remarque.slice(0, 60) + '…' : t.remarque) : '', false);
    h += '</div>' + basFormulaire() + '';
    return h;
  };
  vues.devis = function () {
    var c = clientDe(t);
    var h = entete('Devis', badge(t)) + bandeauMessage();
    if (t.erreur) h += '<p class="m-message m-message-erreur">' + esc(t.erreur) + '</p>';
    h += '<p class="m-doux">Le bureau relit et complète le devis avant de l\'envoyer au client.</p>';
    h += '<div class="m-lignes">' + ligne('client', 'Client', c ? esc(c.nom) + (c.nouveau ? ' <span class="m-nouveau">nouveau</span>' : '') : '', !c) + '</div>';
    h += '<label class="m-etiquette">Travail demandé' + (!String(t.texte || '').trim() ? ' <span class="m-rouge">à remplir</span>' : '') +
      '<textarea class="m-input m-texte m-texte-court" data-champ="texte" maxlength="5000" placeholder="Déchaumage de 12 ha en septembre, deux passages… (le micro du clavier peut dicter)">' + esc(t.texte) + '</textarea></label>';
    h += '<label class="m-etiquette">Prix convenu (€ HTVA) <span class="m-doux">facultatif</span><input class="m-input" inputmode="decimal" value="' + esc(t.prix) + '" data-champ="prix"></label>';
    h += '<div class="m-lignes" style="margin-top:12px">' + ligne('remarque', 'Remarque', t.remarque ? esc(t.remarque.length > 60 ? t.remarque.slice(0, 60) + '…' : t.remarque) : '', false) + '</div>';
    h += '' + basFormulaire() + '';
    return h;
  };
  vues.materiel = function () {
    var h = entete('Matériel') + '<p class="m-etiquette">Tracteurs</p><div class="m-liste">';
    L.tracteurs.forEach(function (x) {
      var cle = 'tracteur:' + x.id; var du = planDe(cle).some(function (p) { return p.du; });
      h += '<button class="m-choix' + (t.materiel === cle ? ' m-actif' : '') + '" data-a="choisir_materiel" data-val="' + cle + '">' + esc(x.nom) + (x.recent ? ' <span class="m-sous">récent</span>' : '') + (du ? ' <span class="m-sous m-rouge">entretien dû</span>' : '') + '</button>';
    });
    h += '</div><p class="m-etiquette">Outils</p><div class="m-liste">';
    L.outils.forEach(function (x) {
      var cle = 'outil:' + x.id; var du = planDe(cle).some(function (p) { return p.du; });
      h += '<button class="m-choix' + (t.materiel === cle ? ' m-actif' : '') + '" data-a="choisir_materiel" data-val="' + cle + '">' + esc(x.nom) + (du ? ' <span class="m-sous m-rouge">entretien dû</span>' : '') + '</button>';
    });
    return h + '</div>';
  };
  vues.plein = function () {
    var auj = dateIso(new Date()); var hier = dateIso(new Date(Date.now() - 86400000)); var tr = tracteur(t.tracteur_id);
    var h = entete('Plein carburant', badge(t)) + bandeauMessage();
    if (t.erreur) h += '<p class="m-message m-message-erreur">' + esc(t.erreur) + '</p>';
    h += '<div class="m-choix-ligne">' +
      '<button class="m-bouton' + (t.date === auj ? ' m-actif' : '') + '" data-a="date" data-val="' + auj + '">Aujourd\'hui</button>' +
      '<button class="m-bouton' + (t.date === hier ? ' m-actif' : '') + '" data-a="date" data-val="' + hier + '">Hier</button>' +
      '<label class="m-bouton m-date' + (t.date !== auj && t.date !== hier ? ' m-actif' : '') + '">' + (t.date !== auj && t.date !== hier ? dateFr(t.date) : 'Autre date') +
      '<input type="date" class="m-date-input" value="' + esc(t.date) + '" max="' + auj + '" data-champ="date"></label></div>';
    h += '<div class="m-lignes" style="margin-top:12px">' + ligne('tracteur', 'Tracteur', tr ? esc(tr.nom) : '', !tr) + '</div>';
    h += '<label class="m-etiquette">Litres<input id="p-litres" class="m-input m-input-heure" inputmode="decimal" value="' + esc(t.litres) + '" data-champ="litres" placeholder="0"></label>';
    h += '<p class="m-etiquette" id="m-citerne-titre">Citerne' + (!t.citerne_id ? ' <span class="m-rouge">à choisir</span>' : '') + '</p><div class="m-liste" role="group" aria-labelledby="m-citerne-titre">';
    (L.citernes || []).forEach(function (c) { h += '<button class="m-choix' + (t.citerne_id === c.id ? ' m-actif' : '') + '" data-a="choisir_citerne" data-id="' + c.id + '">' + esc(c.nom) + ' <span class="m-sous">' + esc(c.carburant) + '</span></button>'; });
    h += '</div><label class="m-etiquette">Compteur (h) <span class="m-doux">conseillé, pour la consommation</span><input class="m-input" inputmode="decimal" value="' + esc(t.compteur) + '" data-champ="compteur"></label>';
    h += '' + basFormulaire() + '';
    return h;
  };

  vues.heures = function () {
    var d = dureeMin(t); var auj = dateIso(new Date()); var hier = dateIso(new Date(Date.now() - 86400000));
    var heure = function (nom, val) {
      return '<div class="m-heure"><label class="m-etiquette" for="h-' + nom + '">' + (nom === 'debut' ? 'Début' : 'Fin') + '</label>' +
        '<div class="m-heure-ligne"><button class="m-bouton m-petit" data-a="decaler" data-champ="' + nom + '" data-min="-15">−15 min</button>' +
        '<input id="h-' + nom + '" class="m-input m-input-heure" type="time" step="300" value="' + esc(val) + '" data-champ="' + nom + '">' +
        '<button class="m-bouton m-petit" data-a="decaler" data-champ="' + nom + '" data-min="15">+15 min</button></div>' +
        '<button class="m-bouton m-maintenant" data-a="maintenant" data-champ="' + nom + '">Maintenant</button></div>';
    };
    var totalArrets = Object.keys(t.arrets || {}).reduce(function (s, k) { return s + t.arrets[k]; }, 0);
    var h = entete('Heures');
    h += '<div class="m-choix-ligne">' +
      '<button class="m-bouton' + (t.date === auj ? ' m-actif' : '') + '" data-a="date" data-val="' + auj + '">Aujourd\'hui</button>' +
      '<button class="m-bouton' + (t.date === hier ? ' m-actif' : '') + '" data-a="date" data-val="' + hier + '">Hier</button>' +
      '<label class="m-bouton m-date' + (t.date !== auj && t.date !== hier ? ' m-actif' : '') + '">' + (t.date !== auj && t.date !== hier ? dateFr(t.date) : 'Autre date') +
      '<input type="date" class="m-date-input" value="' + esc(t.date) + '" max="' + auj + '" data-champ="date"></label></div>';
    h += heure('debut', t.debut) + heure('fin', t.fin);
    h += '<label class="m-case"><input type="checkbox" data-champ="fin_lendemain"' + (t.fin_lendemain ? ' checked' : '') + '> Fin le lendemain (travail de nuit)</label>';
    if (finAvantDebut(t)) h += '<p class="m-message m-message-erreur">La fin est avant le début.</p>';
    if (t.type === 'travail') {
    h += '<details class="m-details" data-details="arrets"' + (totalArrets || ecran().arrets ? ' open' : '') + '><summary class="m-ligne"><span class="m-ligne-nom">Arrêts</span><span class="m-ligne-val">' + (totalArrets ? dureeTexte(totalArrets) : 'aucun') + '</span></summary>';
    Object.keys(L.arrets).forEach(function (k) {
      h += '<div class="m-arret"><span>' + esc(L.arrets[k]) + '</span><button class="m-bouton m-petit" data-a="arret" data-k="' + k + '" data-min="-15">−15</button><strong>' + dureeTexte(t.arrets[k]) + '</strong><button class="m-bouton m-petit" data-a="arret" data-k="' + k + '" data-min="15">+15</button></div>';
    });
    h += '<p class="m-doux">La pause est retirée de la durée. La panne ne l\'est pas.</p></details>';
    h += '<details class="m-details" data-details="compteur"' + (t.compteur_debut || t.compteur_fin || ecran().compteur ? ' open' : '') + '><summary class="m-ligne"><span class="m-ligne-nom">Compteur</span><span class="m-ligne-val">' + (t.compteur_debut || t.compteur_fin ? esc(t.compteur_debut) + ' → ' + esc(t.compteur_fin) : '<span class="m-doux">facultatif</span>') + '</span></summary>' +
      '<div class="m-deux"><label class="m-etiquette">Début<input class="m-input" inputmode="decimal" value="' + esc(t.compteur_debut) + '" data-champ="compteur_debut"></label>' +
      '<label class="m-etiquette">Fin<input class="m-input" inputmode="decimal" value="' + esc(t.compteur_fin) + '" data-champ="compteur_fin"></label></div></details>';
    }
    h += '<p class="m-duree" aria-live="polite">' + (d != null && !finAvantDebut(t) ? dureeTexte(d) : '–') + '</p>';
    h += '<div class="m-bas"><button class="m-bouton m-bouton-jaune" data-a="retour">OK</button></div>';
    return h;
  };

  vues.client = function () {
    var q = ecran().q || ''; var nq = q.toLowerCase();
    var liste = clientsTous();
    var h = entete('Client') + '<input class="m-input m-recherche" type="search" placeholder="Rechercher un client…" value="' + esc(q) + '" data-champ="recherche" autocomplete="off">';
    h += '<button class="m-bouton m-ajout" data-a="nouveau_client">+ Nouveau client</button>';
    var choisi = clientDe(t);
    var bouton = function (c) {
      return '<button class="m-choix' + (choisi && choisi.cle === c.cle ? ' m-actif' : '') + '" data-a="choisir_client" data-cle="' + esc(c.cle) + '">' + esc(c.nom) +
        (c.localite ? '<span class="m-sous">' + esc(c.localite) + '</span>' : '') + (c.nouveau ? ' <span class="m-nouveau">nouveau</span>' : '') + '</button>';
    };
    if (!nq) {
      var prevus = chantiersDuJour().map(function (c) { return liste.filter(function (x) { return x.id === c.client_id; })[0]; }).filter(Boolean)
        .filter(function (c, i, a) { return a.indexOf(c) === i; });
      if (prevus.length) h += '<h2 class="m-titre">Prévu aujourd\'hui</h2><div class="m-liste">' + prevus.map(bouton).join('') + '</div>';
      var rec = (L.clients_recents || []).map(function (id) { return liste.filter(function (c) { return c.id === id; })[0]; }).filter(Boolean);
      if (rec.length) h += '<h2 class="m-titre">Récents</h2><div class="m-liste">' + rec.map(bouton).join('') + '</div>';
      h += '<h2 class="m-titre">Tous</h2>';
    }
    var trouves = liste.filter(function (c) { return !nq || (c.nom + ' ' + (c.localite || '')).toLowerCase().indexOf(nq) >= 0; });
    h += '<div class="m-liste" id="liste-clients">' + trouves.slice(0, 150).map(bouton).join('') + '</div>';
    if (trouves.length > 150) h += '<p class="m-doux">Tapez quelques lettres pour voir les autres.</p>';
    if (!trouves.length) h += '<p class="m-doux">Aucun client trouvé. Créez-le avec « + Nouveau client ».</p>';
    return h;
  };
  vues.nouveau_client = function () {
    return entete('Nouveau client') + '<p class="m-doux">Le bureau le vérifiera. Vous pouvez l\'utiliser tout de suite.</p>' +
      '<label class="m-etiquette">Nom <span class="m-rouge">*</span><input class="m-input" id="nc-nom" maxlength="100" autocomplete="off"></label>' +
      '<label class="m-etiquette">Localité<input class="m-input" id="nc-localite" maxlength="100" autocomplete="off"></label>' +
      '<div class="m-bas"><button class="m-bouton m-bouton-jaune" data-a="creer_client">Créer et choisir</button></div>';
  };

  vues.tracteur = function () {
    var h = entete('Tracteur') + '<div class="m-liste">';
    h += '<button class="m-choix' + (!t.tracteur_id ? ' m-actif' : '') + '" data-a="choisir_tracteur" data-id="">Aucun tracteur</button>';
    L.tracteurs.forEach(function (x) {
      h += '<button class="m-choix' + (t.tracteur_id === x.id ? ' m-actif' : '') + '" data-a="choisir_tracteur" data-id="' + x.id + '">' + esc(x.nom) +
        (x.recent ? ' <span class="m-sous">récent</span>' : '') + (x.atelier ? ' <span class="m-sous m-rouge">à l\'atelier</span>' : '') + '</button>';
    });
    return h + '</div>';
  };
  vues.outil = function () {
    var q = (ecran().q || '').toLowerCase();
    var h = entete('Outil') + '<input class="m-input m-recherche" type="search" placeholder="Rechercher un outil…" value="' + esc(ecran().q || '') + '" data-champ="recherche" autocomplete="off"><div class="m-liste">';
    var tr = tracteur(t.tracteur_id);
    var liste = L.outils.slice();
    if (tr && tr.outil_habituel_id) liste.sort(function (a, b) { return (b.id === tr.outil_habituel_id) - (a.id === tr.outil_habituel_id); });
    var prevus = chantiersDuJour().filter(function (c) { return !t.client_id || c.client_id === t.client_id; }).map(function (c) { return c.outil_id; });
    if (prevus.length) liste.sort(function (a, b) { return (prevus.indexOf(b.id) >= 0) - (prevus.indexOf(a.id) >= 0); });
    liste.filter(function (o) { return !q || (o.nom + ' ' + o.type_travail).toLowerCase().indexOf(q) >= 0; }).forEach(function (o) {
      h += '<button class="m-choix' + (t.outil_id === o.id ? ' m-actif' : '') + '" data-a="choisir_outil" data-id="' + o.id + '">' + esc(o.nom) +
        '<span class="m-sous">' + esc(o.type_travail) + (prevus.indexOf(o.id) >= 0 ? ' · prévu aujourd\'hui' : tr && tr.outil_habituel_id === o.id ? ' · habituel' : '') + '</span></button>';
    });
    return h + '</div>';
  };
  vues.quantite = function () {
    var o = outil(t.outil_id); var q = o.quantites.filter(function (x) { return x.id === ecran().id; })[0];
    var v = t.quantites[q.id] || { valeur: null, manuel: false };
    var auto = q.type === 'surface' ? 'Total des parcelles cochées' : q.type === 'duree' ? 'Durée calculée' : null;
    var h = entete('Quantité ' + q.unite);
    h += '<div class="m-quantite"><button class="m-bouton m-plusmoins" data-a="pas" data-sens="-1" aria-label="Moins">−</button>' +
      '<input class="m-input m-input-grand" id="q-valeur" inputmode="decimal" value="' + esc(v.valeur == null ? '' : nbLibre(v.valeur)) + '" data-champ="quantite" aria-label="Quantité en ' + esc(q.unite) + '">' +
      '<button class="m-bouton m-plusmoins" data-a="pas" data-sens="1" aria-label="Plus">+</button></div>';
    h += '<p class="m-unite">' + esc(q.unite) + (q.obligatoire ? ' · obligatoire' : '') + '</p>';
    if (auto) h += '<p class="m-doux">' + esc(auto) + (v.manuel ? ' : vous avez tapé une valeur.' : ' : rempli tout seul.') + '</p>' + (v.manuel ? '<button class="m-bouton" data-a="auto">Revenir au calcul automatique</button>' : '');
    h += '<div class="m-bas"><button class="m-bouton m-bouton-jaune" data-a="retour">OK</button></div>';
    return h;
  };
  vues.option = function () {
    var o = outil(t.outil_id); var l = o.listes.filter(function (x) { return x.id === ecran().id; })[0];
    var h = entete(l.libelle) + '<div class="m-liste m-liste-grosse">';
    l.valeurs.forEach(function (v) { h += '<button class="m-choix' + (t.options[l.id] === v.id ? ' m-actif' : '') + '" data-a="choisir_option" data-id="' + v.id + '">' + esc(v.libelle) + '</button>'; });
    if (!l.obligatoire) h += '<button class="m-choix" data-a="choisir_option" data-id="">Aucune</button>';
    return h + '</div>';
  };
  vues.parcelles = function () {
    var liste = parcellesDuClient(t); var filtre = ecran().filtre || '';
    var cultures = [];
    liste.forEach(function (p) { if (p.culture && cultures.indexOf(p.culture) < 0) cultures.push(p.culture); });
    cultures.sort(function (a, b) { return a.localeCompare(b, 'fr'); });
    var coche = {}; t.parcelles.forEach(function (p) { coche[p.id ? 'p' + p.id : 'u' + p.uuid] = true; });
    var h = entete('Parcelles');
    if (cultures.length) {
      h += '<div class="m-filtres">' + [''].concat(cultures).map(function (c) { return '<button class="m-filtre' + (filtre === c ? ' m-actif' : '') + '" data-a="filtre" data-val="' + esc(c) + '">' + (c ? esc(c) : 'Tout') + '</button>'; }).join('') + '</div>';
    }
    var visibles = liste.filter(function (p) { return !filtre || p.culture === filtre; });
    if (!liste.length) h += '<p class="m-doux">Aucune parcelle.</p>';
    h += '<div class="m-liste">' + visibles.map(function (p) {
      return '<label class="m-coche"><input type="checkbox" data-a="cocher_parcelle" data-cle="' + esc(p.cle) + '"' + (coche[p.cle] ? ' checked' : '') + '>' +
        '<span>' + esc(p.nom) + (p.nouveau ? ' <span class="m-nouveau">nouveau</span>' : '') + '<span class="m-sous">' + (p.culture ? esc(p.culture) + ' · ' : '') + nb(p.surface_ha) + ' ha</span></span></label>';
    }).join('') + '</div>';
    h += '<button class="m-bouton m-ajout" data-a="nouvelle_parcelle">+ Nouvelle parcelle</button>';
    var ha = hectares(t);
    h += '<div class="m-bas m-total"><strong>' + (t.parcelles.length ? t.parcelles.length + (t.parcelles.length > 1 ? ' parcelles · ' : ' parcelle · ') + nb(ha) + ' ha' : 'Aucune parcelle') + '</strong><button class="m-bouton m-bouton-jaune" data-a="retour">OK</button></div>';
    return h;
  };
  vues.nouvelle_parcelle = function () {
    return entete('Nouvelle parcelle') + '<p class="m-doux">Pour ' + esc((clientDe(t) || {}).nom || '') + '. Le bureau la vérifiera.</p>' +
      '<label class="m-etiquette">Nom <span class="m-rouge">*</span><input class="m-input" id="np-nom" maxlength="100" autocomplete="off"></label>' +
      '<label class="m-etiquette">Surface en ha <span class="m-rouge">*</span><input class="m-input" id="np-surface" inputmode="decimal" autocomplete="off"></label>' +
      '<div class="m-bas"><button class="m-bouton m-bouton-jaune" data-a="creer_parcelle">Créer et cocher</button></div>';
  };
  vues.produits = function () {
    var h = entete('Produits');
    if (!L.produits.length) h += '<p class="m-doux">Aucun produit.</p>';
    h += '<div class="m-liste m-liste-grosse">' + L.produits.map(function (c) {
      var n = t.produits.filter(function (p) { return c.produits.some(function (x) { return x.id === p.produit_id; }); }).length;
      return '<button class="m-choix m-categorie" style="border-left-color:' + esc(c.couleur || '#B9BAB3') + '" data-a="categorie" data-id="' + c.id + '">' + esc(c.nom) + (n ? ' <span class="m-pastille m-pastille-verte">' + n + '</span>' : '') + '</button>';
    }).join('') + '</div>';
    h += '<div class="m-bas m-total"><strong>' + (t.produits.length ? t.produits.length + ' produit' + (t.produits.length > 1 ? 's' : '') : 'Aucun produit') + '</strong><button class="m-bouton m-bouton-jaune" data-a="retour">OK</button></div>';
    return h;
  };
  vues.produits_cat = function () {
    var c = L.produits.filter(function (x) { return x.id === ecran().id; })[0];
    var ha = hectares(t);
    var h = entete(c.nom) + '<div class="m-liste">';
    c.produits.forEach(function (p) {
      var choisi = t.produits.filter(function (x) { return x.produit_id === p.id; })[0];
      h += '<div class="m-produit"><label class="m-coche"><input type="checkbox" data-a="cocher_produit" data-id="' + p.id + '"' + (choisi ? ' checked' : '') + '><span>' + esc(p.nom) + '</span></label>';
      if (choisi) {
        if (!p.sans_dosage && ha > 0) {
          h += '<label class="m-etiquette">Dose (' + esc(p.unite_dosage) + ')<input class="m-input" inputmode="decimal" value="' + esc(choisi.dose == null ? '' : nbLibre(choisi.dose)) + '" data-champ="dose" data-id="' + p.id + '"></label>';
          h += '<p class="m-calcul">' + (choisi.dose != null ? nbLibre(choisi.dose) + ' ' + esc(p.unite_dosage) + ' × ' + nb(ha) + ' ha = ' : '') + '</p>';
        }
        var unite = String(p.unite_dosage || '').replace(/\/ha$/, '') || p.unite_stock;
        if (p.sans_dosage) unite = p.unite_stock;
        h += '<label class="m-etiquette">' + (ha > 0 && !p.sans_dosage ? 'Total' : 'Quantité totale') + ' (' + esc(unite) + ')<input class="m-input" inputmode="decimal" value="' + esc(choisi.total == null ? '' : nbLibre(choisi.total)) + '" data-champ="total" data-id="' + p.id + '"></label>';
      }
      h += '</div>';
    });
    h += '</div><div class="m-bas m-total"><strong>' + t.produits.length + ' produit' + (t.produits.length > 1 ? 's' : '') + '</strong><button class="m-bouton m-bouton-jaune" data-a="retour">OK</button></div>';
    return h;
  };
  vues.remarque = function () {
    return entete('Remarque') + '<textarea class="m-input m-texte" rows="6" data-champ="remarque" placeholder="Ce que le bureau doit savoir… (le micro du clavier peut dicter)">' + esc(t.remarque) + '</textarea>' +
      '<div class="m-bas"><button class="m-bouton m-bouton-jaune" data-a="retour">OK</button></div>';
  };
  vues.photos = function () {
    var h = entete('Photos') + '<div class="m-photos" id="m-photos">' + t.photos.map(function (id) {
      return '<div class="m-photo" data-photo="' + esc(id) + '"><button class="m-photo-x" data-a="retirer_photo" data-id="' + esc(id) + '" aria-label="Retirer la photo">×</button></div>';
    }).join('') + '</div>';
    if (t.photos.length < PHOTOS_MAX) h += '<label class="m-bouton m-bouton-jaune m-photo-prendre">Prendre une photo<input type="file" accept="image/*" capture="environment" data-champ="photo" hidden></label>';
    else h += '<p class="m-doux">5 photos au maximum.</p>';
    h += '<div class="m-bas"><button class="m-bouton" data-a="retour">OK</button></div>';
    setTimeout(miniatures, 0);
    return h;
  };
  function miniatures() {
    document.querySelectorAll('[data-photo]').forEach(function (el) {
      lire('photos', el.getAttribute('data-photo')).then(function (p) {
        if (p) el.style.backgroundImage = 'url(' + URL.createObjectURL(p.blob) + ')';
      });
    });
  }

  vues.encours = function () {
    var verts = elements.filter(function (e) { return e.etat === 'en_cours' && !manques(e).length; });
    var h = entete('En cours') + bandeauMessage();
    if (!enLigne) h += '<p class="m-horsreseau">Hors réseau : les envois partiront au retour du réseau.</p>';
    if (verts.length > 1) h += '<button class="m-bouton m-bouton-jaune m-tous" data-a="envoyer_verts">Envoyer tous les verts (' + verts.length + ')</button>';
    if (!elements.length) h += '<p class="m-doux">Rien en cours.</p>';
    elements.forEach(function (e) {
      var m = manques(e); var c = clientDe(e); var o = outil(e.outil_id);
      var attente = e.etat !== 'en_cours'; var presta = e.type === 'prestation'; var dp = presta ? dureeMin(e) : null; var rs = resume(e);
      h += '<article class="m-carte ' + (attente ? 'm-carte-attente' : m.length ? 'm-carte-rouge' : 'm-carte-verte') + '">' +
        '<button class="m-carte-corps" data-a="ouvrir_element" data-id="' + esc(e.uuid) + '"' + (attente ? ' disabled' : '') + '>' +
        (presta ? '<span class="m-carte-type">Prestation</span><strong>Ma journée</strong><span>' + (dp != null && !finAvantDebut(e) ? esc(dureeTexte(dp)) : '') + '</span>'
          : e.type === 'entretien' ? '<span class="m-carte-type">Entretien</span><strong>' + esc(rs.client.replace(/^Entretien /, '') || 'Matériel ?') + '</strong><span>' + esc(rs.outil || 'Type ?') + '</span>'
          : e.type === 'devis' ? '<span class="m-carte-type">Devis</span><strong>' + esc(rs.client.replace(/^Devis /, '') || 'Client ?') + '</strong><span>' + esc(rs.outil) + '</span>'
          : e.type === 'plein' ? '<span class="m-carte-type">Plein</span><strong>' + esc(rs.client.replace(/^Plein /, '') || 'Tracteur ?') + '</strong><span>' + esc(rs.outil) + '</span>'
          : '<span class="m-carte-type">Travail</span><strong>' + esc(c ? c.nom : 'Client ?') + '</strong><span>' + esc(o ? o.nom : 'Outil ?') + '</span>') +
        '<span class="m-sous">' + esc(jourTexte(e.date)) + (e.type === 'plein' || e.type === 'devis' ? '' : ' · ' + esc(e.debut || '?') + ' → ' + esc(e.fin || '?')) + '</span>' +
        (attente ? '<span class="m-attente">⏱ partira au retour du réseau</span>' : m.length ? '<span class="m-manque">Manque : ' + esc(m.join(', ')) + '</span>' : '<span class="m-pret">Prêt</span>') +
        (e.note_son ? '<span class="m-sous">' + esc(e.note_son) + '</span>' : '') +
        (e.erreur ? '<span class="m-manque">' + esc(e.erreur) + '</span>' : '') + '</button>' +
        '<div class="m-carte-actions">' +
        (!attente && !m.length ? '<button class="m-bouton m-bouton-jaune" data-a="envoyer" data-id="' + esc(e.uuid) + '">Envoyer</button>' : '') +
        (e.etat !== 'photos' ? '<button class="m-bouton m-petit" data-a="supprimer" data-id="' + esc(e.uuid) + '">Supprimer</button>' : '') +
        '</div></article>';
    });
    // Envoyés ces 7 derniers jours : la liste du serveur, sinon celle gardée sur le téléphone.
    var env = (L && L.envoyes && L.envoyes.length) ? L.envoyes.map(function (x) { return { client: x.client, outil: x.outil, date: (x.date_debut || '').slice(0, 10), debut: (x.date_debut || '').slice(11, 16), fin: (x.date_fin || '').slice(11, 16), statut: x.statut }; })
      : envoyesLocaux.map(function (x) { return x.resume; });
    h += '<h2 class="m-titre">Envoyés ces 7 derniers jours</h2>';
    h += env.length ? '<ul class="m-envoyes">' + env.map(function (x) {
      return '<li><strong>' + esc(x.client) + '</strong> · ' + esc(x.outil) + '<span class="m-sous">' + esc(dateFr(x.date)) + (x.fin ? ' · ' + esc(x.debut) + ' → ' + esc(x.fin) : '') + (x.statut === 'valide' ? ' · validé' : '') + '</span></li>';
    }).join('') + '</ul>' : '<p class="m-doux">Rien cette semaine.</p>';
    return h;
  };

  function afficher() {
    var e = ecran();
    if (!L && e.nom !== 'accueil' && e.nom !== 'encours') { pile = [{ nom: 'accueil' }]; }
    var actif = document.activeElement; var focusChamp = actif && actif.getAttribute && actif.getAttribute('data-champ');
    var html = vues[ecran().nom]();
    if (FORMULAIRES.indexOf(ecran().nom) >= 0) html = html.replace('</header>', '</header>' + bandeauDictee());   // fiche 13 : sous le titre
    racine.innerHTML = html;
    flashes = {};
    if (focusChamp === 'recherche') { var r = racine.querySelector('[data-champ="recherche"]'); if (r) { r.focus(); r.setSelectionRange(r.value.length, r.value.length); } }
  }

  /* ================= Actions ================= */
  function editer(e) {
    t = JSON.parse(JSON.stringify(e)); tAvant = JSON.stringify(t);
    ouvrir(FORMULAIRES.indexOf(e.type) >= 0 ? e.type : 'travail', { existant: elements.some(function (x) { return x.uuid === e.uuid; }) });
  }
  function choisirClient(cle) {
    var c = clientsTous().filter(function (x) { return x.cle === cle; })[0];
    if (!c) return;
    var change = (t.client_id || null) !== c.id || (t.client_uuid || null) !== c.uuid;
    if (change && t.parcelles.length && !window.confirm('Changer de client ? Les parcelles cochées seront décochées.')) return;
    if (change) { t.parcelles = []; t.options = {}; }
    t.client_id = c.id; t.client_uuid = c.uuid;
    optionsParDefaut(t);
    retour();
  }
  function choisirOutil(id) {
    if (t.outil_id !== id) {
      var rempli = Object.keys(t.quantites).some(function (k) { return t.quantites[k].manuel && t.quantites[k].valeur != null; }) || Object.keys(t.options).length;
      if (rempli && !window.confirm('Changer d\'outil ? Les quantités et options seront vidées.')) return;
      t.quantites = {}; t.options = {}; t.outil_id = id; optionsParDefaut(t);
    }
    retour();
  }

  racine.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-a]');
    if (!b || b.disabled) return;
    var a = b.getAttribute('data-a'); var id = b.getAttribute('data-id');
    if (b.tagName === 'INPUT' && b.type === 'checkbox') { /* géré par change */ return; }
    switch (a) {
      case 'retour': retour(); break;
      case 'volet': ecran().volet = true; afficher(); break;
      case 'fermer_volet': ecran().volet = false; afficher(); break;
      case 'deconnecter':
        if (elements.length && !window.confirm('Des travaux sont encore sur ce téléphone. Se déconnecter quand même ? Ils resteront gardés pour la prochaine connexion.')) return;
        document.getElementById('form-deconnexion').submit(); break;
      case 'nouveau_travail':
        if (!L) { window.alert('Les listes ne sont pas encore sur le téléphone. Connectez-vous une fois au réseau.'); return; }
        ecran().volet = false; t = nouveauTravail(); tAvant = JSON.stringify(t); ouvrir('travail', { existant: false }); break;
      case 'nouveau_prestation':
        if (!L) { window.alert('Les listes ne sont pas encore sur le téléphone. Connectez-vous une fois au réseau.'); return; }
        ecran().volet = false; t = nouvellePrestation(); tAvant = JSON.stringify(t); ouvrir('prestation', { existant: false }); break;
      case 'nouveau_devis':
        if (!L) { window.alert('Les listes ne sont pas encore sur le téléphone. Connectez-vous une fois au réseau.'); return; }
        ecran().volet = false; t = nouveauDevis(); tAvant = JSON.stringify(t); ouvrir('devis', { existant: false }); break;
      case 'nouveau_entretien': case 'nouveau_plein':
        if (!L) { window.alert('Les listes ne sont pas encore sur le téléphone. Connectez-vous une fois au réseau.'); return; }
        ecran().volet = false; t = a === 'nouveau_entretien' ? nouvelEntretien() : nouveauPlein(); tAvant = JSON.stringify(t);
        ouvrir(t.type, { existant: false });
        if (t.type === 'plein') setTimeout(function () { var i = document.getElementById('p-litres'); if (i) i.focus(); }, 50);
        break;
      case 'materiel': ouvrir('materiel'); break;
      case 'choisir_materiel': {
        var cle = b.getAttribute('data-val');
        if (t.materiel !== cle) { t.materiel = cle; t.compteur = compteurConnu(cle); produitsHabituels(t); }
        retour(); break;
      }
      case 'choisir_type_entretien': t.type_id = +id; produitsHabituels(t); afficher(); break;
      case 'choisir_citerne': t.citerne_id = +id; afficher(); break;
      case 'encours': ouvrir('encours'); break;
      case 'mon_planning': { var avant = JSON.parse(JSON.stringify(vusPlanning)); marquerVus(chantiers()); ouvrir('planning', { vus: avant }); break; }
      case 'commencer':
        if (!L) return;
        commencer(+id); break;
      case 'dicter': if (dictee) arreterDictee(); else demarrerDictee(); break;
      case 'discuter': ouvrir('discuter'); chargerConversation(); break;
      case 'micro_mia': if (dictee) arreterDictee(); else demarrerDicteeMia(); break;
      case 'envoyer_question': envoyerQuestion(); break;
      case 'ouvrir_formulaire': ouvrirFormulaire(+b.getAttribute('data-i')); break;
      case 'heures': case 'client': case 'tracteur': case 'outil': case 'produits': case 'remarque': case 'photos':
        ouvrir(a); break;
      case 'parcelles':
        if (!t.client_id && !t.client_uuid) { window.alert('Choisir d\'abord le client.'); return; }
        ouvrir('parcelles'); break;
      case 'quantite': case 'option': ouvrir(a, { id: +id }); break;
      case 'categorie': ouvrir('produits_cat', { id: +id }); break;
      case 'date': t.date = b.getAttribute('data-val'); if (t.type === 'prestation' && t.debut_auto) t.debut = premierDebut(t.date); afficher(); break;
      case 'decaler': {
        var ch = b.getAttribute('data-champ');
        t[ch] = decalerHeure(t[ch] || heureArrondie(new Date()), +b.getAttribute('data-min')); if (ch === 'debut') t.debut_auto = false; afficher(); break;
      }
      case 'maintenant': t[b.getAttribute('data-champ')] = heureArrondie(new Date()); afficher(); break;
      case 'arret': { var k = b.getAttribute('data-k'); t.arrets[k] = Math.max(0, t.arrets[k] + (+b.getAttribute('data-min'))); afficher(); break; }
      case 'choisir_client': choisirClient(b.getAttribute('data-cle')); break;
      case 'nouveau_client': ouvrir('nouveau_client'); setTimeout(function () { var i = document.getElementById('nc-nom'); if (i) i.focus(); }, 50); break;
      case 'creer_client': {
        var nom = document.getElementById('nc-nom').value.trim();
        if (!nom) { window.alert('Le nom est obligatoire.'); return; }
        var n = { sorte: 'client', uuid: uuid(), donnees: { nom: nom, localite: document.getElementById('nc-localite').value.trim() } };
        nouveaux.push(n); ecrire('cle', nouveaux, 'nouveaux');
        if (t.parcelles.length) t.parcelles = [];
        t.client_id = null; t.client_uuid = n.uuid; t.options = {};
        pile.splice(pile.length - 1, 1); history.back(); break;   // revient au formulaire
      }
      case 'choisir_tracteur': {
        t.tracteur_id = id ? +id : null;
        if (t.type === 'plein') { t.compteur = compteurConnu('tracteur:' + t.tracteur_id); retour(); break; }
        var tr = tracteur(t.tracteur_id);
        if (tr && tr.outil_habituel_id && !t.outil_id && outil(tr.outil_habituel_id)) { t.outil_id = tr.outil_habituel_id; optionsParDefaut(t); }
        retour(); break;
      }
      case 'choisir_outil': choisirOutil(+id); break;
      case 'pas': {
        var o = outil(t.outil_id); var q = o.quantites.filter(function (x) { return x.id === ecran().id; })[0];
        var v = t.quantites[q.id] || (t.quantites[q.id] = { valeur: null, manuel: false });
        v.valeur = Math.max(0, arrondi2((v.valeur || 0) + (+b.getAttribute('data-sens')) * (q.pas || 1))); v.manuel = true; afficher(); break;
      }
      case 'auto': { t.quantites[ecran().id].manuel = false; afficher(); break; }
      case 'choisir_option': { if (id) t.options[ecran().id] = +id; else delete t.options[ecran().id]; retour(); break; }
      case 'filtre': ecran().filtre = b.getAttribute('data-val'); afficher(); break;
      case 'nouvelle_parcelle': ouvrir('nouvelle_parcelle'); setTimeout(function () { var i = document.getElementById('np-nom'); if (i) i.focus(); }, 50); break;
      case 'creer_parcelle': {
        var pn = document.getElementById('np-nom').value.trim(); var ps = lireNombre(document.getElementById('np-surface').value);
        if (!pn || !(ps > 0)) { window.alert('Le nom et la surface (plus grande que 0) sont obligatoires.'); return; }
        var np = { sorte: 'parcelle', uuid: uuid(), donnees: { client_id: t.client_id, client_uuid: t.client_uuid, nom: pn, surface_ha: ps } };
        nouveaux.push(np); ecrire('cle', nouveaux, 'nouveaux');
        t.parcelles.push({ id: null, uuid: np.uuid, nom: pn, surface_ha: ps, culture: null });
        retour(); break;   // revient à la liste des parcelles, la nouvelle est cochée
      }
      case 'retirer_photo':
        if (!window.confirm('Retirer cette photo ?')) return;
        t.photos = t.photos.filter(function (x) { return x !== id; });
        effacer('photos', id); afficher(); break;
      case 'valider': {
        if (dictee) arreterDictee();
        recalculer(t); t.erreur = null; t.etat = 'en_cours';
        ecrire('elements', JSON.parse(JSON.stringify(t))).then(rechargerElements).then(function () {
          var m = manques(t);
          message = m.length ? { type: 'erreur', texte: 'Rangé dans En cours. Manque : ' + m.join(', ') + '.' } : { type: 'ok', texte: 'Rangé dans En cours. Prêt à envoyer.' };
          t = null; tAvant = '';
          pile = [{ nom: 'accueil' }, { nom: 'encours' }];
          history.replaceState({ n: 2 }, ''); afficher(); window.scrollTo(0, 0);
        });
        break;
      }
      case 'ouvrir_element': { var e = elements.filter(function (x) { return x.uuid === id; })[0]; if (e) editer(e); break; }
      case 'envoyer': case 'envoyer_verts': {
        var liste = a === 'envoyer' ? elements.filter(function (x) { return x.uuid === id; }) : elements.filter(function (x) { return x.etat === 'en_cours' && !manques(x).length; });
        Promise.all(liste.map(function (x) { x.etat = 'a_envoyer'; x.erreur = null; return ecrire('elements', x); })).then(function () {
          if (!navigator.onLine) message = { type: 'ok', texte: 'Pas de réseau : ' + (liste.length > 1 ? 'ils partiront' : 'il partira') + ' tout seul au retour du réseau.' };
          afficher(); return toutEnvoyer();
        }).then(function () {
          var restent = elements.filter(function (x) { return liste.some(function (y) { return y.uuid === x.uuid; }); });
          if (!restent.length) { message = { type: 'ok', texte: liste.length > 1 ? 'Envoyés au bureau.' : 'Envoyé au bureau.' }; afficher(); }
        });
        break;
      }
      case 'supprimer': {
        if (!window.confirm('Supprimer cet élément ? Il n\'a pas encore quitté le téléphone.')) return;
        var s = elements.filter(function (x) { return x.uuid === id; })[0];
        Promise.all((s ? s.photos : []).map(function (p) { return effacer('photos', p); }))
          .then(function () { return effacer('elements', id); }).then(rechargerElements).then(afficher);
        break;
      }
    }
  });

  racine.addEventListener('change', function (ev) {
    var el = ev.target; var a = el.getAttribute('data-a'); var ch = el.getAttribute('data-champ');
    if (a === 'cocher_parcelle') {
      var p = parcellesDuClient(t).filter(function (x) { return x.cle === el.getAttribute('data-cle'); })[0];
      if (!p) return;
      t.parcelles = t.parcelles.filter(function (x) { return (x.id ? 'p' + x.id : 'u' + x.uuid) !== p.cle; });
      if (el.checked) t.parcelles.push({ id: p.id, uuid: p.uuid, nom: p.nom, surface_ha: p.surface_ha, culture: p.culture });
      recalculer(t); afficher(); return;
    }
    if (a === 'cocher_produit') {
      var pid = +el.getAttribute('data-id'); var info = produitInfo(pid);
      t.produits = t.produits.filter(function (x) { return x.produit_id !== pid; });
      if (el.checked && info) t.produits.push({ produit_id: pid, nom: info.nom, unite_dosage: info.unite_dosage, sans_dosage: info.sans_dosage, dose: null, total: null, total_manuel: false });
      afficher(); return;
    }
    if (ch === 'date' && el.value) { t.date = el.value; if (t.type === 'prestation' && t.debut_auto) t.debut = premierDebut(t.date); afficher(); return; }
    if (ch === 'debut' || ch === 'fin') { t[ch] = el.value; if (ch === 'debut') t.debut_auto = false; afficher(); return; }
    if (ch === 'fin_lendemain') { t.fin_lendemain = el.checked; afficher(); return; }
    if (ch === 'photo' && el.files && el.files[0]) {
      reduirePhoto(el.files[0]).then(function (blob) {
        var pid2 = uuid();
        return ecrire('photos', { uuid: pid2, element: t.uuid, blob: blob }).then(function () { t.photos.push(pid2); afficher(); });
      });
    }
  });

  // Garde ouverts les volets Arrêts et Compteur quand l'écran se redessine.
  racine.addEventListener('toggle', function (ev) {
    var d = ev.target; if (d.getAttribute && d.getAttribute('data-details')) ecran()[d.getAttribute('data-details')] = d.open;
  }, true);

  racine.addEventListener('input', function (ev) {
    var el = ev.target; var ch = el.getAttribute('data-champ');
    if (ch === 'recherche') { ecran().q = el.value; afficher(); return; }
    if (ch === 'compteur_debut' || ch === 'compteur_fin' || ch === 'compteur') { t[ch] = el.value; return; }
    if (ch === 'texte' || ch === 'prix') {
      t[ch] = ch === 'texte' ? el.value.slice(0, 5000) : el.value;
      var bdg = racine.querySelector('.m-entete .m-etat'); if (bdg) bdg.outerHTML = badge(t);
      return;
    }
    if (ch === 'litres') {
      t.litres = el.value;
      var bd = racine.querySelector('.m-entete .m-etat'); if (bd) bd.outerHTML = badge(t);   // le badge suit sans redessiner (le clavier reste ouvert)
      return;
    }
    if (ch === 'remarque') { t.remarque = el.value.slice(0, 5000); return; }
    if (ch === 'question') { conv.brouillon = el.value.slice(0, 1000); return; }
    if (ch === 'commentaire') { t.commentaire = el.value.slice(0, 2000); return; }
    if (ch === 'quantite') {
      var v = t.quantites[ecran().id] || (t.quantites[ecran().id] = {});
      v.valeur = lireNombre(el.value); v.manuel = true; return;
    }
    if (ch === 'dose' || ch === 'total') {
      var p = t.produits.filter(function (x) { return x.produit_id === +el.getAttribute('data-id'); })[0];
      if (!p) return;
      if (ch === 'dose') { p.dose = lireNombre(el.value); p.total_manuel = false; recalculer(t); var c = el.closest('.m-produit'); var tot = c && c.querySelector('[data-champ="total"]'); if (tot) tot.value = p.total == null ? '' : nbLibre(p.total); var calc = c && c.querySelector('.m-calcul'); if (calc) calc.textContent = p.dose != null ? nbLibre(p.dose) + ' ' + p.unite_dosage + ' × ' + nb(hectares(t)) + ' ha =' : ''; }
      else { p.total = lireNombre(el.value); p.total_manuel = true; }
    }
  });

  /* ================= Réseau ================= */
  function majReseau(etat) {
    var avant = enLigne; enLigne = etat;
    if (avant !== enLigne && pile.length && (ecran().nom === 'accueil' || ecran().nom === 'encours')) afficher();
  }
  window.addEventListener('online', function () { majReseau(true); chargerListes().then(toutEnvoyer); });
  window.addEventListener('offline', function () { majReseau(false); });
  setInterval(function () {
    if (!navigator.onLine) return;
    // Fiche 15 : le planning est repris toutes les minutes ; l'écran n'est redessiné que sur l'accueil ou « Mon planning ».
    toutEnvoyer().then(function () { return envoiEnCours ? false : chargerListes(); }).then(function (ok) {
      if (ok && ['accueil', 'planning'].indexOf(ecran().nom) >= 0 && !(ecran().volet)) afficher();
    });
  }, 60000);

  /* ================= Démarrage ================= */
  if ('serviceWorker' in navigator && racine.getAttribute('data-sw')) {
    navigator.serviceWorker.register(racine.getAttribute('data-sw')).then(function () { return navigator.serviceWorker.ready; }).then(function (reg) {
      var urls = [location.href];
      document.querySelectorAll('link[rel="stylesheet"], link[rel="manifest"], link[rel="icon"], script[src]').forEach(function (el) { urls.push(el.href || el.src); });
      if (reg.active) reg.active.postMessage({ garder: urls });
    }).catch(function () {});
  }
  ouvrirDb()
    .then(function () { return Promise.all([lire('cle', 'listes'), lire('cle', 'nouveaux'), lire('cle', 'envoyes'), lire('cle', 'planning_vus')]); })
    .then(function (r) { L = r[0] || null; nouveaux = r[1] || []; envoyesLocaux = r[2] || []; vusPlanning = r[3] || {}; return rechargerElements(); })
    .then(function () {
      pile = [{ nom: 'accueil' }]; history.replaceState({ n: 1 }, ''); afficher();
      return chargerListes().then(function () { afficher(); return toutEnvoyer(); });
    })
    .catch(function (err) {
      racine.innerHTML = '<p class="m-message m-message-erreur">Le téléphone refuse de garder les données de MIA (' + esc(err && err.message) + '). Ouvrez MIA dans le navigateur normal, pas en navigation privée.</p>';
    });
})();
