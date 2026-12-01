/**
 * App Overview:
 * - setup wizard: one step open at a time, picked from the tabs (click or arrow keys) or Back / Next;
 * - copy buttons for the configurator page links;
 * - "Trusted by" jeweler names shown one group at a time, like the Pro app.
 * Without JavaScript every wizard step and the first group of names stay visible.
 */
(function () {
	'use strict';

	var INTERVAL = 2500;

	/* Setup wizard */
	function wizard(root) {
		// Step tabs only: panels inside a step may have tabs of their own (Appearance).
		var tabs = Array.prototype.slice.call(root.querySelectorAll('.kijs-wizard-tabs > [role="tab"]'));
		var viewing = root.querySelector('[data-kijs-wizard-viewing]');
		var complete = root.querySelector('[data-kijs-wizard-complete]');
		if (!tabs.length) {
			return;
		}

		function panelOf(tab) {
			return document.getElementById(tab.getAttribute('aria-controls'));
		}

		function show(index, focus) {
			tabs.forEach(function (tab, i) {
				var current = i === index;
				var state = tab.querySelector('[data-kijs-tab-state]');

				tab.setAttribute('aria-selected', current ? 'true' : 'false');
				tab.tabIndex = current ? 0 : -1;
				tab.classList.toggle('is-current', current);
				panelOf(tab).classList.toggle('is-current', current);

				// Steps left to do read "In progress" while open, as in the Pro app.
				if (state && tab.getAttribute('data-kijs-state-done') !== '1') {
					state.textContent = current
						? tab.getAttribute('data-kijs-state-current')
						: tab.getAttribute('data-kijs-state-idle');
				}
			});

			if (complete) {
				complete.classList.remove('is-current');
			}

			if (viewing) {
				viewing.textContent = ' · ' + (viewing.getAttribute('data-label') || 'Viewing step %d').replace('%d', String(index + 1));
				viewing.hidden = false;
			}

			if (focus === 'tab') {
				tabs[index].focus();
			} else if (focus === 'panel') {
				panelOf(tabs[index]).focus({ preventScroll: true });
				var top = root.getBoundingClientRect().top;
				if (top < 0) {
					root.scrollIntoView({ block: 'start' });
				}
			}
		}

		tabs.forEach(function (tab, i) {
			tab.addEventListener('click', function () {
				show(i);
			});

			tab.addEventListener('keydown', function (event) {
				var next = null;
				if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
					next = (i + 1) % tabs.length;
				} else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
					next = (i - 1 + tabs.length) % tabs.length;
				} else if (event.key === 'Home') {
					next = 0;
				} else if (event.key === 'End') {
					next = tabs.length - 1;
				}
				if (next !== null) {
					event.preventDefault();
					show(next, 'tab');
				}
			});
		});

		/* "You're all set": no step open, as in the Pro app once every step is complete. */
		function showComplete() {
			tabs.forEach(function (tab) {
				tab.setAttribute('aria-selected', 'false');
				tab.classList.remove('is-current');
				panelOf(tab).classList.remove('is-current');
			});
			tabs[0].tabIndex = 0;
			if (viewing) {
				viewing.hidden = true;
			}
			var title = root.querySelector('#kijs-wizard-title');
			var desc = root.querySelector('.kijs-wizard-head .kijs-card-desc');
			var count = root.querySelector('.kijs-wizard-count > span');
			if (title) {
				title.textContent = root.getAttribute('data-kijs-complete-title');
			}
			if (desc) {
				desc.textContent = root.getAttribute('data-kijs-complete-desc');
			}
			if (count) {
				count.textContent = root.getAttribute('data-kijs-complete-title');
			}
			complete.classList.add('is-current');
			complete.focus({ preventScroll: true });
			if (root.getBoundingClientRect().top < 0) {
				root.scrollIntoView({ block: 'start' });
			}
		}

		/* A step finished in the page (e.g. Done in Appearance): mark its tab complete, then open the next step left, or "You're all set". */
		root.addEventListener('kijs:step-done', function (event) {
			var tab = root.querySelector('#kijs-step-tab-' + event.detail.key);
			if (tab) {
				tab.setAttribute('data-kijs-state-done', '1');
				tab.classList.add('is-done');
				tab.querySelector('.kijs-wizard-tab-icon').innerHTML = '<i class="ri-check-line"></i>';
				tab.querySelector('[data-kijs-tab-state]').textContent = root.getAttribute('data-kijs-complete-state');
			}
			var next = -1;
			tabs.some(function (t, i) {
				if (t.getAttribute('data-kijs-state-done') !== '1') {
					next = i;
					return true;
				}
				return false;
			});
			if (next === -1 && complete) {
				showComplete();
			} else if (next !== -1) {
				show(next, 'panel');
			}
		});

		/* Store pages: "Continue" finishes that step on its own (KIJS_Admin::ajax_pages_step_done()). */
		root.addEventListener('click', function (event) {
			var button = event.target.closest('[data-kijs-pages-done]');
			if (!button || !root.contains(button) || button.disabled) {
				return;
			}
			button.disabled = true;
			var body = new URLSearchParams();
			body.append('action', 'kijs_pages_step_done');
			body.append('nonce', button.getAttribute('data-nonce'));
			fetch(button.getAttribute('data-ajax-url'), {
				method: 'POST',
				credentials: 'same-origin',
				body: body
			}).then(function (response) {
				return response.json();
			}).then(function (json) {
				if (!json || !json.success) {
					throw new Error((json && json.data && json.data.message) || 'error');
				}
				root.dispatchEvent(new CustomEvent('kijs:step-done', { detail: { key: button.getAttribute('data-key') } }));
			}).catch(function () {
				button.disabled = false;
			});
		});

		root.addEventListener('click', function (event) {
			var button = event.target.closest('[data-kijs-goto]');
			if (button && root.contains(button)) {
				show(parseInt(button.getAttribute('data-kijs-goto'), 10), 'panel');
			}
		});
	}

	/* Copy a page link */
	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}

		// Fallback for http:// admin screens, where the Clipboard API is not available.
		return new Promise(function (resolve, reject) {
			var field = document.createElement('textarea');
			field.value = text;
			field.setAttribute('readonly', '');
			field.style.position = 'fixed';
			field.style.opacity = '0';
			document.body.appendChild(field);
			field.focus();
			field.select();
			try {
				field.setSelectionRange(0, field.value.length);
			} catch (e) {}
			var ok = false;
			try {
				ok = document.execCommand('copy');
			} catch (e) {
				ok = false;
			}
			document.body.removeChild(field);
			if (ok) {
				resolve();
			} else {
				reject(new Error('copy failed'));
			}
		});
	}

	function copyButtons(scope) {
		scope.addEventListener('click', function (event) {
			var button = event.target.closest('[data-kijs-copy]');
			if (!button) {
				return;
			}

			var label = button.getAttribute('aria-label');
			var icon = button.querySelector('i');

			copyText(button.getAttribute('data-kijs-copy')).then(function () {
				button.classList.add('is-copied');
				button.setAttribute('aria-label', button.getAttribute('data-kijs-copied'));
				button.title = button.getAttribute('data-kijs-copied');
				if (icon) {
					icon.className = 'ri-check-line';
				}
				window.setTimeout(function () {
					button.classList.remove('is-copied');
					button.setAttribute('aria-label', label);
					button.title = label;
					if (icon) {
						icon.className = 'ri-file-copy-line';
					}
				}, 1800);
			}).catch(function () {});
		});
	}

	/* Filter & Pricing preview: "Show all" / "Show fewer" on long option groups */
	function showMore(scope) {
		scope.addEventListener('click', function (event) {
			var button = event.target.closest('[data-kijs-fp-more]');
			if (!button) {
				return;
			}

			var group = button.closest('.kijs-fp-group');
			var expanded = !group.classList.contains('is-expanded');

			group.classList.toggle('is-expanded', expanded);
			button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
			button.textContent = button.getAttribute(expanded ? 'data-kijs-fp-less' : 'data-kijs-fp-more');
		});
	}

	/* "Trusted by" names */
	function rotate(list) {
		var groups = list.querySelectorAll('.kijs-jewelers-group');
		if (groups.length < 2) {
			return;
		}

		var current = 0;
		var paused = false;

		list.classList.add('is-rotating');

		list.addEventListener('mouseenter', function () { paused = true; });
		list.addEventListener('mouseleave', function () { paused = false; });
		list.addEventListener('focusin', function () { paused = true; });
		list.addEventListener('focusout', function () { paused = false; });

		window.setInterval(function () {
			if (paused || document.hidden) {
				return;
			}

			groups[current].classList.remove('is-active');
			current = (current + 1) % groups.length;
			groups[current].classList.add('is-active');
		}, INTERVAL);
	}

	function init() {
		var page = document.querySelector('.kijs-overview');
		if (!page) {
			return;
		}

		var wizards = page.querySelectorAll('[data-kijs-wizard]');
		for (var w = 0; w < wizards.length; w++) {
			wizard(wizards[w]);
		}

		copyButtons(page);
		showMore(page);

		var lists = page.querySelectorAll('.kijs-jewelers');
		for (var i = 0; i < lists.length; i++) {
			rotate(lists[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
