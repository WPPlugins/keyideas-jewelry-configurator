/**
 * App Overview → Filter & Pricing: the ring catalog grid, as in the Pro app.
 *
 * Loads the store's ring types and V2 pricing (products and stones rows) through admin-ajax
 * (kijs_fp_load), draws the ring types and one card per pricing row in the Pro app's groups (Ring and
 * Jewelry tabs), and lets the
 * merchant pick a jewelry catalog (Necklace, Bracelet, Beaded; each saved on its own), tick options on or off, change prices, drag options into order, switch whole groups on or off
 * and set the lab carat range. Search, the Cards / List layout and the All / Shown / Hidden filter only
 * change the view. Saving (Save, or Save & Continue) sends what changed (kijs_fp_save): the ring types
 * as a store setting and the rows as the store's pricing CSVs, as the Pro app does.
 */
(function () {
	'use strict';

	var config = window.kijsFilterPricing;
	var root = document.querySelector('[data-kijs-fp]');
	if (!config || !root) {
		return;
	}

	var t = config.i18n;
	var COLLAPSE = 10;

	/*
	 * Groups in the Pro app's order. src: the CSV a row comes from; match: which rows belong to it.
	 * drag: the storefront shows the group in the saved order. Metals (split into color and purity
	 * buttons), stone shapes and colored diamonds always show in the configurator's own order, so they
	 * have no drag handle.
	 */
	var GROUPS = [
		{ key: 'head', src: 'products', match: productType('head'), drag: true, collapse: true },
		{ key: 'shank', src: 'products', match: productType('shank'), drag: true, collapse: true },
		{ key: 'metal', src: 'products', match: productType('metal'), collapse: true },
		{ key: 'labCarat', src: 'stones', match: carat('lab'), range: true },
		{ key: 'natCarat', src: 'stones', match: carat('natural') },
		{ key: 'quality', src: 'stones', match: ruleType('grade'), unit: '%' },
		{ key: 'shape', src: 'stones', match: ruleType('shape'), collapse: true },
		{ key: 'band', src: 'products', match: productType('band'), drag: true, toggle: true },
		{ key: 'bandWidth', src: 'products', match: productType('bandwidth'), drag: true, toggle: true },
		{ key: 'colored', src: 'stones', match: ruleType('colored_diamond'), toggle: true },
		{ key: 'gemstone', src: 'stones', match: ruleType('gemstone'), drag: true, toggle: true },
		{ key: 'sidestone', src: 'stones', match: ruleType('sidestone'), drag: true, toggle: true }
	];

	/*
	 * Jewelry catalogs of the "Jewelry catalog" dropdown, as in the Pro app. Each catalog's groups are its
	 * CSV's product types, in the order they first appear, with the required ones first (REQUIRED: no
	 * on/off switch). HIDDEN types are not shown (still saved); NO_DRAG groups keep their own order.
	 */
	var CATALOGS = ['necklace', 'bracelet', 'beaded'];
	var REQUIRED = {
		necklace: ['chain', 'metal', 'chain_length'],
		bracelet: ['chain', 'metal'],
		beaded: ['string_length', 'style', 'bead', 'bead_size', 'spacer', 'charm', 'metalic_spacer', 'thread_color']
	};
	var HIDDEN = { necklace: [], bracelet: ['bracelet_size'], beaded: [] };
	var NO_DRAG = ['string_length'];

	function jewelryGroups(catalog) {
		var rows = state && state[catalog] ? state[catalog] : [];
		var types = [];
		rows.forEach(function (row) {
			var type = lc(row.product_type);
			if (type && types.indexOf(type) === -1 && HIDDEN[catalog].indexOf(type) === -1) {
				types.push(type);
			}
		});
		var groups = types.map(function (type, order) {
			var required = REQUIRED[catalog].indexOf(type) !== -1;
			return {
				key: catalog + '-' + type,
				type: type,
				catalog: catalog,
				src: catalog,
				order: order,
				required: required,
				match: productType(type),
				drag: NO_DRAG.indexOf(type) === -1,
				toggle: !required,
				collapse: true
			};
		});
		// Required groups first, then the rest, each in CSV order (a stable sort, as in the Pro app).
		return groups.sort(function (a, b) {
			return (Number(b.required) - Number(a.required)) || (a.order - b.order);
		});
	}

	function allJewelryGroups() {
		return CATALOGS.reduce(function (all, catalog) {
			return all.concat(jewelryGroups(catalog));
		}, []);
	}

	var PRICE = { products: 'price', stones: 'value', necklace: 'price', bracelet: 'price', beaded: 'price' };

	function activeGroups() {
		return view.config === 'jewelry' ? jewelryGroups(view.catalog) : GROUPS;
	}

	function labelsOf(group) {
		if (group.catalog) {
			if (t.jewelryGroups[group.type]) {
				return t.jewelryGroups[group.type];
			}
			var name = group.type.replace(/_/g, ' ');
			return [name.charAt(0).toUpperCase() + name.slice(1), name];
		}
		return t.groups[group.key];
	}

	var state = null;     // { products: [rows], stones: [rows], ringTypes: {engagement, wedding} }; rows carry an _id
	var saved = '';       // catalog as last loaded / saved, to know when there are unsaved changes
	var savedRing = '';   // ring types as last loaded / saved
	var RING_TYPES = [
		{ key: 'engagement', icon: 'heads/4-prongs.webp' },
		{ key: 'wedding', icon: 'bands/plain.webp' }
	];
	var view = { search: '', filter: 'all', layout: 'cards', config: 'ring', catalog: 'necklace' };
	var savedJewelry = {}; // each jewelry catalog's rows as last loaded / saved
	var jewelryError = {}; // each jewelry catalog's load error, if any
	var busy = false;
	var nextId = 1;

	var els = {
		groups: root.querySelector('[data-kijs-fp-groups]'),
		count: root.querySelector('[data-kijs-fp-count]'),
		source: root.querySelector('[data-kijs-fp-source]'),
		bar: root.querySelector('[data-kijs-fp-savebar]'),
		banner: root.querySelector('[data-kijs-fp-banner]'),
		continueLabel: document.querySelector('[data-kijs-fp-continue-label]'),
		status: root.querySelector('[data-kijs-fp-status]'),
		save: root.querySelector('[data-kijs-fp-save]'),
		discard: root.querySelector('[data-kijs-fp-discard]'),
		search: root.querySelector('[data-kijs-fp-search]'),
		catalog: root.querySelector('[data-kijs-fp-catalog]'),
		catalogUrl: root.querySelector('[data-kijs-fp-catalog-url]'),
		body: root.querySelector('.kijs-fp-body')
	};

	/* ---------- helpers ---------- */

	function lc(value) {
		return String(value == null ? '' : value).trim().toLowerCase();
	}

	function productType(type) {
		return function (row) { return lc(row.product_type) === type; };
	}

	function ruleType(type) {
		return function (row) { return lc(row.rule_type) === type; };
	}

	function carat(color) {
		return function (row) { return lc(row.rule_type) === 'carat' && lc(row.color) === color; };
	}

	function sprintf(text) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return String(text).replace(/%(\d+\$)?([sd])/g, function (m, pos) {
			var value = pos ? args[parseInt(pos, 10) - 1] : args[i++];
			return value == null ? '' : String(value);
		});
	}

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (key) {
			var value = attrs[key];
			if (value === false || value == null) {
				return;
			}
			if (key === 'class') {
				node.className = value;
			} else if (key === 'text') {
				node.textContent = value;
			} else {
				node.setAttribute(key, value === true ? '' : value);
			}
		});
		(children || []).forEach(function (child) {
			if (child) {
				node.appendChild(child);
			}
		});
		return node;
	}

	function titleCase(slug) {
		return String(slug).replace(/[-_]+/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
	}

	function formatNumber(value) {
		var n = parseFloat(value);
		return isNaN(n) ? String(value) : String(Math.round(n * 1000) / 1000);
	}

	function clean(rows) {
		return rows.map(function (row) {
			var copy = {};
			Object.keys(row).forEach(function (key) {
				if (key !== '_id') {
					copy[key] = row[key];
				}
			});
			return copy;
		});
	}

	function snapshot() {
		return JSON.stringify({ products: clean(state.products), stones: clean(state.stones) });
	}

	function isActive(row) {
		return lc(row.status) !== 'inactive';
	}

	function rowsOf(group) {
		return state[group.src].filter(group.match);
	}

	/*
	 * Necklace chain lengths, priced the way the storefront prices them: it always offers 16" and 18"
	 * (they cannot be hidden there), 16" costs the 16 inch row (NCL16) and 18" costs 16 inch + the 18 inch
	 * row (NCL18), so the 18 inch row is the extra over 16 inch. A hidden length row makes the storefront
	 * fall back to its own default price ($50 for 18"), so lengths stay on.
	 */
	function isNecklaceLength(group) {
		return group.catalog === 'necklace' && group.type === 'chain_length';
	}

	function lengthCode(row) {
		return String(row.product_id || '').toUpperCase();
	}

	/* What shoppers pay for an option: its price, or for the 18 inch chain, 16 inch + its own price. */
	function shopperPrice(group, row) {
		var price = row[PRICE[group.src]];
		var own = parseFloat(price);
		if (!isNecklaceLength(group) || lengthCode(row) !== 'NCL18' || isNaN(own)) {
			return price;
		}
		var base = rowsOf(group).filter(function (r) { return lengthCode(r) === 'NCL16'; })[0];
		var basePrice = base ? parseFloat(base[PRICE[group.src]]) : 0;
		return formatNumber(own + (isNaN(basePrice) ? 0 : basePrice));
	}

	/* Turn on any necklace length saved as hidden (see isNecklaceLength). */
	function keepLengthsOn() {
		allJewelryGroups().filter(isNecklaceLength).forEach(function (group) {
			rowsOf(group).forEach(function (row) {
				row.status = 'active';
			});
		});
	}

	/*
	 * Icon of a jewelry row, as the Pro app picks it (by product type, name and the number in its code).
	 * Paths are under assets/images/catalog/, laid out like the Pro app's onboarding icons.
	 */
	var BIRTHSTONE_BY_NAME = {
		garnet: 'garnet-jan', amethyst: 'amethyst-feb', aquamarine: 'aquamarine-march', emerald: 'emerald-may', ruby: 'ruby-july',
		peridot: 'peridot-august', sapphire: 'sapphire-september', tourmaline: 'tourmaline-october', topaz: 'topaz-november',
		turquoise: 'turquoise-december', diamond: 'diamond-april', alexandrite: 'alexandrite-june'
	};
	var FONT_ICONS = {
		dancing: 'dancing', kingsman: 'kingsman', yellowtail: 'yellowtail',
		npf1: 'dancing', bnf1: 'dancing', npf2: 'kingsman', bnf2: 'kingsman', npf3: 'yellowtail', bnf3: 'yellowtail'
	};
	var BEADED_CHARMS = {
		'cat-face': 'cat-face', cat: 'cat-face', daisy: 'daisy', flower: 'flower', heart: 'heart', kitten: 'kitten',
		'crescent-moon': 'moon-2', crescent: 'moon-2', moon: 'moon', paw: 'paw', puppy: 'puppy', rainbow: 'rainbow',
		tulip: 'tulip', 'hello-kitty': 'hello-kitty'
	};
	var BEADED_CHARM_KEYS = Object.keys(BEADED_CHARMS).sort(function (a, b) { return b.length - a.length; });
	var THREAD_ICONS = { red: 'red', black: 'black', yellow: 'yellow', green: 'green', white: 'white', blue: 'default', pink: 'red', orange: 'yellow' };
	var THREAD_BY_NUMBER = { 1: 'red', 2: 'black', 3: 'yellow', 4: 'green', 5: 'white' };
	var CHARM_2D = [
		['butterfly', 9], ['cat', 10], ['dog', 11], ['paw', 12], ['cherry', 13], ['cluster', 14], ['flower', 15], ['leaf', 16],
		['gemini', 21], ['leo', 22], ['taurus', 23]
	];
	var CHARM_3D = [
		['classic-butterfly', 'charms-2d/charm1'], ['elegant-floral', 'charms-2d/charm2'], ['starfish', 'charms-2d/charm3'],
		['modern-star', 'charms-2d/charm4'], ['evil-eye', 'charms-2d/charm5'], ['sphere', 'charms-2d/charm5'],
		['silken-tassel', 'charms-2d/charm6'], ['tassel', 'charms-2d/charm6'], ['classic-heart', 'charms-2d/charm7'],
		['gladiator', 'charms-2d/charm8'], ['princess', 'charms-3d/princess'], ['pear', 'charms-3d/pear-petal'],
		['petal', 'charms-3d/pear-petal'], ['peacock', 'charms-3d/pear-petal'], ['elephant', 'charms-3d/elephant'],
		['camel', 'charms-3d/camel'], ['floral', 'charms-2d/charm2'], ['butterfly', 'charms-2d/charm1'],
		['heart', 'charms-2d/charm7'], ['star', 'charms-2d/charm4']
	];

	function slug(value) {
		return lc(value).replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
	}

	function firstMatch(text, pairs) {
		for (var i = 0; i < pairs.length; i++) {
			if (text.indexOf(pairs[i][0]) !== -1) {
				return pairs[i][1];
			}
		}
		return null;
	}

	function jewelryIcon(group, row) {
		var type = group.type;
		var catalog = group.catalog;
		var name = slug(row.name);
		var id = slug(row.product_id);
		var digits = String(row.product_id || '').match(/\d+/);
		var trailing = String(row.product_id || '').match(/(\d+)$/);
		var index = rowsOf(group).indexOf(row);
		var num = digits ? Number(digits[0]) : index + 1;
		var last = trailing ? Number(trailing[1]) : 0;
		var key;

		if (type.indexOf('birthstone') !== -1) {
			key = Object.keys(BIRTHSTONE_BY_NAME).filter(function (k) { return name.indexOf(k) !== -1; })[0];
			return key ? 'jewelry/birthstones/' + BIRTHSTONE_BY_NAME[key] + '.webp' : '';
		}
		if (type === 'metal') {
			return name.indexOf('platinum') !== -1 ? 'metals/platinum.webp' : name.indexOf('rose') !== -1 ? 'metals/rose.webp' : name.indexOf('yellow') !== -1 ? 'metals/yellow.webp' : 'metals/white.webp';
		}
		if (type.indexOf('font') !== -1) {
			key = Object.keys(FONT_ICONS).filter(function (k) { return name.indexOf(k) !== -1 || id === k; })[0];
			return key ? 'jewelry/fonts/' + FONT_ICONS[key] + '.svg' : '';
		}
		if (type.indexOf('charm2d') !== -1) {
			var n2 = last >= 9 ? last : last ? last + 8 : 0;
			var named = firstMatch(name, CHARM_2D);
			if (named) {
				return 'jewelry/charms-2d/charm' + named + '.webp';
			}
			var letters = { a: 17, b: 18, c: 19, d: 20 };
			if (letters[name]) {
				return 'jewelry/charms-2d/charm' + letters[name] + '.webp';
			}
			return n2 ? 'jewelry/charms-2d/charm' + n2 + '.webp' : '';
		}
		if (type.indexOf('charm3d') !== -1) {
			var named3 = firstMatch(name, CHARM_3D);
			if (named3) {
				return 'jewelry/' + named3 + '.webp';
			}
			var big = { 9: 'princess', 10: 'pear-petal', 11: 'elephant', 12: 'camel' };
			if (last >= 9) {
				return big[last] ? 'jewelry/charms-3d/' + big[last] + '.webp' : '';
			}
			return last ? 'jewelry/charms-2d/charm' + last + '.webp' : '';
		}
		if (catalog === 'beaded' && type.indexOf('charm') !== -1) {
			key = BEADED_CHARM_KEYS.filter(function (k) { return name.indexOf(k) !== -1; })[0];
			return key ? 'beaded/charms/' + BEADED_CHARMS[key] + '.webp' : '';
		}
		if (type === 'charm' || type.indexOf('diamond') !== -1) {
			key = ['round', 'pear', 'oval', 'princess', 'cushion'].filter(function (k) { return name.indexOf(k) !== -1; })[0];
			return key ? 'jewelry/diamond-charms/' + key + '.webp' : 'jewelry/charms-2d/charm' + num + '.webp';
		}
		if (type.indexOf('bead_size') !== -1) {
			return 'beaded/beads/clear-quartz.webp';
		}
		if (type.indexOf('bead') !== -1 && type.indexOf('size') === -1) {
			return 'beaded/beads/' + name + '.webp';
		}
		if (type.indexOf('metalic_spacer') !== -1 || type.indexOf('metallic_spacer') !== -1) {
			var sp = Math.min(Math.max(num, 1), 19);
			return sp === 19 ? 'beaded/metallic-spacers/s19.png' : 'beaded/metallic-spacers/s' + sp + '.webp';
		}
		if (type.indexOf('thread_color') !== -1) {
			var byNum = THREAD_BY_NUMBER[num];
			if (byNum) {
				return 'beaded/thread/' + THREAD_ICONS[byNum] + '.svg';
			}
			key = Object.keys(THREAD_ICONS).filter(function (k) { return name.indexOf(k) !== -1; })[0];
			return 'beaded/thread/' + (key ? THREAD_ICONS[key] : 'default') + '.svg';
		}
		if (type.indexOf('spacer') !== -1) {
			return 'beaded/spacers/s' + num + '.webp';
		}
		if (type === 'style') {
			if (name.indexOf('empty') !== -1) {
				return 'beaded/styles/empty.svg';
			}
			if (name.indexOf('full') !== -1) {
				return 'beaded/styles/full-bead.svg';
			}
			var styleNo = (name.match(/(\d+)/) || [])[1];
			return 'beaded/styles/style-' + (styleNo || '1') + '.svg';
		}
		if (type.indexOf('bracelet_size') !== -1) {
			return 'bracelet/chains/cable.webp';
		}
		if (type.indexOf('string_length') !== -1) {
			return 'beaded/styles/empty.svg';
		}
		if (type.indexOf('name_pendant') !== -1) {
			return 'necklace/chains/pendant_' + Math.min(Math.max(num, 1), 6) + '.webp';
		}
		if (catalog === 'necklace' && type.indexOf('chain') !== -1 && type.indexOf('length') === -1) {
			return id === 'nc02' || name.indexOf('plain') !== -1 ? 'necklace/chains/plain.webp'
				: id === 'nc01' || name.indexOf('clip') !== -1 ? 'necklace/chains/clip.webp'
				: id === 'nc03' || name.indexOf('milgrain') !== -1 ? 'necklace/chains/milgrain.webp'
				: id === 'nc04' || name.indexOf('link') !== -1 ? 'necklace/chains/link.webp'
				: 'necklace/chains/plain.webp';
		}
		if (catalog === 'bracelet' && type.indexOf('chain') !== -1) {
			return id === 'bc01' || name.indexOf('round') !== -1 ? 'bracelet/chains/round.webp'
				: id === 'bc02' || name.indexOf('cable') !== -1 || name.indexOf('clip') !== -1 || name.indexOf('plain') !== -1 ? 'bracelet/chains/cable.webp'
				: id === 'bc03' || name.indexOf('oval') !== -1 ? 'bracelet/chains/oval.webp'
				: id === 'bc04' || name.indexOf('square') !== -1 ? 'bracelet/chains/square.webp'
				: 'bracelet/chains/round.webp';
		}
		if (type.indexOf('chain') !== -1 || type.indexOf('pendant') !== -1 || type.indexOf('necklace') !== -1) {
			return 'necklace/chains/pendant_' + Math.min(Math.max(num, 1), 6) + '.webp';
		}
		return '';
	}

	/* Label, icon and searchable code of a row, as the Pro app shows them. */
	function describe(group, row) {
		var meta = config.meta;
		var name = row.name || '';
		var code = row.product_id || row.shape || '';
		var icon = '';

		if (group.catalog) {
			return { name: name, code: code, icon: jewelryIcon(group, row) };
		}

		switch (group.key) {
			case 'head':
			case 'shank':
			case 'band':
				icon = meta.names[lc(name)] || 'bands/plain.webp';
				break;
			case 'metal':
				icon = /^white/i.test(name) ? 'metals/white.webp' : /^yellow/i.test(name) ? 'metals/yellow.webp' : /^rose/i.test(name) ? 'metals/rose.webp' : 'metals/platinum.webp';
				break;
			case 'bandWidth':
				icon = 'bands/plain.webp';
				break;
			case 'labCarat':
			case 'natCarat':
				name = formatNumber(row.carat) + ' ct';
				icon = 'carat-diamond.png';
				break;
			case 'quality':
				name = [row.color, row.quality, row.clarity].filter(Boolean).join(' · ');
				icon = 'carat-diamond.png';
				break;
			case 'shape':
				name = meta.shapes[row.shape] ? meta.shapes[row.shape].label : row.shape;
				icon = meta.shapes[row.shape] ? meta.shapes[row.shape].icon : '';
				break;
			case 'colored':
				name = meta.colored[row.shape] ? meta.colored[row.shape].label : row.color;
				icon = meta.colored[row.shape] ? meta.colored[row.shape].icon : '';
				break;
			case 'gemstone':
				name = titleCase(row.color);
				icon = 'gemstones/' + lc(row.color) + '.webp';
				break;
			case 'sidestone':
				name = row.color;
				icon = 'shapes/shape-' + titleCase(row.color) + '.webp';
				break;
		}

		return { name: name, code: code, icon: icon };
	}

	/* ---------- rendering ---------- */

	function render() {
		var focusId = document.activeElement && document.activeElement.closest('.kijs-fp-card') ? document.activeElement.closest('.kijs-fp-card').getAttribute('data-id') : null;
		var focusRole = document.activeElement ? document.activeElement.getAttribute('data-role') : null;
		var expanded = {};
		els.groups.querySelectorAll('.kijs-fp-group.is-expanded').forEach(function (g) {
			expanded[g.getAttribute('data-group')] = true;
		});

		els.groups.textContent = '';
		var filtering = view.search !== '' || view.filter !== 'all';
		var visibleTotal = 0;

		if (view.config === 'jewelry' && jewelryError[view.catalog]) {
			els.groups.appendChild(el('div', { class: 'kijs-fp-state is-error' }, [el('p', { text: t.jewelryFailed + ' ' + jewelryError[view.catalog] })]));
		}
		if (view.config === 'ring') {
			visibleTotal += renderRingTypes();
		}

		activeGroups().forEach(function (group) {
			var rows = rowsOf(group);
			if (!rows.length) {
				return;
			}
			var labels = labelsOf(group);
			var groupOn = rows.some(isActive);
			var section = el('section', {
				class: 'kijs-fp-group' + (expanded[group.key] ? ' is-expanded' : '') + (group.toggle && !groupOn ? ' is-off' : ''),
				'data-group': group.key,
				'aria-label': labels[0]
			});

			var head = el('div', { class: 'kijs-fp-group-head' }, [el('h5', { text: labels[0] })]);
			if (group.toggle) {
				head.appendChild(el('button', {
					type: 'button',
					class: 'kijs-fp-toggle' + (groupOn ? ' is-on' : ''),
					role: 'switch',
					'aria-checked': groupOn ? 'true' : 'false',
					'aria-label': sprintf(t.show, labels[0]),
					'data-role': 'toggle'
				}));
			}
			section.appendChild(head);

			if (group.range) {
				section.appendChild(renderRange(rows));
			}

			var grid = el('div', { class: 'kijs-fp-grid', 'data-group': group.key });
			var shown = 0;
			rows.forEach(function (row, index) {
				var info = describe(group, row);
				var match = matches(row, info);
				if (match) {
					shown++;
				}
				grid.appendChild(renderCard(group, row, info, {
					extra: group.collapse && !filtering && index >= COLLAPSE,
					filteredOut: !match,
					groupOff: group.toggle && !groupOn
				}));
			});
			visibleTotal += shown;
			section.appendChild(grid);

			if (filtering && shown === 0) {
				section.hidden = true;
			}

			if (group.collapse && !filtering && rows.length > COLLAPSE) {
				var more = el('button', {
					type: 'button',
					class: 'kijs-fp-more',
					'aria-expanded': expanded[group.key] ? 'true' : 'false',
					'data-kijs-fp-more': sprintf(t.showAll, rows.length, labels[1]),
					'data-kijs-fp-less': sprintf(t.showFewer, labels[1]),
					text: expanded[group.key] ? sprintf(t.showFewer, labels[1]) : sprintf(t.showAll, rows.length, labels[1])
				});
				section.appendChild(more);
			}

			els.groups.appendChild(section);
		});

		if (filtering && visibleTotal === 0) {
			els.groups.appendChild(el('p', { class: 'kijs-fp-empty', text: t.noMatch }));
		}

		updateCount();
		updateBar();

		if (focusId) {
			var card = els.groups.querySelector('.kijs-fp-card[data-id="' + focusId + '"]');
			var target = card && (card.querySelector('[data-role="' + focusRole + '"]') || card.querySelector('input'));
			if (target) {
				target.focus({ preventScroll: true });
			}
		}
	}

	/* Ring types (engagement rings, wedding bands): a store setting, ticked on or off like an option. */
	function renderRingTypes() {
		var section = el('section', { class: 'kijs-fp-group', 'data-group': 'ringType', 'aria-label': t.ringTypes });
		section.appendChild(el('div', { class: 'kijs-fp-group-head' }, [el('h5', { text: t.ringTypes })]));
		var grid = el('div', { class: 'kijs-fp-grid' });
		var shown = 0;

		RING_TYPES.forEach(function (type) {
			var on = !!state.ringTypes[type.key];
			var name = t[type.key];
			var match = matches({ status: on ? 'active' : 'inactive' }, { name: name, code: type.key });
			if (match) {
				shown++;
			}
			var check = el('input', { type: 'checkbox', 'aria-label': sprintf(t.offer, name), 'data-role': 'ring' });
			check.checked = on;
			grid.appendChild(el('div', {
				class: 'kijs-fp-card is-type' + (on ? '' : ' is-inactive') + (match ? '' : ' is-filtered-out'),
				'data-id': type.key,
				'data-group': 'ringType'
			}, [
				el('div', { class: 'kijs-fp-card-head' }, [
					el('span', { class: 'kijs-fp-thumb' }, [el('img', { src: config.iconBase + type.icon, alt: '', width: '46', height: '46' })]),
					el('span', { class: 'kijs-fp-card-tools' }, [check])
				]),
				el('strong', { class: 'kijs-fp-name', text: name })
			]));
		});

		section.appendChild(grid);
		if ((view.search !== '' || view.filter !== 'all') && shown === 0) {
			section.hidden = true;
		}
		els.groups.appendChild(section);
		return shown;
	}

	function matches(row, info) {
		if (view.filter === 'shown' && !isActive(row)) {
			return false;
		}
		if (view.filter === 'hidden' && isActive(row)) {
			return false;
		}
		if (view.search === '') {
			return true;
		}
		return (lc(info.name) + ' ' + lc(info.code)).indexOf(view.search) !== -1;
	}

	function renderCard(group, row, info, opts) {
		var unit = group.unit || '$';
		var active = isActive(row);
		var price = row[PRICE[group.src]];
		var shown = shopperPrice(group, row);
		var lockedOn = isNecklaceLength(group);
		var hint = shown !== price ? sprintf(t.lengthHint, '$' + formatNumber(shown), '$' + formatNumber(price)) : shoppersSee(unit, price);

		var thumb = el('span', { class: 'kijs-fp-thumb' });
		if (info.icon) {
			var img = el('img', { src: config.iconBase + info.icon, alt: '', width: '46', height: '46', loading: 'lazy' });
			img.addEventListener('error', function () {
				thumb.textContent = '';
				thumb.appendChild(el('i', { class: 'ri-image-line', 'aria-hidden': 'true' }));
			});
			thumb.appendChild(img);
		} else {
			thumb.appendChild(el('i', { class: 'ri-image-line', 'aria-hidden': 'true' }));
		}

		var tools = el('span', { class: 'kijs-fp-card-tools' });
		if (group.drag) {
			tools.appendChild(el('button', {
				type: 'button',
				class: 'kijs-fp-drag',
				'aria-label': t.dragHint + ': ' + info.name,
				title: t.dragHint,
				'data-role': 'drag',
				disabled: opts.groupOff
			}, [el('i', { class: 'ri-draggable', 'aria-hidden': 'true' })]));
		}
		var check = el('input', {
			type: 'checkbox',
			'aria-label': sprintf(t.offer, info.name),
			'data-role': 'check',
			title: lockedOn ? t.lengthAlways : null,
			disabled: opts.groupOff || lockedOn
		});
		check.checked = active;
		tools.appendChild(check);

		var input = el('input', {
			type: 'number',
			min: '0',
			step: 'any',
			inputmode: 'decimal',
			// The 18 inch chain shows what shoppers pay (16 inch + its own price); the row keeps its own price.
			value: shown,
			'aria-label': sprintf(t.priceOf, info.name) + ' (' + unit + ')',
			'data-role': 'price',
			title: t.priceLocked,
			// Prices are shown, not edited here: they are saved back unchanged.
			disabled: true
		});

		var card = el('div', {
			class: 'kijs-fp-card' + (active ? '' : ' is-inactive') + (opts.extra ? ' kijs-fp-extra' : '') + (opts.filteredOut ? ' is-filtered-out' : ''),
			'data-id': row._id,
			'data-group': group.key,
			draggable: group.drag && !opts.groupOff ? 'true' : false
		}, [
			el('div', { class: 'kijs-fp-card-head' }, [thumb, tools]),
			el('strong', { class: 'kijs-fp-name', title: info.name + (info.code && info.code !== info.name ? ' (' + info.code + ')' : ''), text: info.name }),
			el('label', { class: 'kijs-fp-price' }, [el('span', { 'aria-hidden': 'true', text: unit }), input]),
			el('p', { class: 'kijs-fp-hint', text: hint })
		]);

		return card;
	}

	function shoppersSee(unit, price) {
		var n = parseFloat(price);
		var amount = isNaN(n) ? '' : (unit === '%' ? '+' + formatNumber(n) + '%' : '$' + formatNumber(n));
		return sprintf(t.shoppersSee, amount);
	}

	function renderRange(rows) {
		var values = rows.map(function (row) { return parseFloat(row.carat); }).filter(function (n) { return !isNaN(n); }).sort(function (a, b) { return a - b; });
		var start = values.length ? values[0] : 0.5;
		var end = values.length ? values[values.length - 1] : 5;
		var gap = values.length > 1 ? Math.round((values[1] - values[0]) * 1000) / 1000 : 0.5;

		function field(name, label, value) {
			return el('label', {}, [
				el('span', { text: label }),
				el('input', { type: 'number', min: '0.1', step: '0.1', value: formatNumber(value), 'data-range': name })
			]);
		}

		return el('div', { class: 'kijs-fp-range', title: t.rangeHelp }, [
			field('start', t.start, start),
			field('end', t.end, end),
			field('gap', t.gap, gap)
		]);
	}

	function updateCount() {
		var selected = 0;
		activeGroups().forEach(function (group) {
			rowsOf(group).forEach(function (row) {
				if (isActive(row)) {
					selected++;
				}
			});
		});
		els.count.textContent = sprintf(t.selected, selected);
	}

	var ringSource = '';

	function setSource(source) {
		if (source) {
			ringSource = source;
		}
		var text = ringSource === 'saved' ? t.sourceSaved : ringSource === 'store' ? t.sourceStore : t.sourceSample;
		// The "Showing the filters and prices you saved" note was removed from App Overview; skip it when absent
		if (els.source) {
			els.source.textContent = text;
			els.source.hidden = view.config !== 'ring';
		}
	}

	/* ---------- unsaved changes ---------- */

	function ringSnapshot() {
		return JSON.stringify({ engagement: !!state.ringTypes.engagement, wedding: !!state.ringTypes.wedding });
	}

	function catalogDirty() {
		return !!state && snapshot() !== saved;
	}

	function ringDirty() {
		return !!state && ringSnapshot() !== savedRing;
	}

	function jewelrySnapshot(catalog) {
		return JSON.stringify(clean(state[catalog]));
	}

	function jewelryDirty(catalog) {
		if (!catalog) {
			return CATALOGS.some(jewelryDirty);
		}
		return !!state && state[catalog].length > 0 && jewelrySnapshot(catalog) !== savedJewelry[catalog];
	}

	function isDirty() {
		return catalogDirty() || ringDirty() || jewelryDirty();
	}

	function updateBar(message, kind) {
		var dirty = isDirty();
		if (message) {
			els.status.textContent = message;
			els.bar.setAttribute('data-kind', kind || '');
			els.bar.hidden = false;
		} else {
			els.status.textContent = t.unsaved;
			els.bar.setAttribute('data-kind', '');
			els.bar.hidden = !dirty;
		}
		els.save.disabled = busy || !dirty;
		els.discard.disabled = busy || !dirty;
		if (els.continueLabel) {
			els.continueLabel.textContent = dirty ? t.saveContinue : t['continue'];
		}
	}

	function showBanner(text) {
		// Saved message as a toast (kijs-toast.js); the banner is the fallback.
		if (window.kijsToast) {
			els.banner.hidden = true;
			window.kijsToast('success', text);
			return;
		}
		els.banner.querySelector('span').textContent = text;
		els.banner.hidden = false;
	}

	/* ---------- editing ---------- */

	function findRow(id) {
		var found = null;
		['products', 'stones'].concat(CATALOGS).forEach(function (src) {
			state[src].forEach(function (row) {
				if (String(row._id) === String(id)) {
					found = row;
				}
			});
		});
		return found;
	}

	function groupByKey(key) {
		var all = GROUPS.concat(allJewelryGroups());
		for (var i = 0; i < all.length; i++) {
			if (all[i].key === key) {
				return all[i];
			}
		}
		return null;
	}

	/*
	 * Prices follow a 1, 2, 3 pattern in every section of both tabs: 1st option 1, 2nd 2, 3rd 3,
	 * 4th 1 again and so on, by position ($, or % for quality grades). Applied on load and after
	 * anything that changes positions (reorder, carat range, discard), so it is what gets saved.
	 */
	var PRICE_PATTERN = [1, 2, 3];

	function applyPricePattern() {
		GROUPS.concat(allJewelryGroups()).forEach(function (group) {
			if (!state[group.src]) {
				return;
			}
			rowsOf(group).forEach(function (row, index) {
				row[PRICE[group.src]] = String(PRICE_PATTERN[index % PRICE_PATTERN.length]);
			});
		});
	}

	/* Put a group's rows back into their CSV in a new order, in the slots the group already uses. */
	function reorder(group, orderedIds) {
		var list = state[group.src];
		var slots = [];
		list.forEach(function (row, index) {
			if (group.match(row)) {
				slots.push(index);
			}
		});
		var byId = {};
		list.forEach(function (row) { byId[row._id] = row; });
		var ordered = orderedIds.map(function (id) { return byId[id]; }).filter(Boolean);
		if (ordered.length !== slots.length) {
			return;
		}
		slots.forEach(function (slot, i) {
			list[slot] = ordered[i];
		});
		applyPricePattern();
	}

	/* Lab carat sizes from Start to End in steps of Gap; prices then follow the 1, 2, 3 pattern. */
	function applyRange(start, end, gap) {
		if (!(gap > 0) || !(start > 0) || end < start) {
			return;
		}
		var sizes = [];
		for (var v = start; v <= end + 1e-9 && sizes.length < 60; v += gap) {
			sizes.push(Math.round(v * 1000) / 1000);
		}

		var group = groupByKey('labCarat');
		var list = state.stones;
		var current = list.filter(group.match);
		if (!current.length) {
			return;
		}
		var template = current[0];
		var firstSlot = list.indexOf(template);

		var next = sizes.map(function (size) {
			var existing = current.filter(function (row) { return Math.abs(parseFloat(row.carat) - size) < 1e-9; })[0];
			if (existing) {
				return existing;
			}
			var nearest = current.slice().sort(function (a, b) {
				return Math.abs(parseFloat(a.carat) - size) - Math.abs(parseFloat(b.carat) - size);
			})[0];
			var row = JSON.parse(JSON.stringify(template));
			row._id = nextId++;
			row.carat = formatNumber(size);
			row.value = nearest.value;
			row.status = 'active';
			return row;
		});

		var rest = list.filter(function (row) { return !group.match(row); });
		var insertAt = list.slice(0, firstSlot).filter(function (row) { return !group.match(row); }).length;
		state.stones = rest.slice(0, insertAt).concat(next, rest.slice(insertAt));
		applyPricePattern();
	}

	els.groups.addEventListener('change', function (event) {
		var target = event.target;
		var card = target.closest('.kijs-fp-card');

		if (target.matches('[data-range]')) {
			var box = target.closest('.kijs-fp-range');
			var read = function (name) { return parseFloat(box.querySelector('[data-range="' + name + '"]').value); };
			applyRange(read('start'), read('end'), read('gap'));
			render();
			return;
		}

		if (target.getAttribute('data-role') === 'ring') {
			var key = card.getAttribute('data-id');
			var other = key === 'engagement' ? 'wedding' : 'engagement';
			if (!target.checked && !state.ringTypes[other]) {
				target.checked = true; // one ring type must stay on
				updateBar(t.keepOneType, 'error');
				return;
			}
			state.ringTypes[key] = target.checked;
			card.classList.toggle('is-inactive', !target.checked);
			els.banner.hidden = true;
			updateBar();
			if (view.filter !== 'all') {
				render();
			}
			return;
		}

		if (!card) {
			return;
		}
		var row = findRow(card.getAttribute('data-id'));
		var group = groupByKey(card.getAttribute('data-group'));
		if (!row || !group) {
			return;
		}

		if (target.getAttribute('data-role') === 'check') {
			els.banner.hidden = true;
			row.status = target.checked ? 'active' : 'inactive';
			card.classList.toggle('is-inactive', !target.checked);
			updateCount();
			updateBar();
			if (view.filter !== 'all') {
				render();
			}
		}
	});

	els.groups.addEventListener('input', function (event) {
		var target = event.target;
		if (target.getAttribute('data-role') !== 'price') {
			return;
		}
		var card = target.closest('.kijs-fp-card');
		var row = findRow(card.getAttribute('data-id'));
		var group = groupByKey(card.getAttribute('data-group'));
		var value = target.value.trim();
		var valid = value !== '' && !isNaN(parseFloat(value)) && parseFloat(value) >= 0;
		target.setAttribute('aria-invalid', valid ? 'false' : 'true');
		card.classList.toggle('is-invalid', !valid);
		if (valid) {
			row[PRICE[group.src]] = formatNumber(value);
			card.querySelector('.kijs-fp-hint').textContent = shoppersSee(group.unit || '$', value);
		}
		updateBar();
	});

	els.groups.addEventListener('click', function (event) {
		var toggle = event.target.closest('[data-role="toggle"]');
		if (toggle) {
			var group = groupByKey(toggle.closest('.kijs-fp-group').getAttribute('data-group'));
			var turnOn = toggle.getAttribute('aria-checked') !== 'true';
			rowsOf(group).forEach(function (row) {
				row.status = turnOn ? 'active' : 'inactive';
			});
			render();
			return;
		}

		// Clicking a card selects it (outline and "Shoppers see …"); the price itself is read-only.
		var card = event.target.closest('.kijs-fp-card');
		if (card && !event.target.closest('input, button, label')) {
			var focusable = card.querySelector('[data-role="check"], [data-role="ring"]');
			if (focusable) {
				focusable.focus();
			}
		}
	});

	/* Keyboard reordering: arrow keys on the drag handle move the card. */
	els.groups.addEventListener('keydown', function (event) {
		var handle = event.target.closest('[data-role="drag"]');
		if (!handle) {
			return;
		}
		var step = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 }[event.key];
		if (!step) {
			return;
		}
		event.preventDefault();
		var card = handle.closest('.kijs-fp-card');
		var grid = card.parentNode;
		var cards = Array.prototype.slice.call(grid.children);
		var index = cards.indexOf(card);
		var to = index + step;
		if (to < 0 || to >= cards.length) {
			return;
		}
		var ids = cards.map(function (c) { return c.getAttribute('data-id'); });
		ids.splice(to, 0, ids.splice(index, 1)[0]);
		reorder(groupByKey(grid.getAttribute('data-group')), ids);
		render();
	});

	/* Drag and drop within a group. */
	var dragging = null;

	els.groups.addEventListener('dragstart', function (event) {
		var card = event.target.closest('.kijs-fp-card[draggable="true"]');
		if (!card || event.target.closest('input')) {
			event.preventDefault();
			return;
		}
		dragging = card;
		card.classList.add('is-dragging');
		event.dataTransfer.effectAllowed = 'move';
		event.dataTransfer.setData('text/plain', card.getAttribute('data-id'));
	});

	els.groups.addEventListener('dragover', function (event) {
		if (!dragging) {
			return;
		}
		var over = event.target.closest('.kijs-fp-card');
		if (!over || over === dragging || over.parentNode !== dragging.parentNode) {
			return;
		}
		event.preventDefault();
		var box = over.getBoundingClientRect();
		var after = (event.clientX - box.left) > box.width / 2;
		over.parentNode.insertBefore(dragging, after ? over.nextSibling : over);
	});

	els.groups.addEventListener('drop', function (event) {
		if (dragging) {
			event.preventDefault();
		}
	});

	els.groups.addEventListener('dragend', function () {
		if (!dragging) {
			return;
		}
		var grid = dragging.parentNode;
		dragging.classList.remove('is-dragging');
		dragging = null;
		var ids = Array.prototype.map.call(grid.children, function (c) { return c.getAttribute('data-id'); });
		reorder(groupByKey(grid.getAttribute('data-group')), ids);
		render();
	});

	/* ---------- toolbar ---------- */

	var searchTimer = 0;
	els.search.addEventListener('input', function () {
		window.clearTimeout(searchTimer);
		searchTimer = window.setTimeout(function () {
			view.search = lc(els.search.value);
			if (state) {
				render();
			}
		}, 150);
	});

	root.querySelectorAll('[data-kijs-fp-config]').forEach(function (button) {
		button.addEventListener('click', function () {
			root.querySelectorAll('[data-kijs-fp-config]').forEach(function (b) {
				var on = b === button;
				b.classList.toggle('is-active', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			view.config = button.getAttribute('data-kijs-fp-config');
			// Products / Stone pricing URL cards belong to the Ring configurator
			root.querySelectorAll('[data-kijs-fp-ring-only]').forEach(function (node) {
				node.hidden = view.config !== 'ring';
			});
			// Jewelry catalog dropdown and the catalog's pricing URL card belong to Jewelry
			root.querySelectorAll('[data-kijs-fp-jewelry-only]').forEach(function (node) {
				node.hidden = view.config !== 'jewelry';
			});
			if (state) {
				setSource();
				render();
			}
		});
	});

	/* Jewelry catalog: switch to another catalog's groups; the search starts over, as in the Pro app. */
	function setCatalogUrl() {
		if (els.catalogUrl && t.catalogUrl && t.catalogUrl[view.catalog]) {
			els.catalogUrl.textContent = t.catalogUrl[view.catalog];
		}
	}

	if (els.catalog) {
		els.catalog.addEventListener('change', function () {
			var value = els.catalog.value;
			view.catalog = CATALOGS.indexOf(value) !== -1 ? value : 'necklace';
			window.clearTimeout(searchTimer);
			els.search.value = '';
			view.search = '';
			setCatalogUrl();
			if (state) {
				render();
			}
		});
	}

	/* Only configurators on a published page are listed (overview.php): start on the first one shown,
	   and on the first jewelry catalog in the dropdown. */
	if (els.catalog && els.catalog.value && CATALOGS.indexOf(els.catalog.value) !== -1) {
		view.catalog = els.catalog.value;
		setCatalogUrl();
	}
	var firstConfig = Array.prototype.filter.call(root.querySelectorAll('[data-kijs-fp-config]'), function (button) {
		return !button.hidden;
	})[0];
	if (firstConfig && firstConfig.getAttribute('data-kijs-fp-config') !== view.config) {
		firstConfig.click();
	}

	root.querySelectorAll('[data-kijs-fp-view], [data-kijs-fp-filter]').forEach(function (button) {
		button.addEventListener('click', function () {
			var isView = button.hasAttribute('data-kijs-fp-view');
			var attr = isView ? 'data-kijs-fp-view' : 'data-kijs-fp-filter';
			root.querySelectorAll('[' + attr + ']').forEach(function (b) {
				var on = b === button;
				b.classList.toggle('is-active', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			if (isView) {
				view.layout = button.getAttribute(attr);
				els.body.classList.toggle('is-list', view.layout === 'list');
			} else {
				view.filter = button.getAttribute(attr);
				if (state) {
					render();
				}
			}
		});
	});

	/* ---------- load and save ---------- */

	function post(action, data) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', config.nonce);
		Object.keys(data || {}).forEach(function (key) {
			body.append(key, data[key]);
		});
		return fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) {
			return response.json().catch(function () {
				return { success: false, data: { message: response.statusText } };
			});
		}).then(function (json) {
			if (!json || !json.success) {
				var error = new Error(json && json.data && json.data.message ? json.data.message : t.loadFailed);
				error.data = json && json.data ? json.data : {};
				throw error;
			}
			return json.data;
		});
	}

	function load() {
		els.groups.innerHTML = '';
		els.groups.appendChild(el('div', { class: 'kijs-fp-state' }, [
			el('span', { class: 'kijs-fp-dots', 'aria-hidden': 'true' }, [el('span'), el('span'), el('span')]),
			el('p', { text: t.loading })
		]));

		post('kijs_fp_load').then(function (data) {
			state = {
				products: data.products.rows.map(function (row) { row._id = nextId++; return row; }),
				stones: data.stones.rows.map(function (row) { row._id = nextId++; return row; }),
				ringTypes: {
					engagement: !data.ringTypes || data.ringTypes.engagement !== false,
					wedding: !data.ringTypes || data.ringTypes.wedding !== false
				},
			};
			jewelryError = {};
			CATALOGS.forEach(function (catalog) {
				var part = data.jewelry && data.jewelry[catalog] ? data.jewelry[catalog] : null;
				state[catalog] = (part && part.rows ? part.rows : []).map(function (row) { row._id = nextId++; return row; });
				jewelryError[catalog] = part && part.source === 'error' ? (part.message || '') : (part ? '' : t.loadFailed);
			});
			saved = snapshot();
			savedRing = ringSnapshot();
			CATALOGS.forEach(function (catalog) {
				savedJewelry[catalog] = jewelrySnapshot(catalog);
			});
			// After the snapshot: when the store's prices are not 1, 2, 3 yet, the Save bar offers to save them.
			applyPricePattern();
			keepLengthsOn();
			setSource(data.source);
			render();
		}).catch(function (error) {
			els.groups.innerHTML = '';
			var retry = el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', text: t.retry });
			retry.addEventListener('click', load);
			els.groups.appendChild(el('div', { class: 'kijs-fp-state is-error' }, [
				el('p', { text: t.loadFailed + ' ' + error.message }),
				retry
			]));
		});
	}

	function save() {
		if (!isDirty() || busy) {
			return Promise.resolve(true);
		}
		if (els.groups.querySelector('.kijs-fp-card.is-invalid')) {
			updateBar(t.saveFailed + ' ' + 'Every price must be a number of 0 or more.', 'error');
			return Promise.resolve(false);
		}

		busy = true;
		updateBar(t.saving, 'busy');

		var payload = {};
		var sendCatalog = catalogDirty();
		// Only the jewelry catalogs that changed: {catalog: rows}
		var sendJewelry = CATALOGS.filter(function (catalog) { return jewelryDirty(catalog); });
		if (ringDirty()) {
			payload.ringTypes = ringSnapshot();
		}
		if (sendJewelry.length) {
			var jewelryPayload = {};
			sendJewelry.forEach(function (catalog) {
				jewelryPayload[catalog] = clean(state[catalog]);
			});
			payload.jewelry = JSON.stringify(jewelryPayload);
		}
		if (sendCatalog) {
			payload.products = JSON.stringify(clean(state.products));
			payload.stones = JSON.stringify(clean(state.stones));
		}

		return post('kijs_fp_save', payload).then(function (data) {
			busy = false;
			savedRing = ringSnapshot();
			sendJewelry.forEach(function (catalog) {
				savedJewelry[catalog] = jewelrySnapshot(catalog);
			});
			if (sendCatalog) {
				saved = snapshot();
				setSource('saved');
			}
			showBanner(data.message || t.savedBanner);
			// Saved in WordPress, but the pricing service refused the jewelry pricing
			if (data.warning && window.kijsToast) {
				window.kijsToast('warning', data.warning);
			}
			updateBar(data.message || t.saved, 'success');
			els.save.disabled = true;
			els.discard.disabled = true;
			window.setTimeout(function () { updateBar(); }, 3500);
			return true;
		}).catch(function (error) {
			busy = false;
			if (error.data && error.data.saved && error.data.saved.indexOf('ringTypes') !== -1) {
				savedRing = ringSnapshot();
			}
			sendJewelry.forEach(function (catalog) {
				if (error.data && error.data.saved && error.data.saved.indexOf('jewelry:' + catalog) !== -1) {
					savedJewelry[catalog] = jewelrySnapshot(catalog);
				}
			});
			updateBar(t.saveFailed + ' ' + error.message, 'error');
			if (window.kijsToast) {
				window.kijsToast('error', t.saveFailed + ' ' + error.message);
			}
			return false;
		});
	}

	els.save.addEventListener('click', save);

	els.discard.addEventListener('click', function () {
		var original = JSON.parse(saved);
		state = {
			products: original.products.map(function (row) { row._id = nextId++; return row; }),
			stones: original.stones.map(function (row) { row._id = nextId++; return row; }),
			ringTypes: JSON.parse(savedRing)
		};
		CATALOGS.forEach(function (catalog) {
			state[catalog] = JSON.parse(savedJewelry[catalog] || '[]').map(function (row) { row._id = nextId++; return row; });
		});
		applyPricePattern();
		render();
	});

	/* Continue saves unsaved changes first, then moves on (the wizard handles the move). */
	var continueButton = document.querySelector('[data-kijs-fp-continue]');
	if (continueButton) {
		continueButton.addEventListener('click', function (event) {
			if (continueButton.hasAttribute('data-kijs-fp-pass') || !isDirty()) {
				continueButton.removeAttribute('data-kijs-fp-pass');
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			save().then(function (ok) {
				if (ok) {
					continueButton.setAttribute('data-kijs-fp-pass', '');
					continueButton.click();
				}
			});
		}, true);
	}

	window.addEventListener('beforeunload', function (event) {
		if (isDirty()) {
			event.preventDefault();
			event.returnValue = '';
		}
	});

	load();
})();
