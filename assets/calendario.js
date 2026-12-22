/* Calendário de datas livres: lê /calendario.php e preenche a chegada e a saída do pedido.
   Se o servidor não responder com datas fiáveis, o calendário fica escondido e o formulário funciona como antes. */
(function () {
	var cx = document.querySelector('.cal');
	var form = document.querySelector('form.pedido');
	if (!cx || !form || !window.fetch) return;
	var T = JSON.parse(cx.getAttribute('data-t'));
	var lingua = document.documentElement.lang;
	if (!lingua || lingua === 'pt') lingua = 'pt-PT';
	var iIn = form.querySelector('[name=chegada]'), iOut = form.querySelector('[name=saida]');
	var MESES = 18, ocupado = [], hoje, base, pos = 0;
	var grelha = cx.querySelector('.cal-meses'), estado = cx.querySelector('.cal-estado');
	var ant = cx.querySelector('.cal-ant'), seg = cx.querySelector('.cal-seg'), limpar = cx.querySelector('.cal-limpar'), pedir = cx.querySelector('.cal-pedir');

	function utc(s) { var p = s.split('-'); return new Date(Date.UTC(+p[0], p[1] - 1, +p[2])); }
	function iso(d) { return d.toISOString().slice(0, 10); }
	function mais(s, n) { var d = utc(s); d.setUTCDate(d.getUTCDate() + n); return iso(d); }
	function fmt(s, o) { o.timeZone = 'UTC'; return new Intl.DateTimeFormat(lingua, o).format(utc(s)); }
	function noiteOcupada(s) { return ocupado.some(function (o) { return s >= o[0] && s < o[1]; }); }
	function cruza(a, b) { return ocupado.some(function (o) { return a < o[1] && b > o[0]; }); }
	function noites(a, b) { return Math.round((utc(b) - utc(a)) / 864e5); }
	function curta(s) { return fmt(s, { day: 'numeric', month: 'long' }); }

	// à espera da saída: já há chegada válida e ainda não há saída
	function aEscolherSaida() { return iIn.value && !iOut.value; }
	function podeEscolher(s) {
		if (s < hoje) return false;
		if (aEscolherSaida() && s > iIn.value && !cruza(iIn.value, s)) return true;
		return !noiteOcupada(s);
	}

	function mes(n) {
		var ini = new Date(Date.UTC(base.getUTCFullYear(), base.getUTCMonth() + n, 1)), s = iso(ini);
		var vazios = (ini.getUTCDay() + 6) % 7, m = s.slice(0, 7), h = '', d;
		h += '<div class="cal-mes"><h4>' + fmt(s, { month: 'long', year: 'numeric' }) + '</h4><div class="cal-dias">';
		for (d = 0; d < 7; d++) h += '<span class="cal-sem" aria-hidden="true">' + fmt(mais('2026-12-21', d), { weekday: 'narrow' }) + '</span>';
		for (d = 0; d < vazios; d++) h += '<span></span>';
		for (; s.slice(0, 7) === m; s = mais(s, 1)) {
			var oc = noiteOcupada(s), ok = podeEscolher(s), a = iIn.value, b = iOut.value;
			var c = s < hoje ? 'passado' : oc ? 'ocupado' : 'livre';
			if (s === a || s === b) c += ' sel'; else if (a && b && s > a && s < b) c += ' meio';
			h += '<button type="button" class="cal-dia ' + c + '" data-d="' + s + '"' + (ok ? '' : ' disabled') +
				(s === a || s === b ? ' aria-pressed="true"' : '') + ' aria-label="' + fmt(s, { day: 'numeric', month: 'long', year: 'numeric' }) +
				', ' + (oc ? T.ocupado : T.livre) + '">' + (+s.slice(8)) + '</button>';
		}
		return h + '</div></div>';
	}
	function desenhar() {
		grelha.innerHTML = mes(pos) + mes(pos + 1);
		ant.disabled = pos === 0; seg.disabled = pos >= MESES - 2;
		var a = iIn.value, b = iOut.value, erro = false, t = T.chegada;
		if (a && b) {
			erro = b <= a || a < hoje || cruza(a, b);
			var n = noites(a, b);
			t = erro ? (b <= a ? T.ordem : T.indisponivel) : curta(a) + ' → ' + curta(b) + ' · ' + n + ' ' + (n === 1 ? T.noite : T.noites);
		} else if (a) { erro = a < hoje || noiteOcupada(a); t = erro ? T.indisponivel : T.saida; }
		estado.textContent = t;
		estado.classList.toggle('erro', erro);
		limpar.hidden = !a && !b;
		pedir.hidden = !a || !b || erro;
		iOut.min = a > hoje ? a : hoje;
	}

	grelha.addEventListener('click', function (e) {
		var btn = e.target.closest('.cal-dia');
		if (!btn || btn.disabled) return;
		var s = btn.getAttribute('data-d');
		if (aEscolherSaida() && s > iIn.value && !cruza(iIn.value, s)) iOut.value = s;
		else { iIn.value = s; iOut.value = ''; }
		desenhar();
		var f = grelha.querySelector('[data-d="' + s + '"]');
		if (f) f.focus({ preventScroll: true });
	});
	ant.addEventListener('click', function () { pos--; desenhar(); });
	seg.addEventListener('click', function () { pos++; desenhar(); });
	limpar.addEventListener('click', function () { iIn.value = iOut.value = ''; desenhar(); });
	pedir.addEventListener('click', function () {
		form.scrollIntoView({ block: 'start' });
		form.querySelector('[name=nome]').focus({ preventScroll: true });
	});
	iIn.addEventListener('change', desenhar);
	iOut.addEventListener('change', desenhar);
	form.addEventListener('reset', function () { setTimeout(desenhar, 0); });

	fetch('/calendario.php', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
		if (!d.ok) return;
		ocupado = d.ocupado; hoje = d.hoje; base = utc(hoje);
		iIn.min = iOut.min = hoje;
		cx.hidden = false;
		desenhar();
	}).catch(function () {});
})();
