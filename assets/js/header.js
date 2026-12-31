(function () {
	'use strict';

	var header = document.querySelector('.pa-header');
	if (!header) {
		return;
	}

	var toggle = header.querySelector('.pa-menu-toggle');
	var mobileNav = document.getElementById('pa-mobile-nav');
	var cartLink = header.querySelector('.pa-cart');
	var cartTimer = null;

	function updateCartCount(count) {
		if (!cartLink) {
			return;
		}

		count = Math.max(0, parseInt(count, 10) || 0);

		var singular = cartLink.getAttribute('data-cart-label-singular') || 'Panier : %d article';
		var plural = cartLink.getAttribute('data-cart-label-plural') || 'Panier : %d articles';
		var template = 1 === count ? singular : plural;

		cartLink.setAttribute('aria-label', template.replace('%d', String(count)));

		var badge = cartLink.querySelector('.pa-cart-count');
		if (count > 0) {
			if (!badge) {
				badge = document.createElement('span');
				badge.className = 'pa-cart-count';
				badge.setAttribute('aria-hidden', 'true');
				cartLink.appendChild(badge);
			}
			badge.textContent = count > 99 ? '99+' : String(count);
		} else if (badge) {
			badge.parentNode.removeChild(badge);
		}
	}

	function refreshCartCount() {
		if (!cartLink || !window.fetch) {
			return;
		}

		var endpoint = cartLink.getAttribute('data-cart-endpoint');
		if (!endpoint) {
			return;
		}

		window.fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' })
			.then(function (response) {
				return response.ok ? response.json() : null;
			})
			.then(function (data) {
				if (data && 'undefined' !== typeof data.items_count) {
					updateCartCount(data.items_count);
				}
			})
			.catch(function () {});
	}

	function scheduleCartRefresh() {
		window.clearTimeout(cartTimer);
		cartTimer = window.setTimeout(refreshCartCount, 150);
	}

	if (cartLink && cartLink.getAttribute('data-cart-endpoint')) {
		document.body.addEventListener('wc-blocks_added_to_cart', scheduleCartRefresh);
		document.body.addEventListener('wc-blocks_removed_from_cart', scheduleCartRefresh);
		window.addEventListener('wc-blocks_added_to_cart', scheduleCartRefresh);
		window.addEventListener('wc-blocks_removed_from_cart', scheduleCartRefresh);
		window.addEventListener('wc-blocks_store_sync_required', scheduleCartRefresh);
		window.addEventListener('pageshow', refreshCartCount);

		if (window.jQuery) {
			window.jQuery(document.body).on('added_to_cart removed_from_cart', scheduleCartRefresh);
		}
	}

	function setOpen(open) {
		if (!toggle || !mobileNav) {
			return;
		}

		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
		header.classList.toggle('is-nav-open', open);

		if (open) {
			mobileNav.removeAttribute('hidden');
		} else {
			mobileNav.setAttribute('hidden', '');
		}
	}

	if (toggle && mobileNav) {
		toggle.addEventListener('click', function () {
			setOpen(toggle.getAttribute('aria-expanded') !== 'true');
		});

		document.addEventListener('keydown', function (event) {
			if ('Escape' === event.key && toggle.getAttribute('aria-expanded') === 'true') {
				setOpen(false);
				toggle.focus();
			}
		});

		document.addEventListener('click', function (event) {
			if (toggle.getAttribute('aria-expanded') === 'true' && !header.contains(event.target)) {
				setOpen(false);
			}
		});

		mobileNav.addEventListener('click', function (event) {
			if (event.target.closest('a')) {
				setOpen(false);
			}
		});

		window.addEventListener('resize', function () {
			if (window.innerWidth >= 768 && toggle.getAttribute('aria-expanded') === 'true') {
				setOpen(false);
			}
		});
	}

	function onScroll() {
		header.classList.toggle('is-scrolled', window.scrollY > 6);
	}

	onScroll();
	window.addEventListener('scroll', onScroll, { passive: true });
})();
