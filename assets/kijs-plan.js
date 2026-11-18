/**
 * Plan page: Yearly / Monthly switch on the Paid plan card, as in the Pro app.
 * Swaps the price, its note and the button label; the "Best Value" badge shows for Yearly only.
 * Without JavaScript the card stays on Yearly.
 */
(function () {
	'use strict';

	function init(card) {
		var options = card.querySelectorAll('[data-kijs-cycle]');
		var price = card.querySelector('[data-kijs-plan-price]');
		var per = card.querySelector('[data-kijs-plan-per]');
		var note = card.querySelector('[data-kijs-plan-note]');
		var button = card.querySelector('[data-kijs-plan-button]');

		function select(option, focus) {
			for (var i = 0; i < options.length; i++) {
				var on = options[i] === option;
				options[i].setAttribute('aria-checked', on ? 'true' : 'false');
				options[i].tabIndex = on ? 0 : -1;
			}

			card.setAttribute('data-kijs-billing', option.getAttribute('data-kijs-cycle'));
			price.textContent = option.getAttribute('data-price');
			per.textContent = option.getAttribute('data-per');
			note.textContent = option.getAttribute('data-note');
			button.textContent = option.getAttribute('data-button');

			if (focus) {
				option.focus();
			}
		}

		Array.prototype.forEach.call(options, function (option, i) {
			option.tabIndex = option.getAttribute('aria-checked') === 'true' ? 0 : -1;

			option.addEventListener('click', function () {
				select(option);
			});

			// Radio group keys: arrows move the choice.
			option.addEventListener('keydown', function (event) {
				var step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
				if (step) {
					event.preventDefault();
					select(options[(i + step + options.length) % options.length], true);
				}
			});
		});
	}

	function start() {
		var cards = document.querySelectorAll('.kijs-plan-page [data-kijs-plan]');
		for (var i = 0; i < cards.length; i++) {
			init(cards[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
