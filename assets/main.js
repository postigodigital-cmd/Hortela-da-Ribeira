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
		if (e.key === 'Escape') { close(); setMenu(false); }
		if (!ov) return;
		if (e.key === 'ArrowLeft') show(idx - 1);
		if (e.key === 'ArrowRight') show(idx + 1);
	});
})();
