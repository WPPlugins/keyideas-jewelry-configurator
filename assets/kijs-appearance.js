/**
 * Appearance page, as in the Pro app.
 *
 * Loads the store's appearance settings (kijs_ap_load) and draws four sections:
 * 1. Language & Region – storefront languages and the default one (saved at once), a translation CSV per
 *    language (download the template, upload it back; checked here first, as the Pro app does), and the
 *    ring size region with its sizes;
 * 2. General Appearance – ten theme presets and the primary, accent and hover colors, Sync colors (from the
 *    WordPress theme) and Reset;
 * 3. Typography – heading, body, button and link text, Sync typography and Reset;
 * 4. Audio – on or off.
 * 5. Configurator Layout – Style 5.1 or 5.2, and the shipping details (Style 5.2 only);
 * 6. FAQ Section – questions and answers below the configurator, in both styles.
 *    5 and 6 stay hidden when the pricing service does not have these settings yet.
 * 7. Product schema (SEO) – on or off, and an optional starting / highest price per configurator (a
 *    WordPress setting: KIJS_Product_Schema; the storefront prints JSON-LD and a price line).
 * Ring sizes, colors, typography and audio save together from the save bar (kijs_ap_save), each section only
 * when it changed.
 */
(function () {
	'use strict';

	var config = window.kijsAppearance;
	var root = document.querySelector('[data-kijs-ap]');
	if (!config || !root) {
		return;
	}

	var t = config.i18n;
	var SAVE_SECTIONS = ['ringSizes', 'general', 'typography', 'audio', 'productSchema', 'layout', 'shipping', 'faq'];
	var DEFAULT_FAQ_TITLE = 'Frequently asked questions';
	var SCHEMA_KINDS = [
		['engagement', 'Engagement'],
		['wedding', 'Wedding'],
		['necklace', 'Necklace'],
		['bracelet', 'Bracelet'],
		['bead-bracelet', 'Bead Bracelet']
	];
	var CARDS = {
		heading: ['Heading Text', 'Used for H1, H2, H3 and other headings'],
		body: ['Body Text', 'Used for paragraph text and general content'],
		button: ['Button Text', 'Used for buttons and call-to-action text'],
		links: ['Links', 'Link styles are managed separately from body text']
	};
	var FIELD_LABELS = {
		fontFamily: 'Font Family',
		fontSizeDesktop: 'Font Size (Desktop)',
		fontSizeMobile: 'Font Size (Mobile)',
		weight: 'Weight',
		lineHeight: 'Line Height',
		letterSpacing: 'Letter Spacing',
		textColor: 'Text Color',
		primaryTextColor: 'Primary Button Text Color',
		secondaryTextColor: 'Secondary Button Text Color',
		backgroundColor: 'Button Background Color',
		underlineStyle: 'Underline Style',
		hoverTextColor: 'Text Color on Hover'
	};
	var COLOR_LABELS = { primaryColor: 'Primary color', secondaryColor: 'Accent Color', hoverSecondaryColor: 'Hover (secondary border)' };

	var state = null;      // { ringSizes, general, typography, audio } – edited in the page
	var saved = {};        // section → JSON as last loaded / saved
	var langs = null;      // { defaultLanguage, selectedLanguages, uploads } – saved at once
	var editingSizes = false;
	var busy = false;
	var stringsData = null;
	var fontsLoaded = false;

	var els = {
		state: root.querySelector('[data-kijs-ap-state]'),
		notice: root.querySelector('[data-kijs-ap-notice]'),
		preview: root.querySelector('[data-kijs-ap-preview]'),
		bar: root.querySelector('[data-kijs-ap-savebar]'),
		status: root.querySelector('[data-kijs-ap-status]'),
		save: root.querySelector('[data-kijs-ap-save]'),
		discard: root.querySelector('[data-kijs-ap-discard]')
	};

	/* ---------- helpers ---------- */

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
				node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
			}
		});
		return node;
	}

	function sprintf(text) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return String(text).replace(/%(\d+\$)?([sd])/g, function (m, pos) {
			var value = pos ? args[parseInt(pos, 10) - 1] : args[i++];
			return value == null ? '' : String(value);
		});
	}

	function copy(value) {
		return JSON.parse(JSON.stringify(value));
	}

	function body(section) {
		return root.querySelector('[data-kijs-ap-body="' + section + '"]');
	}

	function flag(code) {
		// Regional indicator letters, e.g. "us" → 🇺🇸
		return String(code).toUpperCase().replace(/./g, function (c) {
			return String.fromCodePoint(127397 + c.charCodeAt(0));
		});
	}

	function language(code) {
		return config.languages.filter(function (l) { return l.code === code; })[0];
	}

	function hex(value) {
		return /^#[0-9a-fA-F]{6}$/.test(String(value || '')) ? String(value).toUpperCase() : null;
	}

	function notice(text, kind) {
		// Saved / error messages show as toasts (kijs-toast.js); the inline line is the fallback.
		if (window.kijsToast) {
			els.notice.hidden = true;
			if (text) {
				window.kijsToast(kind || 'info', text);
			}
			return;
		}
		els.notice.textContent = text;
		els.notice.setAttribute('data-kind', kind || 'info');
		els.notice.hidden = !text;
		if (text && kind !== 'error') {
			window.clearTimeout(notice.timer);
			notice.timer = window.setTimeout(function () { els.notice.hidden = true; }, 4000);
		}
	}

	function post(action, data) {
		var form = new URLSearchParams();
		form.append('action', action);
		form.append('nonce', config.nonce);
		Object.keys(data || {}).forEach(function (key) {
			form.append(key, data[key]);
		});
		return fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: form.toString()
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

	/* ---------- unsaved changes ---------- */

	function dirtySections() {
		return SAVE_SECTIONS.filter(function (section) {
			// Shipping details belong to Style 5.2: with Style 5.1 selected they are hidden and not saved.
			if (section === 'shipping' && !shippingShown()) {
				return false;
			}
			return state && JSON.stringify(sectionValue(section)) !== saved[section];
		});
	}

	/* What a section saves. The FAQ is trimmed, without questions left completely empty. */
	function sectionValue(section) {
		if (section !== 'faq' || !state.faq) {
			return state[section];
		}
		return {
			enabled: state.faq.enabled,
			title: state.faq.title.trim() || DEFAULT_FAQ_TITLE,
			items: state.faq.items.map(function (item) {
				return { question: item.question.trim(), answer: item.answer.trim() };
			}).filter(function (item) { return item.question || item.answer; })
		};
	}

	function shippingShown() {
		return !!(state && state.layout && state.layout.style === 'style2');
	}

	function updateBar(message, kind) {
		var dirty = dirtySections().length > 0;
		els.status.textContent = message || t.unsaved;
		els.bar.setAttribute('data-kind', kind || '');
		els.bar.hidden = !(dirty || message);
		els.save.disabled = busy || !dirty;
		els.discard.disabled = busy || !dirty;
	}

	/* ---------- 1. Language & Region ---------- */

	function renderLanguage() {
		var box = body('language');
		box.textContent = '';

		// Languages
		var chips = el('div', { class: 'kijs-ap-chips', role: 'group', 'aria-label': 'Languages' });
		config.languages.forEach(function (l) {
			var on = langs.selectedLanguages.indexOf(l.code) !== -1;
			var chip = el('button', {
				type: 'button',
				class: 'kijs-ap-chip' + (on ? ' is-on' : ''),
				'aria-pressed': on ? 'true' : 'false',
				'data-lang': l.code
			}, [l.label]);
			chips.appendChild(chip);
		});

		var rows = el('div', { class: 'kijs-ap-lang-rows' });
		langs.selectedLanguages.forEach(function (code) {
			var l = language(code);
			if (!l) {
				return;
			}
			var isDefault = code === langs.defaultLanguage;
			var input = el('input', { type: 'file', accept: '.csv,text/csv', hidden: true, 'data-upload': code });
			rows.appendChild(el('div', { class: 'kijs-ap-lang-row' }, [
				el('span', { class: 'kijs-ap-lang-name' }, [el('span', { class: 'kijs-ap-flag', 'aria-hidden': 'true', text: flag(l.flag) }), ' ' + l.label]),
				isDefault
					? el('span', { class: 'kijs-ap-default' }, [el('i', { class: 'ri-star-fill', 'aria-hidden': 'true' }), ' ' + t['default']])
					: el('button', { type: 'button', class: 'kijs-ap-link-btn', 'data-default': code }, [el('i', { class: 'ri-star-line', 'aria-hidden': 'true' }), ' ' + t.setDefault]),
				langs.uploads.indexOf(code) !== -1 ? el('span', { class: 'kijs-pill is-done', text: t.uploaded }) : null,
				el('span', { class: 'kijs-ap-lang-actions' }, [
					el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', 'data-download': code }, [el('i', { class: 'ri-download-2-line', 'aria-hidden': 'true' }), ' ' + sprintf(t.download, code.toUpperCase().replace('EN-', 'EN(') + (code.indexOf('en-') === 0 ? ')' : ''))]),
					el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', 'data-upload-btn': code }, [el('i', { class: 'ri-upload-2-line', 'aria-hidden': 'true' }), ' ' + t.upload]),
					input
				])
			]));
		});

		box.appendChild(el('div', { class: 'kijs-set-box' }, [
			el('h2', { class: 'kijs-set-box-title', text: 'Select Language' }),
			el('p', { class: 'kijs-set-box-desc', text: 'Set your default language, download the file for your chosen language, edit the text, and upload it (Max 2MB); Hebrew follows a right-to-left (RTL) layout' }),
			chips,
			rows
		]));

		// Ring sizes
		var region = state.ringSizes.region;
		var select = el('select', { class: 'kijs-ap-select', 'data-region': '', 'aria-label': 'Ring size region' });
		Object.keys(config.regions).forEach(function (code) {
			var option = el('option', { value: code, text: config.regions[code] });
			if (code === region) {
				option.selected = true;
			}
			select.appendChild(option);
		});
		var sizes = (state.ringSizes.sizesByRegion[region] || []).join(', ');
		var area = el('textarea', { class: 'kijs-ap-sizes', rows: '2', 'data-sizes': '', 'aria-label': 'Ring sizes', readonly: !editingSizes });
		area.value = sizes;

		box.appendChild(el('div', { class: 'kijs-set-box' }, [
			el('h2', { class: 'kijs-set-box-title', text: 'Select Ring Size' }),
			el('p', { class: 'kijs-set-box-desc', text: 'Add or remove sizes using commas to separate each value' }),
			el('div', { class: 'kijs-ap-size-row' }, [
				select,
				el('div', { class: 'kijs-ap-size-field' + (editingSizes ? ' is-editing' : '') }, [
					area,
					el('button', { type: 'button', class: 'kijs-ap-edit', 'data-edit-sizes': '' }, [el('i', { class: editingSizes ? 'ri-check-line' : 'ri-edit-line', 'aria-hidden': 'true' }), ' ' + (editingSizes ? t.done : t.edit)])
				])
			])
		]));
	}

	function saveLanguages(next) {
		var previous = copy(langs);
		langs.defaultLanguage = next.defaultLanguage;
		langs.selectedLanguages = next.selectedLanguages;
		renderLanguage();
		post('kijs_ap_language', {
			defaultLanguage: next.defaultLanguage,
			selectedLanguages: JSON.stringify(next.selectedLanguages)
		}).then(function (data) {
			langs.defaultLanguage = data.defaultLanguage;
			langs.selectedLanguages = data.selectedLanguages;
			renderLanguage();
			notice(t.languageSaved, 'success');
		}).catch(function (error) {
			langs = previous;
			renderLanguage();
			notice(t.saveFailed + ' ' + error.message, 'error');
		});
	}

	function loadStrings() {
		if (stringsData) {
			return Promise.resolve(stringsData);
		}
		return fetch(config.stringsUrl, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (data) {
			stringsData = data;
			return data;
		});
	}

	function columnLabel(code) {
		return 'Translation (' + code + ')';
	}

	function quote(value) {
		return '"' + String(value).replace(/"/g, '""') + '"';
	}

	/* Translation template: String Key, English Text, Translation (code), as the Pro app downloads it. */
	function downloadCsv(code) {
		loadStrings().then(function (data) {
			var rows = [['String Key', 'English Text', columnLabel(code)]];
			data.strings.forEach(function (s) {
				var tr = code === 'en-US' ? s.english : ((data.translations[s.key] && data.translations[s.key][code] && data.translations[s.key][code].trim()) || s.english);
				rows.push([s.key, s.english, tr]);
			});
			var csv = '﻿' + rows.map(function (r) { return r.map(quote).join(','); }).join('\r\n') + '\r\n';
			var url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
			var a = el('a', { href: url, download: 'storefront-translations-' + code + '.csv', rel: 'noopener' });
			document.body.appendChild(a);
			a.click();
			a.remove();
			URL.revokeObjectURL(url);
		}).catch(function (error) {
			notice(t.saveFailed + ' ' + error.message, 'error');
		});
	}

	function parseCsv(text) {
		var src = text.replace(/^﻿/, '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
		var rows = [];
		var row = [];
		var cell = '';
		var quoted = false;
		for (var i = 0; i < src.length; i++) {
			var c = src[i];
			if (quoted) {
				if (c === '"') {
					if (src[i + 1] === '"') {
						cell += '"';
						i++;
					} else {
						quoted = false;
					}
				} else {
					cell += c;
				}
				continue;
			}
			if (c === '"') {
				quoted = true;
			} else if (c === ',') {
				row.push(cell);
				cell = '';
			} else if (c === '\n') {
				row.push(cell);
				cell = '';
				if (row.some(function (v) { return v.trim(); })) {
					rows.push(row);
				}
				row = [];
			} else {
				cell += c;
			}
		}
		if (cell.length > 0 || row.length > 0) {
			row.push(cell);
			if (row.some(function (v) { return v.trim(); })) {
				rows.push(row);
			}
		}
		return rows;
	}

	function list(keys) {
		return keys.length > 3 ? sprintf(t.andMore, keys.slice(0, 3).join(', '), keys.length - 3) : keys.join(', ');
	}

	/* Same checks as the Pro app before an upload. */
	function checkCsv(text, code, data) {
		var rows = parseCsv(text);
		if (rows.length < 2) {
			return t.csvEmpty;
		}
		var head = rows[0].map(function (h) { return h.trim().toLowerCase(); });
		var keyCol = head.indexOf('string key');
		var trCol = head.indexOf(columnLabel(code).toLowerCase());
		if (keyCol < 0 || trCol < 0) {
			return sprintf(t.csvColumns, columnLabel(code));
		}
		var known = {};
		data.strings.forEach(function (s) { known[s.key] = true; });
		var seen = {};
		var dup = [];
		var empty = [];
		var long = [];
		rows.slice(1).forEach(function (r) {
			var key = (r[keyCol] || '').trim();
			var value = (r[trCol] || '').trim();
			if (!key || !known[key]) {
				return;
			}
			if (seen[key]) {
				dup.push(key);
				return;
			}
			if (!value) {
				empty.push(key);
				return;
			}
			if (value.length > 600) {
				long.push(key);
				return;
			}
			seen[key] = true;
		});
		if (dup.length) {
			return sprintf(t.csvDuplicate, list(dup));
		}
		if (empty.length) {
			return sprintf(t.csvEmptyRow, list(empty));
		}
		if (long.length) {
			return sprintf(t.csvTooLong, list(long));
		}
		var missing = data.strings.map(function (s) { return s.key; }).filter(function (k) { return !seen[k]; });
		if (missing.length) {
			return sprintf(t.csvMissing, list(missing));
		}
		return '';
	}

	function uploadCsv(code, file) {
		if (!file) {
			return;
		}
		if (!/\.csv$/i.test(file.name) || file.size > config.maxCsv) {
			notice(t.csvTooBig, 'error');
			return;
		}
		Promise.all([file.text(), loadStrings()]).then(function (results) {
			var problem = checkCsv(results[0], code, results[1]);
			if (problem) {
				notice(problem, 'error');
				return;
			}
			return post('kijs_ap_upload', {
				languageCode: code,
				csv: results[0],
				defaultLanguage: langs.defaultLanguage,
				selectedLanguages: JSON.stringify(langs.selectedLanguages)
			}).then(function () {
				if (langs.uploads.indexOf(code) === -1) {
					langs.uploads.push(code);
				}
				renderLanguage();
				notice(sprintf(t.uploadSaved, language(code).label), 'success');
			});
		}).catch(function (error) {
			notice(t.saveFailed + ' ' + error.message, 'error');
		});
	}

	function bindLanguage() {
		var box = body('language');

		box.addEventListener('click', function (event) {
			var chip = event.target.closest('[data-lang]');
			if (chip) {
				var code = chip.getAttribute('data-lang');
				var selected = langs.selectedLanguages.slice();
				var at = selected.indexOf(code);
				if (at === -1) {
					selected.push(code);
				} else if (code !== langs.defaultLanguage) {
					selected.splice(at, 1); // the default language stays selected
				} else {
					// The default language stays selected: say why instead of ignoring the click.
					notice(sprintf(t.defaultLocked, language(code).label), 'info');
					return;
				}
				saveLanguages({ defaultLanguage: langs.defaultLanguage, selectedLanguages: selected });
				return;
			}
			var makeDefault = event.target.closest('[data-default]');
			if (makeDefault) {
				saveLanguages({ defaultLanguage: makeDefault.getAttribute('data-default'), selectedLanguages: langs.selectedLanguages.slice() });
				return;
			}
			var download = event.target.closest('[data-download]');
			if (download) {
				downloadCsv(download.getAttribute('data-download'));
				return;
			}
			var upload = event.target.closest('[data-upload-btn]');
			if (upload) {
				box.querySelector('[data-upload="' + upload.getAttribute('data-upload-btn') + '"]').click();
				return;
			}
			if (event.target.closest('[data-edit-sizes]')) {
				if (editingSizes) {
					readSizes();
				}
				editingSizes = !editingSizes;
				renderLanguage();
				if (editingSizes) {
					var area = box.querySelector('[data-sizes]');
					area.focus();
					area.setSelectionRange(area.value.length, area.value.length);
				}
			}
		});

		box.addEventListener('change', function (event) {
			var input = event.target.closest('[data-upload]');
			if (input) {
				uploadCsv(input.getAttribute('data-upload'), input.files && input.files[0]);
				input.value = '';
				return;
			}
			if (event.target.matches('[data-region]')) {
				readSizes();
				state.ringSizes.region = event.target.value;
				renderLanguage();
				updateBar();
			}
		});

		box.addEventListener('input', function (event) {
			if (event.target.matches('[data-sizes]')) {
				readSizes();
				updateBar();
			}
		});
	}

	function readSizes() {
		var area = body('language').querySelector('[data-sizes]');
		if (!area || area.readOnly) {
			return;
		}
		state.ringSizes.sizesByRegion[state.ringSizes.region] = area.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
	}

	/* ---------- 2. General Appearance ---------- */

	function presetName(colors) {
		var match = config.presets.filter(function (p) {
			return p[2] === colors.primaryColor && p[3] === colors.secondaryColor && p[4] === colors.hoverSecondaryColor;
		})[0];
		return match ? match[0] : '';
	}

	function colorField(key, label, value) {
		return el('label', { class: 'kijs-ap-color' }, [
			el('span', { class: 'kijs-ap-label', text: label }),
			el('span', { class: 'kijs-ap-color-input' }, [
				el('input', { type: 'color', value: value, 'data-color': key, 'aria-label': label + ' picker' }),
				el('input', { type: 'text', value: value, maxlength: '7', 'data-color-text': key, 'aria-label': label, spellcheck: 'false' })
			])
		]);
	}

	function renderGeneral() {
		var box = body('general');
		box.textContent = '';
		var colors = state.general;
		var current = presetName(colors);

		var grid = el('div', { class: 'kijs-ap-presets' });
		config.presets.forEach(function (p) {
			grid.appendChild(el('button', {
				type: 'button',
				class: 'kijs-ap-preset' + (p[0] === current ? ' is-on' : ''),
				'aria-pressed': p[0] === current ? 'true' : 'false',
				'data-preset': p[0]
			}, [
				el('span', { class: 'kijs-ap-swatches', 'aria-hidden': 'true' }, [2, 3, 4].map(function (i) {
					return el('span', { style: 'background:' + p[i] });
				})),
				el('span', { class: 'kijs-ap-preset-text' }, [el('strong', { text: p[0] }), el('span', { text: p[1] })])
			]));
		});

		box.appendChild(el('div', { class: 'kijs-set-box' }, [
			el('div', { class: 'kijs-set-price-head' }, [
				el('div', {}, [el('h2', { class: 'kijs-set-box-title', text: 'Theme presets' }), el('p', { class: 'kijs-set-box-desc', text: 'Pick a palette, then save to apply it.' })]),
				el('span', { class: 'kijs-pill', text: current || t.selectedPreset })
			]),
			grid
		]));

		box.appendChild(el('div', { class: 'kijs-set-box' }, [
			el('h2', { class: 'kijs-set-box-title', text: 'Customize Colors' }),
			el('p', { class: 'kijs-set-box-desc', text: 'Adjust primary, accent, and background tones used across key UI components' }),
			el('div', { class: 'kijs-ap-color-row' }, Object.keys(COLOR_LABELS).map(function (key) {
				return colorField(key, COLOR_LABELS[key], colors[key]);
			}))
		]));

		box.appendChild(el('div', { class: 'kijs-ap-actions' }, [
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline', 'data-sync': 'colors' }, [el('i', { class: 'ri-refresh-line', 'aria-hidden': 'true' }), ' Sync colors']),
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline', 'data-reset': 'general' }, ['Reset'])
		]));
	}

	/* ---------- 3. Typography ---------- */

	function renderTypography() {
		var box = body('typography');
		box.textContent = '';

		var grid = el('div', { class: 'kijs-ap-type-grid' });
		Object.keys(CARDS).forEach(function (card) {
			var values = state.typography[card] || {};
			var fields = el('div', { class: 'kijs-ap-fields' });
			Object.keys(config.fields[card]).forEach(function (field) {
				var kind = config.fields[card][field];
				var label = FIELD_LABELS[field];
				var id = 'kijs-ap-' + card + '-' + field;
				var control;
				if (kind === 'color') {
					fields.appendChild(colorField(card + '.' + field, label, values[field] || '#262626'));
					return;
				}
				if (kind === 'weight' || kind === 'underline') {
					control = el('select', { id: id, class: 'kijs-ap-select', 'data-type': card + '.' + field });
					var options = kind === 'weight' ? config.weights : config.underlines.reduce(function (o, u) { o[u] = u; return o; }, {});
					Object.keys(options).forEach(function (value) {
						var option = el('option', { value: value, text: options[value] });
						if (String(values[field]) === value) {
							option.selected = true;
						}
						control.appendChild(option);
					});
				} else if (kind === 'font') {
					control = el('input', { id: id, type: 'text', class: 'kijs-ap-input', list: 'kijs-ap-fonts', value: values[field] || 'Arial', 'data-type': card + '.' + field, autocomplete: 'off' });
				} else {
					var unit = /fontSize/.test(field) ? 'px' : (field === 'letterSpacing' ? '%' : '');
					control = el('span', { class: 'kijs-ap-unit' + (unit ? '' : ' no-unit') }, [
						el('input', { id: id, type: 'number', step: field === 'lineHeight' ? '0.05' : '1', min: field === 'letterSpacing' ? '-100' : '0', value: values[field], 'data-type': card + '.' + field }),
						unit ? el('span', { text: unit }) : null
					]);
				}
				fields.appendChild(el('div', { class: 'kijs-ap-field' }, [el('label', { class: 'kijs-ap-label', for: id, text: label }), control]));
			});
			grid.appendChild(el('div', { class: 'kijs-set-box' }, [
				el('h2', { class: 'kijs-set-box-title', text: CARDS[card][0] }),
				el('p', { class: 'kijs-set-box-desc', text: CARDS[card][1] }),
				fields
			]));
		});
		box.appendChild(grid);

		// The font list lives outside the section, so re-drawing it (Reset, Discard, Sync) keeps the Google Fonts.
		if (!document.getElementById('kijs-ap-fonts')) {
			root.appendChild(el('datalist', { id: 'kijs-ap-fonts' }, config.systemFonts.map(function (f) { return el('option', { value: f }); })));
		}

		box.appendChild(el('div', { class: 'kijs-ap-actions' }, [
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline', 'data-sync': 'typography' }, [el('i', { class: 'ri-refresh-line', 'aria-hidden': 'true' }), ' Sync typography']),
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline', 'data-reset': 'typography' }, ['Reset'])
		]));

		loadFonts();
	}

	/* The full font list (system fonts + Google Fonts), loaded once into the shared datalist. */
	function loadFonts() {
		if (fontsLoaded) {
			return;
		}
		fontsLoaded = true;
		post('kijs_ap_fonts').then(function (data) {
			var dl = document.getElementById('kijs-ap-fonts');
			if (!dl) {
				return;
			}
			dl.textContent = '';
			data.fonts.forEach(function (f) { dl.appendChild(el('option', { value: f })); });
		}).catch(function () { fontsLoaded = false; });
	}

	/* ---------- 4. Audio ---------- */

	function renderAudio() {
		var box = body('audio');
		box.textContent = '';
		var on = !!state.audio.enabled;
		box.appendChild(el('div', { class: 'kijs-set-box kijs-ap-audio' }, [
			el('button', { type: 'button', class: 'kijs-fp-toggle' + (on ? ' is-on' : ''), role: 'switch', 'aria-checked': on ? 'true' : 'false', 'aria-label': 'Enable audio', 'data-audio': '' }),
			el('span', { text: 'Audio' })
		]));
	}

	/* ---------- 7. Product schema (SEO) ---------- */

	function renderSeo() {
		var box = body('seo');
		if (!box) {
			return;
		}
		box.textContent = '';
		var on = !!state.productSchema.enabled;
		var card = el('div', { class: 'kijs-set-box kijs-ap-seo' }, [
			el('div', { class: 'kijs-ap-seo-row' }, [
				el('div', { class: 'kijs-ap-seo-text' }, [
					el('p', { class: 'kijs-set-box-title', text: 'Product schema (SEO)' }),
					el('p', { class: 'kijs-set-box-desc', text: 'Add Google product schema and a "Prices from X to Y" line to configurator pages.' })
				]),
				el('button', { type: 'button', class: 'kijs-fp-toggle' + (on ? ' is-on' : ''), role: 'switch', 'aria-checked': on ? 'true' : 'false', 'aria-label': 'Product schema (SEO)', 'data-seo-toggle': '' })
			])
		]);
		box.appendChild(card);
	}

	/* ---------- 5. Configurator Layout ---------- */

	function toggle(on, label, name) {
		return el('button', { type: 'button', class: 'kijs-fp-toggle' + (on ? ' is-on' : ''), role: 'switch', 'aria-checked': on ? 'true' : 'false', 'aria-label': label, 'data-lf': name });
	}

	function validCost(value) {
		var text = String(value).trim();
		return text === '' || (isFinite(Number(text)) && Number(text) >= 0);
	}

	function shippingField(key, label, attrs) {
		var valid = key !== 'cost' || validCost(state.shipping.cost);
		attrs.class = 'kijs-ap-input' + (valid ? '' : ' is-invalid');
		attrs.type = 'text';
		attrs.value = state.shipping[key];
		attrs['data-shipping'] = key;
		return el('label', { class: 'kijs-ap-field' }, [el('span', { class: 'kijs-ap-label', text: label }), el('input', attrs)]);
	}

	function renderLayout() {
		var box = body('layout');
		box.textContent = '';
		if (!state.layout) {
			return;
		}

		box.appendChild(el('div', { class: 'kijs-ap-layouts', role: 'radiogroup', 'aria-label': 'Configurator layout' }, config.layouts.map(function (option) {
			var on = option[0] === state.layout.style;
			return el('label', { class: 'kijs-ap-layout' + (on ? ' is-on' : '') }, [
				el('span', { class: 'kijs-ap-layout-head' }, [
					el('span', { class: 'kijs-ap-layout-choice' }, [
						el('input', { type: 'radio', name: 'kijs-ap-layout', value: option[0], checked: on, 'data-layout': '' }),
						el('strong', { text: option[1] })
					]),
					el('span', { class: 'kijs-ap-layout-devices', 'aria-hidden': 'true' }, [el('i', { class: 'ri-computer-line' }), el('i', { class: 'ri-smartphone-line' })])
				]),
				el('span', { class: 'kijs-ap-layout-previews', 'aria-hidden': 'true' }, [
					el('img', { src: option[2], alt: '', width: '1800', height: '1125' }),
					el('img', { class: 'is-phone', src: option[3], alt: '', width: '488', height: '1055' })
				])
			]);
		})));

		if (!shippingShown()) {
			return;
		}
		box.appendChild(el('div', { class: 'kijs-set-box' }, [
			el('div', { class: 'kijs-ap-seo-row' }, [
				el('div', { class: 'kijs-ap-seo-text' }, [
					el('h2', { class: 'kijs-set-box-title', text: 'Shipping details' }),
					el('p', { class: 'kijs-set-box-desc', text: 'Delivery time and shipping cost shown under the price.' })
				]),
				toggle(state.shipping.enabled, 'Show shipping details', 'shipping')
			]),
			el('div', { class: 'kijs-ap-shipping' }, [
				shippingField('deliveryTime', 'Delivery time', { maxlength: config.limits.shippingText, placeholder: 'e.g. Ships in 3-4 weeks' }),
				shippingField('cost', 'Shipping cost', { inputmode: 'decimal', placeholder: '0 = Free shipping' }),
				shippingField('costText', 'Cost note (optional)', { maxlength: config.limits.shippingText, placeholder: 'e.g. Calculated at checkout' })
			]),
			el('p', { class: 'kijs-set-box-desc', text: 'Leave the cost empty to show only the delivery time. A cost note replaces the cost.' })
		]));
	}

	/* ---------- 6. FAQ Section ---------- */

	function faqButton(action, index, label, icon, disabled) {
		return el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', 'data-lf': action, 'data-index': index, 'aria-label': label, disabled: disabled }, [el('i', { class: icon, 'aria-hidden': 'true' })]);
	}

	function renderFaq() {
		var box = body('faq');
		box.textContent = '';
		if (!state.faq) {
			return;
		}
		var items = state.faq.items;
		var list = el('ol', { class: 'kijs-ap-faq-list' }, items.map(function (item, i) {
			var answer = el('textarea', { class: 'kijs-ap-input', rows: '3', maxlength: config.limits.faqAnswer, placeholder: 'Answer', 'aria-label': 'Answer ' + (i + 1), 'data-faq': 'answer', 'data-index': i });
			answer.value = item.answer;
			return el('li', { class: 'kijs-ap-faq-item' }, [
				el('div', { class: 'kijs-ap-faq-head' }, [
					el('span', { class: 'kijs-ap-label', text: 'Question ' + (i + 1) }),
					el('span', { class: 'kijs-ap-faq-actions' }, [
						faqButton('up', i, 'Move question ' + (i + 1) + ' up', 'ri-arrow-up-s-line', i === 0),
						faqButton('down', i, 'Move question ' + (i + 1) + ' down', 'ri-arrow-down-s-line', i === items.length - 1),
						faqButton('delete', i, 'Delete question ' + (i + 1), 'ri-delete-bin-line', false)
					])
				]),
				el('input', { type: 'text', class: 'kijs-ap-input', value: item.question, maxlength: config.limits.faqQuestion, placeholder: 'e.g. How long does my order take?', 'aria-label': 'Question ' + (i + 1), 'data-faq': 'question', 'data-index': i }),
				answer
			]);
		}));

		box.appendChild(el('div', { class: 'kijs-set-box' }, [
			el('div', { class: 'kijs-ap-faq-toggle' }, [toggle(state.faq.enabled, 'Show the FAQ section', 'faq'), el('span', { text: 'Show FAQ section' })]),
			el('label', { class: 'kijs-ap-field' }, [
				el('span', { class: 'kijs-ap-label', text: 'Section heading' }),
				el('input', { type: 'text', class: 'kijs-ap-input', value: state.faq.title, maxlength: config.limits.faqTitle, placeholder: DEFAULT_FAQ_TITLE, 'data-faq': 'title' })
			]),
			list,
			el('p', { class: 'kijs-ap-faq-error', role: 'alert', hidden: true, 'data-faq-error': '', text: 'Every question needs an answer, and every answer needs a question.' }),
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline', 'data-lf': 'add', disabled: items.length >= config.limits.faqItems }, [el('i', { class: 'ri-add-line', 'aria-hidden': 'true' }), ' Add question']),
			el('p', { class: 'kijs-set-box-desc', text: 'Up to ' + config.limits.faqItems + ' questions, plain text. The section shows only when it is on and has at least one question.' })
		]));
		checkFaq();
	}

	/* Marks the missing half of a question without an answer, or an answer without a question. */
	function checkFaq() {
		var box = body('faq');
		var incomplete = false;
		box.querySelectorAll('[data-faq][data-index]').forEach(function (field) {
			var item = state.faq.items[field.getAttribute('data-index')];
			var missing = !item[field.getAttribute('data-faq')].trim() && !!(item.question.trim() || item.answer.trim());
			field.classList.toggle('is-invalid', missing);
			incomplete = incomplete || missing;
		});
		box.querySelector('[data-faq-error]').hidden = !incomplete;
	}

	function bindLayoutAndFaq() {
		[body('layout'), body('faq')].forEach(function (box) {
			box.addEventListener('change', function (event) {
				if (event.target.matches('[data-layout]')) {
					state.layout.style = event.target.value;
					renderLayout();
					box.querySelector('[data-layout]:checked').focus();
					updateBar();
				}
			});

			box.addEventListener('input', function (event) {
				var target = event.target;
				var shipping = target.getAttribute('data-shipping');
				var faq = target.getAttribute('data-faq');
				if (shipping) {
					state.shipping[shipping] = target.value;
					target.classList.toggle('is-invalid', shipping === 'cost' && !validCost(target.value));
				} else if (faq === 'title') {
					state.faq.title = target.value;
				} else if (faq) {
					state.faq.items[target.getAttribute('data-index')][faq] = target.value;
					checkFaq();
				} else {
					return;
				}
				updateBar();
			});

			box.addEventListener('click', function (event) {
				var button = event.target.closest('[data-lf]');
				if (!button) {
					return;
				}
				var action = button.getAttribute('data-lf');
				if (action === 'shipping' || action === 'faq') {
					var on = !state[action].enabled;
					state[action].enabled = on;
					button.classList.toggle('is-on', on);
					button.setAttribute('aria-checked', on ? 'true' : 'false');
					updateBar();
					return;
				}

				var items = state.faq.items;
				var index = Number(button.getAttribute('data-index'));
				if (action === 'add') {
					index = items.push({ question: '', answer: '' }) - 1;
				} else if (action === 'delete') {
					items.splice(index, 1);
					index = Math.min(index, items.length - 1);
				} else {
					var to = index + (action === 'up' ? -1 : 1);
					items.splice(to, 0, items.splice(index, 1)[0]);
					index = to;
				}
				renderFaq();
				(box.querySelector('[data-faq="question"][data-index="' + index + '"]') || box.querySelector('[data-lf="add"]')).focus();
				updateBar();
			});
		});
	}

	/* ---------- shared editing ---------- */

	function setPath(path, value) {
		var parts = path.split('.');
		if (parts.length === 1) {
			state.general[parts[0]] = value;
		} else {
			state.typography[parts[0]][parts[1]] = value;
		}
	}

	function bindEditing() {
		root.addEventListener('input', function (event) {
			var target = event.target;
			var key = target.getAttribute('data-color') || target.getAttribute('data-color-text');
			if (key) {
				var value = hex(target.value);
				target.classList.toggle('is-invalid', !value);
				if (!value) {
					return;
				}
				var pair = target.parentNode.querySelector(target.hasAttribute('data-color') ? '[data-color-text]' : '[data-color]');
				pair.value = target.hasAttribute('data-color') ? value : value.toLowerCase();
				setPath(key, value);
				if (key.indexOf('.') === -1) {
					// Preset badge and selection follow the colors.
					var current = presetName(state.general);
					root.querySelectorAll('[data-preset]').forEach(function (b) {
						b.classList.toggle('is-on', b.getAttribute('data-preset') === current);
						b.setAttribute('aria-pressed', b.getAttribute('data-preset') === current ? 'true' : 'false');
					});
					var badge = body('general').querySelector('.kijs-set-price-head .kijs-pill');
					if (badge) {
						badge.textContent = current || t.selectedPreset;
					}
				}
				updateBar();
				return;
			}
			var typeKey = target.getAttribute('data-type');
			if (typeKey) {
				setPath(typeKey, String(target.value).trim());
				updateBar();
			}
		});

		root.addEventListener('change', function (event) {
			var typeKey = event.target.getAttribute('data-type');
			if (typeKey && event.target.tagName === 'SELECT') {
				setPath(typeKey, event.target.value);
				updateBar();
			}
		});

		root.addEventListener('click', function (event) {
			var preset = event.target.closest('[data-preset]');
			if (preset) {
				var p = config.presets.filter(function (x) { return x[0] === preset.getAttribute('data-preset'); })[0];
				state.general = { primaryColor: p[2], secondaryColor: p[3], hoverSecondaryColor: p[4] };
				renderGeneral();
				updateBar();
				return;
			}
			var reset = event.target.closest('[data-reset]');
			if (reset) {
				var section = reset.getAttribute('data-reset');
				state[section] = copy(section === 'general' ? config.defaults.colors : config.defaults.typography);
				if (section === 'general') {
					renderGeneral();
				} else {
					renderTypography();
				}
				updateBar();
				return;
			}
			var sync = event.target.closest('[data-sync]');
			if (sync) {
				syncTheme(sync.getAttribute('data-sync'));
				return;
			}
			var seoToggle = event.target.closest('[data-seo-toggle]');
			if (seoToggle) {
				state.productSchema.enabled = !state.productSchema.enabled;
				renderSeo();
				updateBar();
				return;
			}
			var audio = event.target.closest('[data-audio]');
			if (audio) {
				state.audio.enabled = !state.audio.enabled;
				renderAudio();
				updateBar();
			}
		});
	}

	/* Sync from the active WordPress theme (theme.json colors and fonts). */
	function syncTheme(kind) {
		post('kijs_ap_sync').then(function (data) {
			if (kind === 'colors' && data.colors) {
				state.general = data.colors;
				renderGeneral();
			} else if (kind === 'typography' && data.fonts) {
				state.typography.heading.fontFamily = data.fonts.heading;
				['body', 'button', 'links'].forEach(function (card) { state.typography[card].fontFamily = data.fonts.body; });
				renderTypography();
			} else {
				notice(t.syncNone, 'info');
				return;
			}
			updateBar();
			notice(sprintf(t.synced, data.theme || ''), 'success');
		}).catch(function (error) {
			notice(t.saveFailed + ' ' + error.message, 'error');
		});
	}

	/* ---------- load, save, discard ---------- */

	function renderAll() {
		renderLanguage();
		renderGeneral();
		renderTypography();
		renderAudio();
		renderSeo();
		renderLayout();
		renderFaq();
	}

	function schemaState(input) {
		var source = input && typeof input === 'object' ? input : {};
		var prices = {};
		SCHEMA_KINDS.forEach(function (kind) {
			var row = source.prices && source.prices[kind[0]] ? source.prices[kind[0]] : {};
			prices[kind[0]] = {
				low: row.low == null || row.low === '' ? null : String(row.low),
				high: row.high == null || row.high === '' ? null : String(row.high)
			};
		});
		return { enabled: !!source.enabled, prices: prices };
	}

	function load() {
		els.state.hidden = false;
		els.state.className = 'kijs-fp-state';
		els.state.innerHTML = '';
		els.state.appendChild(el('span', { class: 'kijs-fp-dots', 'aria-hidden': 'true' }, [el('span'), el('span'), el('span')]));
		els.state.appendChild(el('p', { text: t.loading }));

		post('kijs_ap_load').then(function (data) {
			state = {
				ringSizes: { region: data.ringSizes.region, sizesByRegion: data.ringSizes.sizesByRegion },
				general: {
					primaryColor: hex(data.colors.primaryColor) || config.defaults.colors.primaryColor,
					secondaryColor: hex(data.colors.secondaryColor) || config.defaults.colors.secondaryColor,
					hoverSecondaryColor: hex(data.colors.hoverSecondaryColor) || config.defaults.colors.hoverSecondaryColor
				},
				typography: {},
				audio: { enabled: !!data.audio.enabled },
				productSchema: schemaState(data.productSchema),
				layout: data.layoutSettings ? data.layoutSettings.layout : null,
				shipping: data.layoutSettings ? data.layoutSettings.shipping : null,
				faq: data.layoutSettings ? data.layoutSettings.faq : null
			};
			Object.keys(config.fields).forEach(function (card) {
				state.typography[card] = {};
				Object.keys(config.fields[card]).forEach(function (field) {
					var v = data.typography[card] && data.typography[card][field] != null ? String(data.typography[card][field]) : String(config.defaults.typography[card][field]);
					state.typography[card][field] = config.fields[card][field] === 'color' ? (hex(v) || config.defaults.typography[card][field]) : v;
				});
			});
			langs = { defaultLanguage: data.defaultLanguage, selectedLanguages: data.selectedLanguages, uploads: data.uploads };
			SAVE_SECTIONS.forEach(function (section) { saved[section] = JSON.stringify(sectionValue(section)); });

			els.state.hidden = true;
			var number = 0; // counts the shown sections only
			root.querySelectorAll('[data-kijs-ap-section]').forEach(function (s) {
				var key = s.getAttribute('data-kijs-ap-section');
				s.hidden = (key === 'layout' || key === 'faq') && !state[key];
				if (!s.hidden) {
					number++;
					s.querySelector('.kijs-set-num').textContent = String(number);
				}
			});
			if (config.previewUrl) {
				els.preview.href = config.previewUrl;
				els.preview.hidden = false;
			}
			renderAll();
			updateBar();
		}).catch(function (error) {
			els.state.className = 'kijs-fp-state is-error';
			els.state.innerHTML = '';
			var retry = el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', text: t.retry });
			retry.addEventListener('click', load);
			els.state.appendChild(el('p', { text: t.loadFailed + ' ' + error.message }));
			els.state.appendChild(retry);
		});
	}

	function save() {
		readSizes();
		var sections = dirtySections();
		if (!sections.length || busy) {
			return;
		}
		if (root.querySelector('.is-invalid')) {
			updateBar(t.saveFailed + ' ' + 'Check the highlighted fields.', 'error');
			return;
		}
		var changes = {};
		sections.forEach(function (section) { changes[section] = sectionValue(section); });

		busy = true;
		updateBar(t.saving, 'busy');
		post('kijs_ap_save', { changes: JSON.stringify(changes) }).then(function () {
			busy = false;
			sections.forEach(function (section) { saved[section] = JSON.stringify(changes[section]); });
			editingSizes = false;
			renderLanguage();
			updateBar(t.saved, 'success');
			window.setTimeout(function () { updateBar(); }, 3500);
			// Saved message as a toast too (kijs-toast.js), as on the other plugin pages
			if (window.kijsToast) {
				window.kijsToast('success', t.saved);
			}
		}).catch(function (error) {
			busy = false;
			(error.data && error.data.saved || []).forEach(function (section) { saved[section] = JSON.stringify(changes[section]); });
			updateBar(t.saveFailed + ' ' + error.message, 'error');
			if (window.kijsToast) {
				window.kijsToast('error', t.saveFailed + ' ' + error.message);
			}
		});
	}

	els.save.addEventListener('click', save);
	els.discard.addEventListener('click', function () {
		SAVE_SECTIONS.forEach(function (section) { state[section] = JSON.parse(saved[section]); });
		editingSizes = false;
		renderAll();
		updateBar();
	});

	window.addEventListener('beforeunload', function (event) {
		if (dirtySections().length) {
			event.preventDefault();
			event.returnValue = '';
		}
	});

	bindLanguage();
	bindEditing();
	bindLayoutAndFaq();
	load();
})();
