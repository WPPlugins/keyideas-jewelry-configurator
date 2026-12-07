/**
 * Settings page: configurator page names (checked while typing) and the configurator preview carousel, as in the Pro app.
 * Shows one slide at a time, moves on every few seconds and pauses on hover, focus or a hidden tab.
 * Without JavaScript the slides stay in a sideways scrolling row.
 */
(function () {
	'use strict';

	var INTERVAL = 4000;

	function carousel(root) {
		var slides = root.querySelectorAll('.kijs-set-slide');
		var dots = root.querySelectorAll('[data-kijs-slide]');
		var current = 0;
		var paused = false;

		if (slides.length < 2) {
			return;
		}

		root.classList.add('is-enhanced');

		function show(index) {
			current = (index + slides.length) % slides.length;
			for (var i = 0; i < slides.length; i++) {
				slides[i].classList.toggle('is-current', i === current);
				dots[i].setAttribute('aria-current', i === current ? 'true' : 'false');
			}
		}

		for (var d = 0; d < dots.length; d++) {
			dots[d].addEventListener('click', function (event) {
				show(parseInt(event.currentTarget.getAttribute('data-kijs-slide'), 10));
			});
		}

		root.addEventListener('mouseenter', function () { paused = true; });
		root.addEventListener('mouseleave', function () { paused = false; });
		root.addEventListener('focusin', function () { paused = true; });
		root.addEventListener('focusout', function () { paused = false; });

		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return;
		}

		window.setInterval(function () {
			if (!paused && !document.hidden) {
				show(current + 1);
			}
		}, INTERVAL);
	}

	var CHECK_DELAY = 650;

	/** Lowercase letters, numbers and hyphens, as WordPress page names. */
	function cleanSlug(value) {
		return value.toLowerCase().replace(/[\s_]+/g, '-').replace(/[^a-z0-9-]/g, '').replace(/-{2,}/g, '-').slice(0, 60);
	}

	function trimSlug(value) {
		return value.replace(/^-+|-+$/g, '');
	}

	/**
	 * One configurator page row: the page name is checked a moment after typing stops. For a created page,
	 * a changed name swaps Created / Preview for Cancel / Save page and shows that the old page stays.
	 */
	function pageRow(form, config) {
		var input = form.querySelector('[data-kijs-page-name]');
		var hint = form.querySelector('[data-kijs-page-hint]');
		var warning = form.querySelector('[data-kijs-page-warning]');
		var submit = form.querySelector('[data-kijs-page-submit]');
		var cancel = form.querySelector('[data-kijs-page-cancel]');
		var views = form.querySelectorAll('[data-kijs-page-view]');
		var savedSlug = form.getAttribute('data-saved-slug') || '';
		var i18n = config.i18n || {};
		var timer = null;
		var request = 0;
		var blocked = false;

		if (!input || !submit) {
			return;
		}

		function showHint(status, message) {
			if (!hint) {
				return;
			}
			hint.hidden = !message;
			hint.textContent = message || '';
			hint.className = 'kijs-set-pagename-hint' + (status ? ' is-' + status : '');
			hint.setAttribute('role', status === 'error' ? 'alert' : 'status');
		}

		function render() {
			var slug = trimSlug(input.value);
			var renamed = savedSlug !== '' && slug !== savedSlug;
			if (savedSlug !== '') {
				for (var v = 0; v < views.length; v++) {
					views[v].hidden = renamed;
				}
				submit.hidden = !renamed;
				if (cancel) {
					cancel.hidden = !renamed;
				}
				if (warning) {
					warning.hidden = !renamed;
				}
			}
			submit.disabled = !slug || blocked;
		}

		function check() {
			var slug = trimSlug(input.value);
			var id = ++request;
			blocked = false;
			if (!slug) {
				showHint('error', i18n.empty);
				blocked = true;
				render();
				return;
			}
			if (slug === savedSlug) {
				showHint('', '');
				render();
				return;
			}
			showHint('checking', i18n.checking);
			var body = new FormData();
			body.append('action', 'kijs_check_page_slug');
			body.append('nonce', config.nonce);
			body.append('catalog_id', form.getAttribute('data-catalog-id'));
			body.append('slug', slug);
			fetch(config.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
				.then(function (response) { return response.json(); })
				.then(function (result) {
					if (id !== request) {
						return;
					}
					var data = (result && result.data) || {};
					if (!result || !result.success) {
						showHint('error', data.message || i18n.failed);
						return;
					}
					blocked = data.status === 'error';
					showHint(data.status, data.message);
					render();
				})
				.catch(function () {
					if (id === request) {
						showHint('error', i18n.failed);
					}
				});
		}

		input.addEventListener('input', function () {
			var cleaned = cleanSlug(input.value);
			if (cleaned !== input.value) {
				input.value = cleaned;
			}
			request++; // drop the answer of an older check
			blocked = false;
			showHint('', '');
			render();
			window.clearTimeout(timer);
			timer = window.setTimeout(check, CHECK_DELAY);
		});

		input.addEventListener('blur', function () {
			var trimmed = trimSlug(input.value);
			if (trimmed !== input.value) {
				input.value = trimmed;
				window.clearTimeout(timer);
				check();
			}
		});

		if (cancel) {
			cancel.addEventListener('click', function () {
				window.clearTimeout(timer);
				request++;
				input.value = savedSlug;
				blocked = false;
				showHint('', '');
				render();
			});
		}

		form.addEventListener('submit', function (event) {
			input.value = trimSlug(input.value);
			if (!input.value || blocked || (savedSlug !== '' && input.value === savedSlug)) {
				event.preventDefault();
				return;
			}
			submit.disabled = true;
			submit.textContent = i18n.saving || submit.textContent;
		});

		render();
	}

	function init() {
		var roots = document.querySelectorAll('.kijs-settings-page [data-kijs-carousel]');
		for (var i = 0; i < roots.length; i++) {
			carousel(roots[i]);
		}

		var config = window.kijsSettings;
		if (config && window.fetch && window.FormData) {
			var rows = document.querySelectorAll('.kijs-settings-page [data-kijs-page-row]');
			for (var r = 0; r < rows.length; r++) {
				pageRow(rows[r], config);
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
