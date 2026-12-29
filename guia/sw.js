/* Guia dos hóspedes sem rede: com rede mostra sempre a versão atual; sem rede (ou se demorar mais de 4 s) mostra a última guardada.
   Só trata das páginas em /guia/; o resto do site não passa por aqui. */
var CACHE = 'guia-1';
var BASE = ['./', '../assets/logo-mark.png', '../assets/img/hero-800.jpg', '../assets/fonts/lora.woff', '../assets/fonts/inter-400.woff', '../assets/fonts/inter-500.woff', '../assets/fonts/inter-600.woff'];
self.addEventListener('install', function (e) {
	e.waitUntil(caches.open(CACHE).then(function (c) { return c.addAll(BASE); }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
	e.waitUntil(caches.keys().then(function (ks) {
		return Promise.all(ks.filter(function (k) { return k.indexOf('guia-') === 0 && k !== CACHE; }).map(function (k) { return caches.delete(k); }));
	}).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
	var r = e.request;
	if (r.method !== 'GET' || new URL(r.url).origin !== location.origin) return;
	var chave = r.mode === 'navigate' ? './' : r; /* ?l=en e a página simples são o mesmo guia */
	e.respondWith(caches.open(CACHE).then(function (c) {
		return c.match(chave).then(function (guardado) {
			var rede = fetch(r).then(function (resp) {
				if (resp.ok) c.put(chave, resp.clone());
				return resp;
			});
			if (!guardado) return rede;
			var limite = new Promise(function (ok) { setTimeout(function () { ok(guardado); }, 4000); });
			return Promise.race([rede.catch(function () { return guardado; }), limite]);
		});
	}));
});
