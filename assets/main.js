(function () {
	var T = window.HR_I18N || { prev: 'Anterior', next: 'Seguinte', close: 'Fechar' };
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var ARROW = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	var CLOSE = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';

	/* ---------- cabeçalho e menu */
	var header = document.querySelector('.site-header');
	var toggle = document.querySelector('.menu-toggle');
	var menu = document.getElementById('mobile-menu');
	function onScroll() { if (header) header.classList.toggle('is-solid', window.scrollY > 40); }
	onScroll();
	window.addEventListener('scroll', onScroll, { passive: true });
	function setMenu(open) {
		if (!toggle || !menu) return;
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		menu.hidden = !open;
		header.classList.toggle('menu-open', open);
		document.body.style.overflow = open ? 'hidden' : '';
	}
	if (toggle) toggle.addEventListener('click', function () { setMenu(menu.hidden); });
	if (menu) menu.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });

	/* ---------- números a contar */
	function countUp(el) {
		var target = parseFloat(el.getAttribute('data-count'));
		var dec = parseInt(el.getAttribute('data-dec') || '0', 10);
		var sep = el.getAttribute('data-sep') || ',';
		var suffix = el.getAttribute('data-suffix') || '';
		if (isNaN(target) || reduce) return;
		var start = null, dur = 1600;
		function fmt(v) { return v.toFixed(dec).replace('.', sep) + suffix; }
		el.textContent = fmt(0);
		function step(ts) {
			if (!start) start = ts;
			var p = Math.min(1, (ts - start) / dur);
			var e = 1 - Math.pow(1 - p, 3);
			el.textContent = fmt(target * e);
			if (p < 1) requestAnimationFrame(step); else el.textContent = fmt(target);
		}
		requestAnimationFrame(step);
	}

	/* ---------- aparecer ao rolar */
	var items = document.querySelectorAll('.reveal');
	var counters = document.querySelectorAll('[data-count]');
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting) return;
				en.target.classList.add('is-in');
				io.unobserve(en.target);
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		items.forEach(function (el) { io.observe(el); });
		var co = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting) return;
				countUp(en.target);
				co.unobserve(en.target);
			});
		}, { threshold: 0.4 });
		counters.forEach(function (el) { co.observe(el); });
	} else {
		items.forEach(function (el) { el.classList.add('is-in'); });
	}

	/* ---------- "ver mais fotos" */
	document.querySelectorAll('.more-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var sec = btn.closest('section');
			sec.querySelectorAll('.m-item.is-hidden').forEach(function (a) { a.classList.remove('is-hidden'); });
			btn.parentNode.remove();
		});
	});

	/* ---------- carrossel de avaliações */
	document.querySelectorAll('.carousel').forEach(function (car) {
		var track = car.querySelector('.reviews-track');
		if (!track) return;
		function stepSize() { var c = track.querySelector('.review'); return c ? c.getBoundingClientRect().width + 16 : 300; }
		function go(dir) {
			var max = track.scrollWidth - track.clientWidth - 2;
			if (dir > 0 && track.scrollLeft >= max) { track.scrollTo({ left: 0, behavior: 'smooth' }); return; }
			if (dir < 0 && track.scrollLeft <= 2) { track.scrollTo({ left: max, behavior: 'smooth' }); return; }
			track.scrollBy({ left: dir * stepSize(), behavior: 'smooth' });
		}
		var prev = car.querySelector('.car-prev'), next = car.querySelector('.car-next');
		if (prev) prev.addEventListener('click', function () { go(-1); restart(); });
		if (next) next.addEventListener('click', function () { go(1); restart(); });
		var timer = null;
		function restart() { if (reduce) return; clearInterval(timer); timer = setInterval(function () { go(1); }, 6000); }
		['mouseenter', 'touchstart', 'focusin'].forEach(function (ev) { car.addEventListener(ev, function () { clearInterval(timer); }, { passive: true }); });
		car.addEventListener('mouseleave', restart);
		if (track.scrollWidth > track.clientWidth + 4) restart();
	});

	/* ---------- lightbox */
	var links = Array.prototype.slice.call(document.querySelectorAll('a.lb'));
	var ov = null, list = [], idx = 0, startX = null;
	function show(i) {
		idx = (i + list.length) % list.length;
		var img = ov.querySelector('img');
		img.src = list[idx].getAttribute('href');
		var inner = list[idx].querySelector('img');
		img.alt = inner ? inner.alt : '';
		ov.querySelector('.lb-count').textContent = (idx + 1) + ' / ' + list.length;
	}
	function open(a) {
		var g = a.getAttribute('data-group');
		list = links.filter(function (l) { return l.getAttribute('data-group') === g && l.getAttribute('href') !== '#'; });
		if (!list.length) return;
		ov = document.createElement('div');
		ov.className = 'lb-overlay';
		ov.setAttribute('role', 'dialog');
		ov.setAttribute('aria-modal', 'true');
		ov.innerHTML = '<img alt="">' +
			'<button class="lb-btn lb-close" type="button" aria-label="' + T.close + '">' + CLOSE + '</button>' +
			(list.length > 1 ? '<button class="lb-btn lb-prev" type="button" aria-label="' + T.prev + '">' + ARROW + '</button><button class="lb-btn lb-next" type="button" aria-label="' + T.next + '">' + ARROW + '</button>' : '') +
			'<div class="lb-count"></div>';
		document.body.appendChild(ov);
		document.body.style.overflow = 'hidden';
		show(list.indexOf(a));
		requestAnimationFrame(function () { ov.classList.add('is-open'); });
		ov.addEventListener('click', function (e) {
			if (e.target.closest('.lb-prev')) show(idx - 1);
			else if (e.target.closest('.lb-next')) show(idx + 1);
			else if (e.target.closest('.lb-close') || e.target === ov) close();
		});
		ov.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
		ov.addEventListener('touchend', function (e) {
			if (startX === null) return;
			var dx = e.changedTouches[0].clientX - startX;
			if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
			startX = null;
		});
		ov.querySelector('.lb-close').focus();
	}
	function close() {
		if (!ov) return;
		ov.remove(); ov = null;
		document.body.style.overflow = '';
	}
	links.forEach(function (a) {
		a.addEventListener('click', function (e) {
			if (a.getAttribute('href') === '#') { e.preventDefault(); return; }
			e.preventDefault(); open(a);
		});
	});
	document.querySelectorAll('.house-open').forEach(function (b) {
		b.addEventListener('click', function () {
			var first = document.querySelector('a.lb[data-group="' + b.getAttribute('data-group') + '"]');
			if (first) open(first);
		});
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			close();
			if (menu && !menu.hidden) { setMenu(false); toggle.focus(); }
		}
		if (!ov) return;
		if (e.key === 'ArrowLeft') show(idx - 1);
		if (e.key === 'ArrowRight') show(idx + 1);
	});

	/* ---------- textos das peças de 29/12 */
	var L = document.documentElement.lang.slice(0, 2);
	var X = {
		pt: { ouvir: 'Ouvir a página', parar: 'Parar a leitura', voz: 'pt-PT', contactos: 'Contactos', ligar: 'Ligar', email: 'Email', datas: 'Ver datas e reservar', mapa: 'Como chegar', para: 'Parar o movimento', anda: 'Retomar o movimento' },
		en: { ouvir: 'Listen to this page', parar: 'Stop listening', voz: 'en-GB', contactos: 'Contact us', ligar: 'Call', email: 'Email', datas: 'See dates and book', mapa: 'Directions', para: 'Stop motion', anda: 'Resume motion' },
		fr: { ouvir: 'Écouter la page', parar: 'Arrêter l’écoute', voz: 'fr-FR', contactos: 'Contacts', ligar: 'Appeler', email: 'E-mail', datas: 'Voir les dates et réserver', mapa: 'Itinéraire', para: 'Arrêter le mouvement', anda: 'Reprendre le mouvement' },
		es: { ouvir: 'Escuchar la página', parar: 'Dejar de escuchar', voz: 'es-ES', contactos: 'Contactos', ligar: 'Llamar', email: 'Correo', datas: 'Ver fechas y reservar', mapa: 'Cómo llegar', para: 'Parar el movimiento', anda: 'Reanudar el movimiento' }
	}[L] || null;
	function ic(cls, d) { return '<svg class="ic ' + cls + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>'; }

	/* ---------- contactos num só botão (sem JavaScript fica o link do WhatsApp) */
	var wa = document.querySelector('.wa-float');
	if (wa && X) {
		var fale = document.createElement('div');
		fale.className = 'fale';
		fale.innerHTML = '<div class="fale-lista" id="fale-lista" hidden></div>' +
			'<button class="fale-btn" type="button" aria-expanded="false" aria-controls="fale-lista" aria-label="' + X.contactos + '">' +
			ic('ic-chat', '<path d="M4 5h16v11H9.5L5 20v-4H4z"/><path d="M8 9h8M8 12h5"/>') + ic('ic-close', '<path d="M6 6l12 12M18 6L6 18"/>') + '</button>';
		var lista = fale.firstChild, fb = fale.lastChild;
		var reservar = document.querySelector('.mobile-menu a.btn');
		[
			['WhatsApp', wa.href, '<path d="M4 20l1.3-4A8 8 0 1 1 8.2 18.8z"/><path d="M9 9c0 3.5 2.5 6 6 6"/>', 1],
			[X.ligar, 'tel:+351966675710', '<path d="M6 4h3l1.5 4-2 1.5a11 11 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2 2A16 16 0 0 1 4 6a2 2 0 0 1 2-2z"/>'],
			[X.email, 'mailto:geral@horteladaribeira.pt', '<rect x="3.5" y="5.5" width="17" height="13" rx="1.5"/><path d="M4 7l8 6 8-6"/>'],
			[X.datas, reservar ? reservar.href : '', '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>'],
			[X.mapa, 'https://www.google.com/maps/search/?api=1&query=Hortel%C3%A3+da+Ribeira+Cortes+do+Meio+Covilh%C3%A3', '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>', 1]
		].forEach(function (c) {
			if (!c[1]) return;
			var a = document.createElement('a');
			a.href = c[1];
			if (c[3]) { a.target = '_blank'; a.rel = 'noopener'; }
			a.innerHTML = ic('', c[2]);
			a.appendChild(document.createTextNode(c[0]));
			lista.appendChild(a);
		});
		wa.replaceWith(fale);
		var abre = function (sim) { lista.hidden = !sim; fb.setAttribute('aria-expanded', sim ? 'true' : 'false'); };
		fb.addEventListener('click', function () { abre(lista.hidden); });
		lista.addEventListener('click', function (e) { if (e.target.closest('a')) abre(false); });
		document.addEventListener('click', function (e) { if (!fale.contains(e.target)) abre(false); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !lista.hidden) { abre(false); fb.focus(); } });
	}

	/* ---------- botões discretos: só o ícone à vista, o nome fica no title e para leitores de ecrã */
	function botao(cls, d, texto) {
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'tb ' + cls;
		b.innerHTML = ic('', d) + '<span></span>';
		nome(b, texto);
		return b;
	}
	function nome(b, texto) { b.lastChild.textContent = texto; b.title = texto; }
	var capa = document.querySelector('.hero, .page-hero-img');
	var topo = document.createElement('div');
	topo.className = 'topo-btns';

	/* ---------- ouvir a página, com a voz do próprio aparelho */
	var synth = window.speechSynthesis;
	if (capa && X && synth && window.SpeechSynthesisUtterance) {
		var textos = document.querySelectorAll('main h1, .hero-sub, #quinta .h2, #quinta p:not(.eyebrow), #casas .h2, #casas .lead, .house-body h3, .house-body p, .amenities li > span, #serra .h2, .season h3, .season p, .page-text h2, .page-text h3, .page-text p:not(.src-note), .page-text li, .page-text dl > div');
		textos = Array.prototype.filter.call(textos, function (el) { return !el.closest('.src-list'); });
		if (textos.length > 2) {
			var aLer = false, vez = 0;
			var ouvir = botao('ouvir', '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5z"/><path d="M15.5 9a4.2 4.2 0 0 1 0 6M18 6.5a7.8 7.8 0 0 1 0 11"/>', X.ouvir);
			var cala = function () { vez++; aLer = false; synth.cancel(); nome(ouvir, X.ouvir); };
			ouvir.addEventListener('click', function () {
				if (aLer) { cala(); return; }
				synth.cancel();
				aLer = true;
				nome(ouvir, X.parar);
				var eu = ++vez, vozes = synth.getVoices();
				var acha = function (l) { return vozes.filter(function (v) { return v.lang.replace('_', '-').toLowerCase().indexOf(l) === 0; })[0]; };
				var voz = acha(X.voz.toLowerCase()) || acha(L);
				var frases = [];
				textos.forEach(function (el) {
					var partes = el.matches('h1, dl > div, .amenities span') ? Array.prototype.map.call(el.children, function (c) { return c.textContent; }) : [el.textContent];
					var t = partes.join(el.tagName === 'H1' ? ' ' : '. ').replace(/\s*·\s*/g, ', ').replace(/\s+/g, ' ').trim();
					/* frases curtas: há telemóveis que cortam a leitura de textos longos */
					frases.push.apply(frases, t.match(/.+?[.!?](?=\s|$)|.+$/g) || []);
				});
				frases.forEach(function (t, k) {
					var u = new SpeechSynthesisUtterance(t.trim());
					u.lang = X.voz;
					if (voz) u.voice = voz;
					u.onend = u.onerror = function () { if (eu === vez && k === frases.length - 1) cala(); };
					synth.speak(u);
				});
			});
			window.addEventListener('pagehide', function () { synth.cancel(); });
			topo.appendChild(ouvir);
		}
	}

	/* ---------- parar o que anda sozinho: um botão na capa e outro junto às avaliações, sempre de acordo */
	var marq = document.querySelector('.marquee'), acoes = document.querySelector('.reviews-actions');
	if (marq && X && !reduce) {
		var PAUSA = '<path d="M9 6v12M15 6v12"/>', ANDAR = '<path d="M8 5.5v13l10-6.5z"/>', paras = [];
		var para = function () {
			reduce = document.documentElement.classList.toggle('parado'); /* os números também deixam de contar */
			paras.forEach(function (b) {
				nome(b, reduce ? X.anda : X.para);
				b.firstChild.innerHTML = reduce ? ANDAR : PAUSA;
			});
		};
		[capa && topo, acoes].forEach(function (sitio) {
			if (!sitio) return;
			var b = botao('para', PAUSA, X.para);
			b.addEventListener('click', para);
			paras.push(b);
			sitio.appendChild(b);
		});
	}
	if (capa && topo.firstChild) capa.appendChild(topo);

	/* ---------- fotografias recusadas pelo servidor (429, muitos pedidos seguidos): volta a pedir mais tarde */
	function repete(img) {
		var n = +(img.dataset.vez || 0);
		if (n > 4) return;
		img.dataset.vez = n + 1;
		setTimeout(function () {
			var ss = img.getAttribute('srcset');
			if (ss) img.setAttribute('srcset', ss); else img.src = img.getAttribute('src');
		}, 2000 * (n + 1) + Math.random() * 2000);
	}
	document.addEventListener('error', function (e) { if (e.target.tagName === 'IMG') repete(e.target); }, true);
	document.querySelectorAll('img').forEach(function (img) { if (img.complete && img.currentSrc && !img.naturalWidth) repete(img); });
})();
