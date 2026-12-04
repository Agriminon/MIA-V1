// MIA Mobile : garde l'appli sur le téléphone pour l'ouvrir sans réseau (fiche 7).
// Les pages et fichiers sont pris sur le réseau quand il est là, sinon dans la copie gardée.
// Les envois et les listes passent par l'appli elle-même (IndexedDB), jamais par ce cache.
const CACHE = 'mia-mobile-v1';

self.addEventListener('install', (ev) => { self.skipWaiting(); });
self.addEventListener('activate', (ev) => {
  ev.waitUntil(caches.keys().then((cles) => Promise.all(cles.filter((c) => c !== CACHE).map((c) => caches.delete(c)))).then(() => self.clients.claim()));
});

// L'appli demande de garder la page et ses fichiers dès la première ouverture.
self.addEventListener('message', (ev) => {
  const urls = (ev.data && ev.data.garder) || [];
  ev.waitUntil(caches.open(CACHE).then((c) => Promise.all(urls.map((u) => {
    const url = new URL(u, self.location.href);
    const cle = url.searchParams.get('p') === 'mobile' ? url.origin + url.pathname + '?p=mobile' : url.href;
    return fetch(url.href, { credentials: 'same-origin' }).then((rep) => { if (rep.ok && !rep.redirected) return c.put(cle, rep); }).catch(() => {});
  }))));
});

self.addEventListener('fetch', (ev) => {
  const req = ev.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  const p = url.searchParams.get('p') || '';
  if (url.origin === self.location.origin && p.startsWith('api-')) return;     // l'API ne passe jamais par le cache
  const garder = url.origin === self.location.origin
    ? (p === 'mobile' || url.pathname.includes('/assets/') || url.pathname.endsWith('manifest.webmanifest'))
    : /fonts\.(googleapis|gstatic)\.com$/.test(url.hostname);
  if (!garder) return;
  // Page mobile : une seule copie, quelle que soit l'adresse exacte.
  const cle = p === 'mobile' ? new Request(url.origin + url.pathname + '?p=mobile') : req;
  ev.respondWith(
    fetch(req).then((rep) => {
      if (rep.ok && !rep.redirected) { const copie = rep.clone(); caches.open(CACHE).then((c) => c.put(cle, copie)); }
      return rep;
    }).catch(() => caches.match(cle, { ignoreSearch: url.pathname.includes('/assets/') }).then((r) => r || Response.error()))
  );
});
