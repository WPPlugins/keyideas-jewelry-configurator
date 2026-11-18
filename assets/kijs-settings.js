/**
 * Settings page: configurator preview carousel, as in the Pro app.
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

	function init() {
		var roots = document.querySelectorAll('.kijs-settings-page [data-kijs-carousel]');
		for (var i = 0; i < roots.length; i++) {
			carousel(roots[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
