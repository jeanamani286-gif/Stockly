// Service worker : met en cache seulement la coquille statique (styles, icônes, manifest).
// Les pages PHP et les API ne sont jamais mises en cache : elles dépendent de la session.
const CACHE = 'stockly-v2';
const COQUILLE = [
  'css/connexion.css',
  'css/stockly.css',
  'img/icone-192.png',
  'img/icone-512.png',
  'img/fond-batiment.jpg',
  'manifest.webmanifest'
];

self.addEventListener('install', function (evenement) {
  evenement.waitUntil(caches.open(CACHE).then(function (cache) { return cache.addAll(COQUILLE); }));
});

self.addEventListener('activate', function (evenement) {
  evenement.waitUntil(caches.keys().then(function (cles) {
    return Promise.all(cles.filter(function (c) { return c !== CACHE; }).map(function (c) { return caches.delete(c); }));
  }));
});

self.addEventListener('fetch', function (evenement) {
  const url = new URL(evenement.request.url);
  if (url.origin !== self.location.origin || !COQUILLE.some(function (f) { return url.pathname.endsWith(f); })) {
    return; // pas de cache : le navigateur passe par le réseau
  }
  evenement.respondWith(caches.match(evenement.request).then(function (reponse) {
    return reponse || fetch(evenement.request);
  }));
});
