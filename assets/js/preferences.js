(function () {
	'use strict';

	var STORAGE_KEY = 'paraatlas_prefs_v1';
	var COOKIE_DONE = 'pa_prefs_done';
	var COOKIE_CURRENCY = 'pa_currency';
	var YEAR = 60 * 60 * 24 * 365;

	var modal = document.getElementById('pa-prefs-modal');

	function readStore() {
		try {
			var raw = window.localStorage.getItem(STORAGE_KEY);
			return raw ? JSON.parse(raw) : null;
		} catch (e) {
			return null;
		}
	}

	function writeStore(value) {
		try {
			window.localStorage.setItem(STORAGE_KEY, JSON.stringify(value));
		} catch (e) {}
	}

	function readCookie(name) {
		var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'));
		return match ? decodeURIComponent(match[1]) : '';
	}

	function writeCookie(name, value) {
		document.cookie = name + '=' + encodeURIComponent(value) + '; max-age=' + YEAR + '; path=/; SameSite=Lax';
	}

	function currentLang() {
		var select = document.querySelector('[data-pa-lang-select]');
		if (select && select.selectedOptions && select.selectedOptions[0]) {
			return select.selectedOptions[0].getAttribute('data-lang') || 'fr';
		}
		return 'fr';
	}

	function langUrl(code) {
		var select = document.querySelector('[data-pa-lang-select]');
		if (select) {
			var option = select.querySelector('option[data-lang="' + code + '"]');
			if (option && option.value) {
				return option.value;
			}
			var radio = modal ? modal.querySelector('input[name="pa-pref-lang"][value="' + code + '"]') : null;
			if (radio && radio.getAttribute('data-url')) {
				return radio.getAttribute('data-url');
			}
		}
		// Fallback for the TranslatePress subdirectory structure.
		var url = new URL(window.location.href);
		url.pathname = url.pathname.replace(/^\/ar(\/|$)/, '/');
		if ('ar' === code) {
			url.pathname = '/ar' + (url.pathname.charAt(0) === '/' ? url.pathname : '/' + url.pathname);
		}
		return url.toString();
	}

	function savePrefs(lang, currency) {
		writeStore({ lang: lang, currency: currency, done: true, ts: Date.now() });
		writeCookie(COOKIE_DONE, '1');
		writeCookie(COOKIE_CURRENCY, currency);
	}

	function currentCurrency() {
		var select = document.querySelector('[data-pa-currency-select]');
		return select ? select.value : 'MAD';
	}

	// Keep the cookies in sync with a previously stored choice.
	var stored = readStore();
	if (stored && stored.done) {
		if (stored.currency && !readCookie(COOKIE_CURRENCY) && !new URLSearchParams(window.location.search).has('pa_currency')) {
			writeCookie(COOKIE_CURRENCY, stored.currency);
		}
	}

	// Header switchers.
	var langSelect = document.querySelector('[data-pa-lang-select]');
	if (langSelect) {
		langSelect.addEventListener('change', function () {
			var target = langSelect.value;
			if (!target) {
				return;
			}
			var prefs = readStore() || { currency: currentCurrency(), done: true };
			prefs.lang = langSelect.selectedOptions[0] ? langSelect.selectedOptions[0].getAttribute('data-lang') : 'fr';
			prefs.done = true;
			writeStore(prefs);
			window.location.href = target;
		});
	}

	var currencySelect = document.querySelector('[data-pa-currency-select]');
	if (currencySelect) {
		currencySelect.addEventListener('change', function () {
			var code = currencySelect.value;
			var prefs = readStore() || { lang: currentLang(), done: true };
			prefs.currency = code;
			prefs.done = true;
			writeStore(prefs);
			writeCookie(COOKIE_CURRENCY, code);
			var url = new URL(window.location.href);
			url.searchParams.set('pa_currency', code);
			window.location.href = url.toString();
		});
	}

	// Refresh the MAD payable amount shown in the Cart/Checkout notice.
	function refreshPayableTotal() {
		var notice = document.querySelector('.pa-currency-notice');
		if (!notice || !window.fetch) {
			return;
		}
		window.fetch('/wp-json/paraatlas/v1/mad-total', { credentials: 'same-origin', cache: 'no-store' })
			.then(function (response) {
				return response.ok ? response.json() : null;
			})
			.then(function (data) {
				if (!data || !data.amount) {
					return;
				}
				var target = notice.querySelector('.pa-mad-payable');
				if (target) {
					target.textContent = data.amount;
				}
				notice.setAttribute('data-mad-payable', data.amount);
			})
			.catch(function () {});
	}
	if (document.querySelector('.pa-currency-notice')) {
		refreshPayableTotal();
		window.addEventListener('wc-blocks_store_sync_required', refreshPayableTotal);
		window.addEventListener('wc-blocks_added_to_cart', refreshPayableTotal);
		window.addEventListener('wc-blocks_removed_from_cart', refreshPayableTotal);
	}

	// First-visit popup.
	if (!modal) {
		return;
	}

	function openModal() {
		modal.hidden = false;
		window.requestAnimationFrame(function () {
			modal.classList.add('is-open');
		});
		document.documentElement.classList.add('pa-prefs-open');
		var checked = modal.querySelector('input[name="pa-pref-currency"]:checked') || modal.querySelector('input[name="pa-pref-currency"]');
		if (checked) {
			checked.focus();
		}
	}

	function closeModal(keepDefaults) {
		modal.classList.remove('is-open');
		document.documentElement.classList.remove('pa-prefs-open');
		if (keepDefaults) {
			savePrefs('fr', 'MAD');
			var frUrl = langUrl('fr');
			if ('ar' === currentLang() && frUrl) {
				window.location.href = frUrl;
				return;
			}
		}
		window.setTimeout(function () {
			modal.hidden = true;
		}, 200);
	}

	if (!stored || !stored.done) {
		openModal();
	}

	modal.querySelectorAll('[data-pa-prefs-close]').forEach(function (button) {
		button.addEventListener('click', function () {
			closeModal(true);
		});
	});

	var confirmButton = modal.querySelector('[data-pa-prefs-confirm]');
	if (confirmButton) {
		confirmButton.addEventListener('click', function () {
			var langRadio = modal.querySelector('input[name="pa-pref-lang"]:checked');
			var currencyRadio = modal.querySelector('input[name="pa-pref-currency"]:checked');
			var lang = langRadio ? langRadio.value : 'fr';
			var currency = currencyRadio ? currencyRadio.value : 'MAD';
			savePrefs(lang, currency);
			var target = langRadio && langRadio.getAttribute('data-url') ? langRadio.getAttribute('data-url') : langUrl(lang);
			// Always add pa_currency so the server sets/confirms the cookie on the target page.
			try {
				var url = new URL(target, window.location.origin);
				url.searchParams.set('pa_currency', currency);
				target = url.toString();
			} catch (e) {}
			window.location.href = target;
		});
	}

	document.addEventListener('keydown', function (event) {
		if (modal.hidden) {
			return;
		}
		if ('Escape' === event.key) {
			event.preventDefault();
			closeModal(true);
			return;
		}
		if ('Tab' === event.key) {
			var focusable = Array.prototype.filter.call(
				modal.querySelectorAll('button, input, select, a[href], [tabindex]:not([tabindex="-1"])'),
				function (el) {
					return !el.disabled && el.offsetParent !== null;
				}
			);
			if (!focusable.length) {
				return;
			}
			var first = focusable[0];
			var last = focusable[focusable.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});
})();
