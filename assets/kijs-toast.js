/**
 * Toast messages for the plugin's dashboard pages (success, error, warning, info).
 *
 * window.kijsToast(type, message, title) shows one in the top-right corner; it closes by itself after
 * a few seconds (errors stay a little longer), on its close button, or with Escape while focused.
 * Pages hand over server notices (after a form post or redirect) as hidden [data-kijs-toast] elements:
 * their text becomes a toast once the page loads.
 */
(function () {
	'use strict';

	var i18n = window.kijsToastI18n || {};
	var TITLES = {
		success: i18n.success || 'Success',
		error: i18n.error || 'Error',
		warning: i18n.warning || 'Warning',
		info: i18n.info || 'Info'
	};
	var ICONS = {
		success: 'ri-checkbox-circle-line',
		error: 'ri-close-circle-line',
		warning: 'ri-error-warning-line',
		info: 'ri-information-line'
	};
	var DURATION = { success: 5000, info: 5000, warning: 7000, error: 8000 };

	// Wavy left edge of the card (drawn top to bottom; stretched to the card's height).
	var WAVE = 'M0 0H11Q19 4 13 8T13 16T13 24T13 32T13 40T13 48T13 56T13 64T13 72T13 80T13 88T13 96Q17 98 11 100H0Z';

	var region = null;

	function getRegion() {
		if (!region) {
			region = document.createElement('div');
			region.className = 'kijs-toasts';
			document.body.appendChild(region);
		}
		return region;
	}

	function normalize(type) {
		type = String(type || '').toLowerCase();
		if (type === 'updated') {
			return 'success';
		}
		return TITLES[type] ? type : 'info';
	}

	function node(tag, className, text) {
		var el = document.createElement(tag);
		if (className) {
			el.className = className;
		}
		if (text) {
			el.textContent = text;
		}
		return el;
	}

	function close(toast) {
		if (!toast || toast.classList.contains('is-leaving')) {
			return;
		}
		window.clearTimeout(toast.kijsTimer);
		toast.classList.add('is-leaving');
		var remove = function () {
			if (toast.parentNode) {
				toast.parentNode.removeChild(toast);
			}
		};
		toast.addEventListener('animationend', remove);
		window.setTimeout(remove, 400); // in case animations are off
	}

	function show(type, message, title) {
		message = String(message == null ? '' : message).trim();
		if (!message) {
			return null;
		}
		type = normalize(type);

		var toast = node('div', 'kijs-toast is-' + type);
		// Errors interrupt (alert); the rest are announced politely (status).
		toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
		toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');

		var svgNs = 'http://www.w3.org/2000/svg';
		var wave = document.createElementNS(svgNs, 'svg');
		wave.setAttribute('class', 'kijs-toast-wave');
		wave.setAttribute('viewBox', '0 0 20 100');
		wave.setAttribute('preserveAspectRatio', 'none');
		wave.setAttribute('aria-hidden', 'true');
		var path = document.createElementNS(svgNs, 'path');
		path.setAttribute('d', WAVE);
		wave.appendChild(path);

		var iconBox = node('span', 'kijs-toast-icon');
		iconBox.setAttribute('aria-hidden', 'true');
		iconBox.appendChild(node('i', ICONS[type]));

		var text = node('div', 'kijs-toast-text');
		text.appendChild(node('p', 'kijs-toast-title', title || TITLES[type]));
		text.appendChild(node('p', 'kijs-toast-message', message));

		var dismiss = node('button', 'kijs-toast-close');
		dismiss.type = 'button';
		dismiss.setAttribute('aria-label', i18n.dismiss || 'Dismiss');
		dismiss.appendChild(node('i', 'ri-close-line'));
		dismiss.addEventListener('click', function () { close(toast); });

		toast.appendChild(wave);
		toast.appendChild(iconBox);
		toast.appendChild(text);
		toast.appendChild(dismiss);

		toast.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				close(toast);
			}
		});

		// Pause while the pointer or focus is on the toast, so it can be read.
		var start = function () {
			window.clearTimeout(toast.kijsTimer);
			toast.kijsTimer = window.setTimeout(function () { close(toast); }, DURATION[type]);
		};
		var pause = function () { window.clearTimeout(toast.kijsTimer); };
		toast.addEventListener('mouseenter', pause);
		toast.addEventListener('mouseleave', start);
		toast.addEventListener('focusin', pause);
		toast.addEventListener('focusout', start);

		getRegion().appendChild(toast);
		start();
		return toast;
	}

	window.kijsToast = show;

	function seeds() {
		document.querySelectorAll('[data-kijs-toast]').forEach(function (seed) {
			show(seed.getAttribute('data-kijs-toast'), seed.textContent);
			seed.parentNode.removeChild(seed);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', seeds);
	} else {
		seeds();
	}
})();
