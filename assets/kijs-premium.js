/**
 * Premium Features page: Free vs Pro row filter, feature group tabs, and the gallery with its lightbox.
 */
(function () {
	'use strict';

	var page = document.querySelector('.kijs-premium-page');
	if (!page) {
		return;
	}

	/* Free vs Pro: "All features" or only the rows Pro adds */
	page.querySelectorAll('[data-kijs-compare]').forEach(function (wrap) {
		var buttons = wrap.querySelectorAll('[data-kijs-compare-filter]');
		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				var proOnly = button.getAttribute('data-kijs-compare-filter') === 'pro';
				buttons.forEach(function (other) {
					var active = other === button;
					other.classList.toggle('is-active', active);
					other.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
				wrap.querySelectorAll('tbody tr').forEach(function (row) {
					row.hidden = proOnly && !row.hasAttribute('data-pro-only');
				});
			});
		});
	});

	/* Feature groups: one tab panel at a time, arrow keys move between tabs */
	page.querySelectorAll('[data-kijs-tabs]').forEach(function (wrap) {
		var tabs = Array.prototype.slice.call(wrap.querySelectorAll('[role="tab"]'));

		function select(tab) {
			tabs.forEach(function (other) {
				var active = other === tab;
				other.classList.toggle('is-active', active);
				other.setAttribute('aria-selected', active ? 'true' : 'false');
				other.setAttribute('tabindex', active ? '0' : '-1');
				var panel = document.getElementById(other.getAttribute('aria-controls'));
				if (panel) {
					panel.hidden = !active;
				}
			});
		}

		tabs.forEach(function (tab, index) {
			tab.addEventListener('click', function () {
				select(tab);
			});
			tab.addEventListener('keydown', function (event) {
				var step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
				if (!step) {
					return;
				}
				event.preventDefault();
				var next = tabs[(index + step + tabs.length) % tabs.length];
				select(next);
				next.focus();
			});
		});
	});

	/* Gallery: thumbnails change the featured image; the featured image opens the lightbox */
	var lightbox = page.querySelector('[data-kijs-lightbox]');
	var lightboxImg = lightbox ? lightbox.querySelector('img') : null;
	var lastFocus = null;

	function closeLightbox() {
		if (!lightbox || lightbox.hidden) {
			return;
		}
		lightbox.hidden = true;
		document.body.classList.remove('kijs-pro-lightbox-open');
		if (lastFocus) {
			lastFocus.focus();
		}
	}

	page.querySelectorAll('[data-kijs-gallery]').forEach(function (gallery) {
		var stage = gallery.querySelector('[data-kijs-gallery-stage]');
		var stageImg = stage ? stage.querySelector('img') : null;
		var caption = gallery.querySelector('[data-kijs-gallery-caption]');
		var counter = gallery.querySelector('[data-kijs-gallery-index]');
		var thumbs = gallery.querySelectorAll('.kijs-pro-gallery-thumb');

		thumbs.forEach(function (thumb) {
			thumb.addEventListener('click', function () {
				thumbs.forEach(function (other) {
					var active = other === thumb;
					other.classList.toggle('is-active', active);
					other.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
				if (stageImg) {
					stageImg.src = thumb.getAttribute('data-src');
					stageImg.alt = thumb.getAttribute('data-caption') || '';
				}
				if (caption) {
					caption.textContent = thumb.getAttribute('data-caption') || '';
				}
				if (counter) {
					counter.textContent = thumb.getAttribute('data-index') || '';
				}
			});
		});

		if (stage && stageImg && lightbox && lightboxImg) {
			stage.addEventListener('click', function () {
				lastFocus = stage;
				lightboxImg.src = stageImg.src;
				lightboxImg.alt = stageImg.alt;
				lightbox.hidden = false;
				document.body.classList.add('kijs-pro-lightbox-open');
				var close = lightbox.querySelector('.kijs-pro-lightbox-close');
				if (close) {
					close.focus();
				}
			});
		}
	});

	if (lightbox) {
		lightbox.addEventListener('click', function (event) {
			if (event.target !== lightboxImg) {
				closeLightbox();
			}
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				closeLightbox();
			}
		});
	}
})();
