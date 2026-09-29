/*! Lite Cookie Consent – front-end script. No dependencies. GPL-2.0-or-later */
(function (w, d) {
	'use strict';

	var cfg = w.LCC_CFG || {};
	var CATS = ['functional', 'analytics', 'marketing'];
	var COOKIE = cfg.cookie || 'lcc_consent';
	var cats = cfg.cats || {};
	var state = null;
	var listeners = {};
	var root, banner, prefs, overlay, revisit, lastFocus;

	/* ------------------------------------------------------------ utils */

	function qs(sel, ctx) { return (ctx || d).querySelector(sel); }
	function qsa(sel, ctx) { return [].slice.call((ctx || d).querySelectorAll(sel)); }
	function each(list, fn) { for (var i = 0; i < list.length; i++) { fn(list[i], i); } }

	function emit(name, data) {
		each(listeners[name] || [], function (fn) { try { fn(data); } catch (e) {} });
		try { w.dispatchEvent(new CustomEvent('lcc:' + name, { detail: data })); } catch (e) {}
	}

	function gpc() { return !!(cfg.gpc && w.navigator && w.navigator.globalPrivacyControl); }

	function granted(s, c) { return cats[c] ? !!(s && s[c]) : c === 'functional'; }

	function normalize(s) {
		var o = { necessary: true };
		each(CATS, function (c) { o[c] = granted(s, c); });
		return o;
	}

	function dismissed() { try { return w.sessionStorage.getItem('lcc_dismissed') === '1'; } catch (e) { return false; } }

	/* ------------------------------------------------------------ cookies */

	function readCookie() {
		var m = d.cookie.match('(?:^|; )' + COOKIE + '=([^;]*)');
		if (!m) { return null; }
		try {
			var j = JSON.parse(decodeURIComponent(m[1]));
			if (!j || j.v != cfg.version) { return null; }
			return { functional: !!j.f, analytics: !!j.a, marketing: !!j.m, ts: j.t || 0 };
		} catch (e) { return null; }
	}

	function writeCookie(s) {
		var val = encodeURIComponent(JSON.stringify({ v: cfg.version, t: Date.now(), f: s.functional ? 1 : 0, a: s.analytics ? 1 : 0, m: s.marketing ? 1 : 0 }));
		var exp = new Date(Date.now() + (cfg.expiry || 365) * 864e5).toUTCString();
		d.cookie = COOKIE + '=' + val + '; expires=' + exp + '; path=/; SameSite=Lax' + (w.location.protocol === 'https:' ? '; Secure' : '');
	}

	function eraseCookie(name, domain) {
		d.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (domain ? '; domain=' + domain : '');
	}

	function deleteCookies(prefixes) {
		if (!prefixes || !prefixes.length) { return; }
		var names = d.cookie.split(';').map(function (c) { return c.split('=')[0].replace(/^\s+|\s+$/g, ''); });
		var parts = w.location.hostname.split('.');
		var domains = [''];
		for (var i = 0; i < parts.length - 1; i++) {
			var dom = parts.slice(i).join('.');
			domains.push(dom, '.' + dom);
		}
		each(names, function (n) {
			if (!n || n === COOKIE) { return; }
			each(prefixes, function (p) {
				if (n === p || n.indexOf(p) === 0) { each(domains, function (dm) { eraseCookie(n, dm); }); }
			});
		});
	}

	/* ------------------------------------------------------------ signalling */

	function signal(s, source) {
		var v = function (b) { return b ? 'granted' : 'denied'; };
		var cm = {
			ad_storage: v(s.marketing),
			ad_user_data: v(s.marketing),
			ad_personalization: v(s.marketing),
			analytics_storage: v(s.analytics),
			functionality_storage: v(s.functional),
			personalization_storage: v(s.functional),
			security_storage: 'granted'
		};

		// Google Consent Mode v2 (GTM, GA4, Google Ads, and any tag that reads consent state).
		w.dataLayer = w.dataLayer || [];
		(function () { w.dataLayer.push(arguments); })('consent', 'update', cm);

		// Generic dataLayer events for GTM triggers.
		w.dataLayer.push({ event: 'lcc_consent_update', lcc_consent: { necessary: true, functional: s.functional, analytics: s.analytics, marketing: s.marketing }, lcc_consent_source: source });
		each(CATS, function (c) { if (s[c]) { w.dataLayer.push({ event: 'lcc_consent_' + c }); } });

		// Microsoft Clarity consent API (works whether Clarity is loaded directly or through GTM).
		if (cfg.clarity !== false) {
			w.clarity = w.clarity || function () { (w.clarity.q = w.clarity.q || []).push(arguments); };
			try {
				w.clarity('consentv2', { ad_Storage: cm.ad_storage, analytics_Storage: cm.analytics_storage });
				w.clarity('consent', !!s.analytics);
			} catch (e) {}
		}

		// WP Consent API (wp-consent-api plugin), if present.
		if (typeof w.wp_set_consent === 'function') {
			try {
				w.wp_set_consent('functional', s.functional ? 'allow' : 'deny');
				w.wp_set_consent('preferences', s.functional ? 'allow' : 'deny');
				w.wp_set_consent('statistics', s.analytics ? 'allow' : 'deny');
				w.wp_set_consent('marketing', s.marketing ? 'allow' : 'deny');
			} catch (e) {}
		}
	}

	/* ------------------------------------------------------------ blocked scripts & embeds */

	function allowed(attr, s) {
		var ok = false;
		each(String(attr || '').toLowerCase().split(/[\s,]+/), function (c) { if (c === 'necessary' || s[c]) { ok = true; } });
		return ok;
	}

	function activate(s) {
		each(qsa('script[type="text/plain"][data-lcc]'), function (el) {
			var cat = el.getAttribute('data-lcc');
			if (!allowed(cat, s)) { return; }
			var n = d.createElement('script');
			each(el.attributes, function (a) {
				if (a.name === 'type' || a.name === 'data-lcc' || a.name === 'data-lcc-src' || a.name === 'data-lcc-type') { return; }
				n.setAttribute(a.name, a.value);
			});
			var src = el.getAttribute('data-lcc-src') || el.getAttribute('src');
			n.type = el.getAttribute('data-lcc-type') || 'text/javascript';
			if (src) { n.src = src; n.async = false; } else { n.text = el.textContent; }
			n.setAttribute('data-lcc-activated', cat);
			el.parentNode.replaceChild(n, el);
		});
	}

	function catLabel(attr) {
		var first = String(attr || '').toLowerCase().split(/[\s,]+/)[0];
		return (cfg.labels && cfg.labels[first]) ? cfg.labels[first].toLowerCase() : first;
	}

	function placeholders(s) {
		each(qsa('iframe[data-lcc][data-lcc-src]'), function (el) {
			var cat = el.getAttribute('data-lcc');
			var prev = el.previousElementSibling;
			var hasPh = prev && /(^|\s)lcc-embed(\s|$)/.test(prev.className);
			if (allowed(cat, s)) {
				el.src = el.getAttribute('data-lcc-src');
				el.removeAttribute('data-lcc-src');
				el.style.display = '';
				if (hasPh) { prev.parentNode.removeChild(prev); }
			} else if (!hasPh) {
				el.style.display = 'none';
				var ph = d.createElement('div');
				ph.className = 'lcc-embed';
				var p = d.createElement('p');
				p.textContent = String(cfg.embed_text || '').replace('%s', catLabel(cat));
				var b = d.createElement('button');
				b.type = 'button';
				b.className = 'lcc-btn lcc-btn--primary';
				b.textContent = cfg.embed_btn || 'Manage cookies';
				b.setAttribute('data-lcc-open', '');
				ph.appendChild(p);
				ph.appendChild(b);
				el.parentNode.insertBefore(ph, el);
			}
		});
	}

	/* ------------------------------------------------------------ apply consent */

	function apply(input, source) {
		var prev = state;
		var next = normalize(input || {});
		state = next;
		w.LCC_STATE = next;
		writeCookie(next);
		try { w.sessionStorage.removeItem('lcc_dismissed'); } catch (e) {}

		var revoked = [];
		each(CATS, function (c) { if (prev && prev[c] && !next[c]) { revoked.push(c); } });

		signal(next, source);
		if (typeof w.LCC_LOAD === 'function') { try { w.LCC_LOAD(next); } catch (e) {} }
		activate(next);
		placeholders(next);
		emit('consent', next);

		hideAll();
		showRevisit();

		if (revoked.length) {
			each(revoked, function (c) { deleteCookies((cfg.cookies || {})[c]); });
			if (cfg.reload) { w.setTimeout(function () { w.location.reload(); }, 50); }
		}
	}

	/* ------------------------------------------------------------ UI */

	function showRevisit() { if (revisit && cfg.revisit) { revisit.hidden = false; } }

	function show() {
		if (!banner) { return; }
		if (prefs) { prefs.hidden = true; }
		banner.hidden = false;
		if (overlay) { overlay.hidden = false; }
		if (revisit) { revisit.hidden = true; }
		root.classList.add('lcc--open');
		if (root.classList.contains('lcc--modal-center')) { focusFirst(banner); }
	}

	function hideAll() {
		if (!root) { return; }
		if (banner) { banner.hidden = true; }
		if (prefs) { prefs.hidden = true; }
		if (overlay) { overlay.hidden = true; }
		root.classList.remove('lcc--open');
		if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
		lastFocus = null;
	}

	function focusFirst(ctx) {
		var f = ctx.getAttribute('tabindex') === '-1' ? ctx : qs('[tabindex="-1"], input:not([disabled]), button:not([disabled])', ctx);
		if (f) { try { f.focus({ preventScroll: true }); } catch (e) { f.focus(); } }
	}

	function openPrefs() {
		if (!root) { return; }
		if (!prefs) { show(); return; }
		lastFocus = lastFocus || d.activeElement;
		each(qsa('input[data-lcc-cat]', prefs), function (i) {
			var c = i.getAttribute('data-lcc-cat');
			i.checked = state ? !!state[c] : false;
		});
		banner.hidden = true;
		if (overlay) { overlay.hidden = true; }
		if (revisit) { revisit.hidden = true; }
		prefs.hidden = false;
		root.classList.add('lcc--open');
		focusFirst(prefs);
	}

	function closePrefs() {
		if (!state && !cfg.hide && !dismissed()) { show(); return; }
		hideAll();
		showRevisit();
	}

	function collect() {
		var s = {};
		each(qsa('input[data-lcc-cat]', prefs), function (i) { s[i.getAttribute('data-lcc-cat')] = i.checked; });
		return s;
	}

	function acceptAll() {
		var s = {};
		each(CATS, function (c) { s[c] = true; });
		if (gpc()) { s.marketing = false; }
		apply(s, 'accept_all');
	}

	function rejectAll() { apply({}, 'reject_all'); }

	function dismiss() {
		try { w.sessionStorage.setItem('lcc_dismissed', '1'); } catch (e) {}
		hideAll();
		showRevisit();
	}

	function trapTab(e) {
		if (!prefs || prefs.hidden) { return; }
		var items = qsa('input:not([disabled]), button:not([disabled]), a[href]', prefs).filter(function (el) { return el.offsetParent !== null; });
		if (!items.length) { return; }
		var first = items[0], last = items[items.length - 1];
		if (e.shiftKey && d.activeElement === first) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && d.activeElement === last) { e.preventDefault(); first.focus(); }
	}

	d.addEventListener('click', function (e) {
		var t = e.target && e.target.closest ? e.target.closest('[data-lcc-action],[data-lcc-open],a[href$="#lcc-settings"]') : null;
		if (!t) { return; }
		var action = t.getAttribute('data-lcc-action');
		e.preventDefault();
		if (!action) { openPrefs(); return; }
		if (action === 'accept') { acceptAll(); }
		else if (action === 'reject') { rejectAll(); }
		else if (action === 'prefs') { openPrefs(); }
		else if (action === 'save') { apply(collect(), 'save'); }
		else if (action === 'close') { if (prefs && !prefs.hidden) { closePrefs(); } else { dismiss(); } }
	});

	d.addEventListener('keydown', function (e) {
		if (!root) { return; }
		if (e.key === 'Escape' || e.keyCode === 27) {
			if (prefs && !prefs.hidden) { closePrefs(); }
			else if (banner && !banner.hidden && qs('[data-lcc-action="close"]', banner)) { dismiss(); }
		} else if (e.key === 'Tab' || e.keyCode === 9) {
			trapTab(e);
		}
	});

	/* ------------------------------------------------------------ init */

	function init() {
		root = d.getElementById('lcc');
		if (!root) { return; }
		banner = qs('.lcc-banner', root);
		prefs = qs('.lcc-prefs', root);
		overlay = qs('.lcc-overlay', root);
		revisit = qs('.lcc-revisit', root);

		var head = w.LCC_STATE;
		state = head ? normalize(head) : readCookie();
		if (state) {
			state = normalize(state);
			w.LCC_STATE = state;
			if (!head || !head.signaled) { signal(state, 'stored'); }
			if (typeof w.LCC_LOAD === 'function') { try { w.LCC_LOAD(state); } catch (e) {} }
			activate(state);
			placeholders(state);
			showRevisit();
		} else {
			// No decision yet: still run scripts of categories that never need consent.
			var base = normalize({});
			activate(base);
			placeholders(base);
		}

		var force = /[?&]lcc_show=1(&|$)/.test(w.location.search) || w.location.hash === '#lcc-settings';
		if (force) { openPrefs(); }
		else if (!state && !cfg.hide && !dismissed()) { show(); }
		else if (!state) { showRevisit(); }

		emit('ready', state);
	}

	/* ------------------------------------------------------------ public API */

	w.LCC = {
		version: '1.0.0',
		show: show,
		hide: function () { hideAll(); showRevisit(); },
		openPreferences: openPrefs,
		acceptAll: acceptAll,
		rejectAll: rejectAll,
		save: function (o) { apply(o || {}, 'api'); },
		getConsent: function () { return state ? normalize(state) : null; },
		isGranted: function (c) { return c === 'necessary' || granted(state, c); },
		reset: function () { eraseCookie(COOKIE, ''); state = null; w.LCC_STATE = null; show(); },
		on: function (name, fn) { (listeners[name] = listeners[name] || []).push(fn); }
	};

	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
})(window, document);
