/**
 * Scroll passthrough for the configurator iframe, as in the Pro plugin (public/js/scroll-passthrough.js).
 *
 * The configurator posts "<type>-configurator:scroll" with a deltaY when shoppers scroll past the end of
 * its options panel. Without this listener the page never moves while the cursor is over the iframe.
 * Only messages sent by the configurator frame on this page are applied.
 */
(function () {
	if (window.__kijsScrollPassthrough) {
		return;
	}
	window.__kijsScrollPassthrough = true;

	var SCROLL_TYPES = {
		'ring-configurator:scroll': true,
		'bracelet-configurator:scroll': true,
		'necklace-configurator:scroll': true,
		'beads-configurator:scroll': true
	};

	var pending = 0;
	var raf = 0;

	function configuratorFrames() {
		return [
			document.getElementById('kijs-configurator-frame'),
			document.getElementById('kijs-necklace-configurator-frame')
		].filter(Boolean);
	}

	function isFromConfigurator(source) {
		return configuratorFrames().some(function (frame) {
			return frame.contentWindow === source;
		});
	}

	function flush() {
		raf = 0;
		if (pending) {
			window.scrollBy(0, pending);
			pending = 0;
		}
	}

	window.addEventListener('message', function (event) {
		var data = event.data;
		if (!data || !SCROLL_TYPES[data.type] || !isFromConfigurator(event.source)) {
			return;
		}

		var delta = Number(data.deltaY);
		if (!isFinite(delta) || delta === 0) {
			return;
		}

		pending += delta;
		if (!raf) {
			raf = window.requestAnimationFrame(flush);
		}
	});
})();
