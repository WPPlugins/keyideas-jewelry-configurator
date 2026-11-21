/**
 * App Overview → Appearance step, as in the Pro app's Home page:
 * - Language & region: languages and default language (saved at once), translation CSV of the default
 *   language (download / upload), ring size region and sizes (saved at once);
 * - Theme: presets and fine-tuned colors (saved with "Apply theme"), viewer buttons (saved at once);
 * - Typography: heading, body, button and link text (saved with "Save typography");
 * - a sample of the ring page that follows every change ("What shoppers see");
 * - Done marks the step complete.
 * Saves go through the Appearance AJAX actions of KIJS_Admin (kijs_ap_*), the same store settings the
 * Appearance page and the storefront use.
 */
(function () {
	'use strict';

	var config = window.kijsOverviewAppearance;
	var root = document.querySelector('[data-kijs-ova]');
	if (!config || !root) {
		return;
	}

	var t = config.i18n;
	var wizard = root.closest('[data-kijs-wizard]');
	var step = root.closest('.kijs-wizard-panel');
	var preview = root.querySelector('[data-kijs-ova-preview]');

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
	var COLORS = [
		['primaryColor', 'Primary', 'Buttons, selected tabs'],
		['secondaryColor', 'Accent', 'Selected option fill'],
		['hoverSecondaryColor', 'Hover border', 'Option border on hover']
	];
	// Size label of each ring size region in the preview, as in the Pro app.
	var SIZE_PREFIX = { 'us-mx-ca': 'US', 'uk-za-nz-au': 'UK', fr: 'FR', 'ua-ru-de-asia': 'EU', 'tr-sa-sg-jp-il-in-cn': 'IN', 'ch-es-nl-it': 'EU' };
	var UNDERLINE = { 'Underline on hover': 'underline-on-hover', 'Always underline': 'always', 'No underline': 'none' };

	var data = null;          // settings as loaded / saved: colors, typography, viewer, ringSizes, languages
	var colors = null;        // colors being previewed (Theme tab)
	var typography = null;    // typography being previewed (Typography tab)
	var editingSizes = false;
	var busy = {};
	var stringsData = null;
	var fontsLoaded = false;
	var loadedFonts = {};
	var tab = 'language';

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

	function icon(name) {
		return el('i', { class: name, 'aria-hidden': 'true' });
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

	function same(a, b) {
		return JSON.stringify(a) === JSON.stringify(b);
	}

	function hex(value) {
		return /^#[0-9a-fA-F]{6}$/.test(String(value || '')) ? String(value).toUpperCase() : null;
	}

	function language(code) {
		return config.languages.filter(function (l) { return l.code === code; })[0];
	}

	function panel(name) {
		return root.querySelector('[data-kijs-ova-panel="' + name + '"]');
	}

	function post(action, fields) {
		var form = new URLSearchParams();
		form.append('action', action);
		form.append('nonce', config.nonce);
		Object.keys(fields || {}).forEach(function (key) {
			form.append(key, fields[key]);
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
				throw new Error(json && json.data && json.data.message ? json.data.message : t.loadFailed);
			}
			return json.data;
		});
	}

	/* Message line of a tab: success notes fade, errors stay until the next action. */
	function notice(name, text, kind) {
		var line = panel(name).querySelector('[data-kijs-ova-notice]');
		// Saved / error messages show as toasts (kijs-toast.js); the inline line is the fallback.
		if (window.kijsToast) {
			if (line) {
				line.hidden = true;
			}
			if (text) {
				window.kijsToast(kind || 'info', text);
			}
			return;
		}
		if (!line) {
			return;
		}
		line.textContent = text || '';
		line.setAttribute('data-kind', kind || 'info');
		line.hidden = !text;
		window.clearTimeout(line.timer);
		if (text && kind !== 'error') {
			line.timer = window.setTimeout(function () { line.hidden = true; }, 5000);
		}
	}

	function noticeLine() {
		return el('p', { class: 'kijs-ova-notice', role: 'status', 'aria-live': 'polite', 'data-kijs-ova-notice': '', hidden: true });
	}

	function advancedLink() {
		return el('a', { class: 'kijs-btn kijs-btn-outline', href: config.appearanceUrl }, ['Advanced appearance settings']);
	}

	function presetOf(value) {
		return config.presets.filter(function (p) {
			return p[2] === value.primaryColor && p[3] === value.secondaryColor && p[4] === value.hoverSecondaryColor;
		})[0] || null;
	}

	/* ---------- preview ---------- */

	function fontStack(name) {
		if (!name) {
			return 'Arial';
		}
		if (config.systemFonts.indexOf(name) === -1 && !loadedFonts[name]) {
			// Google Fonts family, loaded once so the preview shows it.
			loadedFonts[name] = true;
			document.head.appendChild(el('link', {
				rel: 'stylesheet',
				href: 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(name).replace(/%20/g, '+') + ':wght@400;500;600;700&display=swap'
			}));
		}
		return '"' + name.replace(/"/g, '') + '"';
	}

	function translate(key, english) {
		var code = data.defaultLanguage;
		if (!stringsData || code === 'en-US' || code === 'en-GB') {
			return english;
		}
		var tr = stringsData.translations[key] && stringsData.translations[key][code];
		return tr && tr.trim() ? tr : english;
	}

	function renderPreview() {
		var vars = {
			'--appearance-primary': colors.primaryColor,
			'--appearance-secondary': colors.secondaryColor,
			'--appearance-hover-secondary': colors.hoverSecondaryColor
		};
		Object.keys(CARDS).forEach(function (card) {
			var v = typography[card] || {};
			var name = card === 'links' ? 'link' : card;
			vars['--ty-' + name + '-font'] = fontStack(v.fontFamily);
			vars['--ty-' + name + '-size'] = (parseFloat(v.fontSizeDesktop) || 12) + 'px';
			vars['--ty-' + name + '-weight'] = v.weight || '';
			vars['--ty-' + name + '-line'] = v.lineHeight || '';
			vars['--ty-' + name + '-tracking'] = (parseFloat(v.letterSpacing) || 0) / 100 + 'em';
		});
		vars['--ty-heading-color'] = hex(typography.heading.textColor) || '';
		vars['--ty-body-color'] = hex(typography.body.textColor) || '';
		vars['--ty-button-primary-color'] = hex(typography.button.secondaryTextColor) || '';
		vars['--ty-button-secondary-color'] = hex(typography.button.primaryTextColor) || '';
		vars['--ty-button-background'] = hex(typography.button.backgroundColor) || '';
		vars['--ty-link-color'] = hex(typography.links.textColor) || '';
		vars['--ty-link-hover'] = hex(typography.links.hoverTextColor) || '';
		Object.keys(vars).forEach(function (name) {
			if (vars[name]) {
				preview.style.setProperty(name, vars[name]);
			} else {
				preview.style.removeProperty(name);
			}
		});
		preview.setAttribute('data-link-underline', UNDERLINE[typography.links.underlineStyle] || 'underline-on-hover');

		var preset = presetOf(colors);
		step.querySelector('[data-kijs-pv="preset"]').textContent = preset ? preset[0] : t.custom;

		preview.querySelectorAll('[data-kijs-pv-tool]').forEach(function (node) {
			node.hidden = data.viewer[node.getAttribute('data-kijs-pv-tool')] === false;
		});

		var region = data.ringSizes.region;
		var sizes = data.ringSizes.sizesByRegion[region] || [];
		var size = sizes.indexOf('6') !== -1 ? '6' : (sizes[Math.floor(sizes.length / 2)] || sizes[0] || '6');
		preview.querySelector('[data-kijs-pv="size"]').textContent = (SIZE_PREFIX[region] || 'US') + ' ' + size;

		preview.querySelectorAll('[data-kijs-pv-text]').forEach(function (node) {
			if (!node.hasAttribute('data-english')) {
				node.setAttribute('data-english', node.textContent);
			}
			node.textContent = translate(node.getAttribute('data-kijs-pv-text'), node.getAttribute('data-english'));
		});
	}

	/* ---------- Language & region ---------- */

	function flagImg(l) {
		return el('img', { src: config.flagBase + l.flag + '.svg', alt: '', width: '18', height: '13' });
	}

	function codeLabel(code) {
		return code.indexOf('en-') === 0 ? 'EN(' + code.slice(3) + ')' : code.toUpperCase();
	}

	function renderLanguage() {
		var box = panel('language');
		var keepNotice = box.querySelector('[data-kijs-ova-notice]');
		box.textContent = '';

		var chips = el('div', { class: 'kijs-ova-chips', role: 'group', 'aria-label': 'Languages' });
		config.languages.forEach(function (l) {
			var on = data.selectedLanguages.indexOf(l.code) !== -1;
			chips.appendChild(el('button', {
				type: 'button',
				class: 'kijs-ova-chip' + (on ? ' is-on' : ''),
				'aria-pressed': on ? 'true' : 'false',
				disabled: !!busy.language,
				'data-lang': l.code
			}, [flagImg(l), l.label]));
		});

		var list = el('div', { class: 'kijs-ova-lang-list' });
		data.selectedLanguages.forEach(function (code) {
			var l = language(code);
			if (!l) {
				return;
			}
			list.appendChild(el('div', { class: 'kijs-ova-lang-row' }, [
				el('span', { class: 'kijs-ova-lang-name' }, [flagImg(l), l.label]),
				data.uploads.indexOf(code) !== -1 ? el('span', { class: 'kijs-pill is-done', text: t.uploaded }) : null,
				code === data.defaultLanguage
					? el('span', { class: 'kijs-ova-default' }, [icon('ri-star-fill'), ' ' + t['default']])
					: el('button', { type: 'button', class: 'kijs-ova-set-default', disabled: !!busy.language, 'data-default': code }, [t.setDefault])
			]));
		});

		var def = data.defaultLanguage;
		var sizes = (data.ringSizes.sizesByRegion[data.ringSizes.region] || []).join(', ');
		var select = el('select', { class: 'kijs-ova-select', id: 'kijs-ova-region', 'data-region': '', disabled: !!busy.sizes });
		Object.keys(config.regions).forEach(function (code) {
			var option = el('option', { value: code, text: config.regions[code] });
			option.selected = code === data.ringSizes.region;
			select.appendChild(option);
		});
		var area = el('textarea', { class: 'kijs-ova-sizes', rows: '3', 'data-sizes': '', 'aria-label': 'Ring sizes', readonly: !editingSizes });
		area.value = sizes;

		box.appendChild(el('strong', { class: 'kijs-ova-title', text: 'Language' }));
		box.appendChild(el('p', { class: 'kijs-ova-desc', text: 'Choose the languages shoppers can use. The default one updates the preview.' }));
		box.appendChild(chips);
		box.appendChild(list);
		box.appendChild(el('div', { class: 'kijs-ova-row-actions' }, [
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', 'data-download': def }, [icon('ri-download-2-line'), ' ' + sprintf(t.download, codeLabel(def))]),
			el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline kijs-btn-sm', 'data-upload-btn': def }, [icon('ri-upload-2-line'), ' ' + t.uploadCsv]),
			el('input', { type: 'file', accept: '.csv,text/csv', hidden: true, 'data-upload': def })
		]));
		box.appendChild(el('label', { class: 'kijs-ova-label', for: 'kijs-ova-region', text: 'Ring size region' }));
		box.appendChild(select);
		box.appendChild(el('p', { class: 'kijs-ova-help', text: 'Add or remove sizes using commas to separate each value' }));
		box.appendChild(el('div', { class: 'kijs-ova-size-field' + (editingSizes ? ' is-editing' : '') }, [
			area,
			el('button', { type: 'button', class: 'kijs-ova-edit', 'data-edit-sizes': '', disabled: !!busy.sizes }, [icon(editingSizes ? 'ri-check-line' : 'ri-edit-line'), ' ' + (editingSizes ? t.done : t.edit)])
		]));
		box.appendChild(keepNotice || noticeLine());
		box.appendChild(el('div', { class: 'kijs-ova-panel-foot' }, [advancedLink()]));
	}

	function saveLanguages(next) {
		var previous = { defaultLanguage: data.defaultLanguage, selectedLanguages: data.selectedLanguages.slice() };
		data.defaultLanguage = next.defaultLanguage;
		data.selectedLanguages = next.selectedLanguages;
		busy.language = true;
		renderLanguage();
		renderPreview();
		post('kijs_ap_language', {
			defaultLanguage: next.defaultLanguage,
			selectedLanguages: JSON.stringify(next.selectedLanguages)
		}).then(function (saved) {
			data.defaultLanguage = saved.defaultLanguage;
			data.selectedLanguages = saved.selectedLanguages;
			notice('language', '', '');
		}).catch(function (error) {
			data.defaultLanguage = previous.defaultLanguage;
			data.selectedLanguages = previous.selectedLanguages;
			notice('language', t.saveFailed + ' ' + error.message, 'error');
		}).then(function () {
			busy.language = false;
			renderLanguage();
			renderPreview();
		});
	}

	function saveSizes(previous) {
		busy.sizes = true;
		renderLanguage();
		renderPreview();
		post('kijs_ap_save', { changes: JSON.stringify({ ringSizes: data.ringSizes }) }).then(function () {
			notice('language', t.sizesSaved, 'success');
		}).catch(function (error) {
			data.ringSizes = previous;
			notice('language', t.saveFailed + ' ' + error.message, 'error');
		}).then(function () {
			busy.sizes = false;
			renderLanguage();
			renderPreview();
		});
	}

	function loadStrings() {
		if (stringsData) {
			return Promise.resolve(stringsData);
		}
		return fetch(config.stringsUrl, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (json) {
			stringsData = json;
			return json;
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
		loadStrings().then(function (strings) {
			var rows = [['String Key', 'English Text', columnLabel(code)]];
			strings.strings.forEach(function (s) {
				var tr = code === 'en-US' ? s.english : ((strings.translations[s.key] && strings.translations[s.key][code] && strings.translations[s.key][code].trim()) || s.english);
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
			notice('language', t.saveFailed + ' ' + error.message, 'error');
		});
	}

	function parseCsv(text) {
		var src = text.replace(/^﻿/, '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
		var rows = [];
		var row = [];
		var cell = '';
		var quoted = false;
		var keep = function (r) { return r.some(function (v) { return v.trim(); }); };
		for (var i = 0; i < src.length; i++) {
			var c = src[i];
			if (quoted) {
				if (c === '"' && src[i + 1] === '"') {
					cell += '"';
					i++;
				} else if (c === '"') {
					quoted = false;
				} else {
					cell += c;
				}
			} else if (c === '"') {
				quoted = true;
			} else if (c === ',') {
				row.push(cell);
				cell = '';
			} else if (c === '\n') {
				row.push(cell);
				cell = '';
				if (keep(row)) {
					rows.push(row);
				}
				row = [];
			} else {
				cell += c;
			}
		}
		if (cell.length > 0 || row.length > 0) {
			row.push(cell);
			if (keep(row)) {
				rows.push(row);
			}
		}
		return rows;
	}

	function list(keys) {
		return keys.length > 3 ? sprintf(t.andMore, keys.slice(0, 3).join(', '), keys.length - 3) : keys.join(', ');
	}

	/* Same checks as the Pro app before an upload. */
	function checkCsv(text, code, strings) {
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
		strings.strings.forEach(function (s) { known[s.key] = true; });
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
			} else if (!value) {
				empty.push(key);
			} else if (value.length > 600) {
				long.push(key);
			} else {
				seen[key] = true;
			}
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
		var missing = strings.strings.map(function (s) { return s.key; }).filter(function (k) { return !seen[k]; });
		return missing.length ? sprintf(t.csvMissing, list(missing)) : '';
	}

	function uploadCsv(code, file) {
		if (!file) {
			return;
		}
		if (!/\.csv$/i.test(file.name) || file.size > config.maxCsv) {
			notice('language', t.csvTooBig, 'error');
			return;
		}
		Promise.all([file.text(), loadStrings()]).then(function (results) {
			var problem = checkCsv(results[0], code, results[1]);
			if (problem) {
				notice('language', problem, 'error');
				return;
			}
			return post('kijs_ap_upload', {
				languageCode: code,
				csv: results[0],
				defaultLanguage: data.defaultLanguage,
				selectedLanguages: JSON.stringify(data.selectedLanguages)
			}).then(function () {
				if (data.uploads.indexOf(code) === -1) {
					data.uploads.push(code);
				}
				renderLanguage();
				notice('language', sprintf(t.uploadSaved, language(code).label), 'success');
			});
		}).catch(function (error) {
			notice('language', t.saveFailed + ' ' + error.message, 'error');
		});
	}

	function readSizes() {
		var area = panel('language').querySelector('[data-sizes]');
		if (area && !area.readOnly) {
			data.ringSizes.sizesByRegion[data.ringSizes.region] = area.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
		}
	}

	function bindLanguage() {
		var box = panel('language');
		var before = null;

		box.addEventListener('click', function (event) {
			var chip = event.target.closest('[data-lang]');
			if (chip) {
				var code = chip.getAttribute('data-lang');
				var selected = data.selectedLanguages.slice();
				var at = selected.indexOf(code);
				if (at === -1) {
					selected.push(code);
				} else if (code !== data.defaultLanguage) {
					selected.splice(at, 1); // the default language stays selected
				} else {
					return;
				}
				saveLanguages({ defaultLanguage: data.defaultLanguage, selectedLanguages: selected });
				return;
			}
			var makeDefault = event.target.closest('[data-default]');
			if (makeDefault) {
				saveLanguages({ defaultLanguage: makeDefault.getAttribute('data-default'), selectedLanguages: data.selectedLanguages.slice() });
				return;
			}
			var download = event.target.closest('[data-download]');
			if (download) {
				downloadCsv(download.getAttribute('data-download'));
				return;
			}
			var upload = event.target.closest('[data-upload-btn]');
			if (upload) {
				box.querySelector('[data-upload]').click();
				return;
			}
			if (event.target.closest('[data-edit-sizes]')) {
				if (!editingSizes) {
					before = copy(data.ringSizes);
					editingSizes = true;
					renderLanguage();
					var area = box.querySelector('[data-sizes]');
					area.focus();
					area.setSelectionRange(area.value.length, area.value.length);
					return;
				}
				readSizes();
				editingSizes = false;
				if ((data.ringSizes.sizesByRegion[data.ringSizes.region] || []).length === 0) {
					data.ringSizes = before;
					renderLanguage();
					return;
				}
				if (same(before, data.ringSizes)) {
					renderLanguage();
				} else {
					saveSizes(before);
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
				var previous = copy(data.ringSizes);
				readSizes();
				editingSizes = false;
				data.ringSizes.region = event.target.value;
				saveSizes(previous);
			}
		});

		box.addEventListener('input', function (event) {
			if (event.target.matches('[data-sizes]')) {
				readSizes();
				renderPreview();
			}
		});
	}

	/* ---------- Theme ---------- */

	function colorControl(key, label, value, hint) {
		var id = 'kijs-ova-' + key.replace('.', '-');
		return el('div', { class: 'kijs-ova-color' }, [
			el('label', { class: 'kijs-ova-label', for: id, text: label }),
			el('span', { class: 'kijs-ova-color-control' }, [
				el('input', { type: 'color', value: (hex(value) || '#262626').toLowerCase(), 'data-color': key, 'aria-label': label + ' picker', tabindex: '-1' }),
				el('input', { type: 'text', id: id, value: hex(value) || value || '', maxlength: '7', 'data-color-text': key, spellcheck: 'false' })
			]),
			hint ? el('small', { text: hint }) : null
		]);
	}

	function colorsDirty() {
		return !same(colors, data.colors);
	}

	function updateThemeState() {
		var box = panel('theme');
		var preset = presetOf(colors);
		box.querySelectorAll('[data-preset]').forEach(function (b) {
			var on = !!preset && b.getAttribute('data-preset') === preset[0];
			b.classList.toggle('is-on', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		box.querySelector('[data-kijs-ova-badge]').textContent = preset ? preset[0] : t.custom;
		box.querySelector('[data-kijs-ova-tune-note]').textContent = preset
			? 'Editing a color switches the palette to Custom.'
			: 'Custom palette. These colors are not a saved preset.';
		var valid = COLORS.every(function (c) { return hex(colors[c[0]]); });
		var apply = box.querySelector('[data-kijs-ova-apply]');
		apply.hidden = !colorsDirty();
		apply.disabled = !!busy.theme || !valid;
		box.querySelector('[data-reset="theme"]').disabled = !colorsDirty();
	}

	function renderTheme() {
		var box = panel('theme');
		var keepNotice = box.querySelector('[data-kijs-ova-notice]');
		box.textContent = '';

		var grid = el('div', { class: 'kijs-ova-presets' });
		config.presets.forEach(function (p) {
			grid.appendChild(el('button', { type: 'button', class: 'kijs-ova-preset', 'aria-pressed': 'false', 'data-preset': p[0] }, [
				el('span', { class: 'kijs-ova-swatches', 'aria-hidden': 'true' }, [2, 3, 4].map(function (i) {
					return el('i', { style: 'background:' + p[i] });
				})),
				el('span', { class: 'kijs-ova-preset-copy' }, [el('strong', { text: p[0] }), el('small', { text: p[1] })])
			]));
		});

		var switches = el('div', { class: 'kijs-ova-viewer-grid' });
		Object.keys(config.viewer).forEach(function (key) {
			var on = data.viewer[key] !== false;
			var label = config.viewer[key];
			switches.appendChild(el('div', { class: 'kijs-ova-viewer-row' }, [
				el('span', { text: label }),
				el('button', {
					type: 'button',
					role: 'switch',
					class: 'kijs-fp-toggle' + (on ? ' is-on' : ''),
					'aria-checked': on ? 'true' : 'false',
					'aria-label': sprintf(on ? t.disable : t.enable, label),
					disabled: !!busy['viewer.' + key],
					'data-viewer': key
				})
			]));
		});

		box.appendChild(el('div', { class: 'kijs-ova-head' }, [
			el('div', {}, [el('strong', { class: 'kijs-ova-title', text: 'Theme presets' }), el('p', { class: 'kijs-ova-desc', text: 'Preview a palette, then apply it.' })]),
			el('span', { class: 'kijs-ova-badge', 'data-kijs-ova-badge': '' })
		]));
		box.appendChild(grid);
		box.appendChild(el('div', { class: 'kijs-ova-section' }, [
			el('strong', { class: 'kijs-ova-title', text: 'Fine-tune colors' }),
			el('p', { class: 'kijs-ova-desc', 'data-kijs-ova-tune-note': '' }),
			el('div', { class: 'kijs-ova-tune-actions' }, [
				el('button', { type: 'button', class: 'kijs-ova-match', 'data-match': 'theme', disabled: !!busy.match }, [icon('ri-refresh-line'), ' ' + (busy.match ? t.matching : 'Match my theme')]),
				el('button', { type: 'button', class: 'kijs-ova-reset', 'data-reset': 'theme' }, ['Reset'])
			]),
			el('div', { class: 'kijs-ova-color-grid' }, COLORS.map(function (c) {
				return colorControl(c[0], c[1], colors[c[0]], c[2]);
			}))
		]));
		box.appendChild(el('div', { class: 'kijs-ova-section' }, [
			el('strong', { class: 'kijs-ova-title', text: 'Viewer buttons' }),
			el('p', { class: 'kijs-ova-desc', text: 'Applies to both Ring and Jewelry pages. Audio plays a short sound when shoppers change an option.' }),
			switches
		]));
		box.appendChild(el('p', { class: 'kijs-ova-hint', text: 'Palettes update buttons, borders, and selected options in the preview. Nothing is saved yet.' }));
		box.appendChild(keepNotice || noticeLine());
		box.appendChild(el('div', { class: 'kijs-ova-panel-foot' }, [
			advancedLink(),
			el('button', { type: 'button', class: 'kijs-btn', 'data-kijs-ova-apply': '' }, [busy.theme ? t.applying : 'Apply theme'])
		]));
		updateThemeState();
	}

	function applyTheme() {
		var preset = presetOf(colors);
		var value = copy(colors);
		value.exactColors = true;
		busy.theme = true;
		renderTheme();
		post('kijs_ap_save', { changes: JSON.stringify({ general: value }) }).then(function () {
			data.colors = copy(colors);
			notice('theme', sprintf(t.applied, preset ? preset[0] : t.customTheme), 'success');
		}).catch(function (error) {
			notice('theme', t.saveFailed + ' ' + error.message, 'error');
		}).then(function () {
			busy.theme = false;
			renderTheme();
		});
	}

	function saveViewer(key, enabled) {
		busy['viewer.' + key] = true;
		data.viewer[key] = enabled; // the preview follows at once
		renderTheme();
		renderPreview();
		post('kijs_ap_viewer', { key: key, enabled: enabled ? '1' : '0' }).catch(function (error) {
			data.viewer[key] = !enabled;
			notice('theme', t.saveFailed + ' ' + error.message, 'error');
		}).then(function () {
			busy['viewer.' + key] = false;
			renderTheme();
			renderPreview();
		});
	}

	/* Match my theme: colors (Theme) or fonts (Typography) of the active WordPress theme. */
	function matchTheme(kind) {
		busy.match = true;
		renderTheme();
		renderTypography();
		post('kijs_ap_sync').then(function (theme) {
			if (kind === 'theme') {
				if (!theme.colors) {
					notice('theme', sprintf(t.noThemeColors, theme.theme || ''), 'info');
					return;
				}
				colors = copy(theme.colors);
				notice('theme', t.colorsMatched, 'success');
			} else {
				if (!theme.fonts) {
					notice('typography', sprintf(t.noThemeFonts, theme.theme || ''), 'info');
					return;
				}
				typography.heading.fontFamily = theme.fonts.heading;
				['body', 'button', 'links'].forEach(function (card) { typography[card].fontFamily = theme.fonts.body; });
				notice('typography', t.typeMatched, 'success');
			}
		}).catch(function (error) {
			notice(kind, t.saveFailed + ' ' + error.message, 'error');
		}).then(function () {
			busy.match = false;
			renderTheme();
			renderTypography();
			renderPreview();
		});
	}

	function bindColors(box, write) {
		box.addEventListener('input', function (event) {
			var target = event.target;
			var key = target.getAttribute('data-color') || target.getAttribute('data-color-text');
			if (!key) {
				return;
			}
			var value = hex(target.value);
			var control = target.closest('.kijs-ova-color-control');
			control.classList.toggle('is-invalid', !value);
			if (target.hasAttribute('data-color-text')) {
				write(key, value || target.value);
			}
			if (!value) {
				return;
			}
			var pair = control.querySelector(target.hasAttribute('data-color') ? '[data-color-text]' : '[data-color]');
			pair.value = target.hasAttribute('data-color') ? value : value.toLowerCase();
			write(key, value);
		});
	}

	function bindTheme() {
		var box = panel('theme');
		box.addEventListener('click', function (event) {
			var preset = event.target.closest('[data-preset]');
			if (preset) {
				var p = config.presets.filter(function (x) { return x[0] === preset.getAttribute('data-preset'); })[0];
				colors = { primaryColor: p[2], secondaryColor: p[3], hoverSecondaryColor: p[4] };
				renderTheme();
				renderPreview();
				return;
			}
			var toggle = event.target.closest('[data-viewer]');
			if (toggle) {
				saveViewer(toggle.getAttribute('data-viewer'), toggle.getAttribute('aria-checked') !== 'true');
				return;
			}
			if (event.target.closest('[data-match="theme"]')) {
				matchTheme('theme');
				return;
			}
			if (event.target.closest('[data-reset="theme"]')) {
				colors = copy(data.colors);
				notice('theme', '', '');
				renderTheme();
				renderPreview();
				return;
			}
			if (event.target.closest('[data-kijs-ova-apply]')) {
				applyTheme();
			}
		});
		bindColors(box, function (key, value) {
			colors[key] = value;
			updateThemeState();
			renderPreview();
		});
	}

	/* ---------- Typography ---------- */

	function typographyDirty() {
		return !same(typography, data.typography);
	}

	function updateTypeState() {
		var box = panel('typography');
		var save = box.querySelector('[data-kijs-ova-save-type]');
		save.disabled = !!busy.typography || !typographyDirty();
		box.querySelector('[data-reset="typography"]').disabled = !typographyDirty();
	}

	function renderTypography() {
		var box = panel('typography');
		var keepNotice = box.querySelector('[data-kijs-ova-notice]');
		var focused = document.activeElement && box.contains(document.activeElement) ? document.activeElement.id : '';
		box.textContent = '';

		box.appendChild(el('strong', { class: 'kijs-ova-title', text: 'Typography' }));
		box.appendChild(el('p', { class: 'kijs-ova-desc', text: 'Heading, body, button, and link styles update the preview immediately.' }));

		Object.keys(CARDS).forEach(function (card) {
			var values = typography[card] || {};
			var fields = el('div', { class: 'kijs-ova-type-fields' });
			Object.keys(config.fields[card]).forEach(function (field) {
				var kind = config.fields[card][field];
				var label = FIELD_LABELS[field];
				var id = 'kijs-ova-' + card + '-' + field;
				var control;
				if (kind === 'color') {
					fields.appendChild(colorControl(card + '.' + field, label, values[field] || '#262626'));
					return;
				}
				if (kind === 'weight' || kind === 'underline') {
					control = el('select', { id: id, class: 'kijs-ova-select', 'data-type': card + '.' + field });
					var options = kind === 'weight' ? config.weights : config.underlines.reduce(function (o, u) { o[u] = u; return o; }, {});
					Object.keys(options).forEach(function (value) {
						var option = el('option', { value: value, text: options[value] });
						option.selected = String(values[field]) === value;
						control.appendChild(option);
					});
				} else if (kind === 'font') {
					control = el('input', { id: id, type: 'text', class: 'kijs-ova-input', list: 'kijs-ova-fonts', value: values[field] || 'Arial', 'data-type': card + '.' + field, autocomplete: 'off' });
				} else {
					var unit = /fontSize/.test(field) ? 'px' : (field === 'letterSpacing' ? '%' : '');
					control = el('span', { class: 'kijs-ova-unit' + (unit ? '' : ' no-unit') }, [
						el('input', { id: id, type: 'number', step: field === 'lineHeight' ? '0.05' : '1', min: field === 'letterSpacing' ? '-100' : '0', value: values[field], 'data-type': card + '.' + field }),
						unit ? el('span', { text: unit }) : null
					]);
				}
				fields.appendChild(el('div', { class: 'kijs-ova-field' }, [el('label', { class: 'kijs-ova-label', for: id, text: label }), control]));
			});
			box.appendChild(el('div', { class: 'kijs-ova-type-card' }, [
				el('span', { class: 'kijs-ova-type-title', text: CARDS[card][0] }),
				el('small', { text: CARDS[card][1] }),
				fields
			]));
		});

		var fonts = document.getElementById('kijs-ova-fonts');
		if (!fonts) {
			document.body.appendChild(el('datalist', { id: 'kijs-ova-fonts' }, config.systemFonts.map(function (f) { return el('option', { value: f }); })));
		}

		box.appendChild(el('div', { class: 'kijs-ova-tune-actions' }, [
			el('button', { type: 'button', class: 'kijs-ova-match', 'data-match': 'typography', disabled: !!busy.match }, [icon('ri-refresh-line'), ' ' + (busy.match ? t.matching : 'Match my theme')]),
			el('button', { type: 'button', class: 'kijs-ova-reset', 'data-reset': 'typography' }, ['Reset'])
		]));
		box.appendChild(keepNotice || noticeLine());
		box.appendChild(el('div', { class: 'kijs-ova-panel-foot' }, [
			advancedLink(),
			el('button', { type: 'button', class: 'kijs-btn', 'data-kijs-ova-save-type': '' }, [busy.typography ? t.saving : 'Save typography'])
		]));
		updateTypeState();
		if (focused && document.getElementById(focused)) {
			document.getElementById(focused).focus();
		}
		loadFonts();
	}

	/* The full font list (system fonts + Google Fonts), loaded once into the datalist. */
	function loadFonts() {
		if (fontsLoaded) {
			return;
		}
		fontsLoaded = true;
		post('kijs_ap_fonts').then(function (result) {
			var dl = document.getElementById('kijs-ova-fonts');
			dl.textContent = '';
			result.fonts.forEach(function (f) { dl.appendChild(el('option', { value: f })); });
		}).catch(function () { fontsLoaded = false; });
	}

	function saveTypography() {
		var bad = Object.keys(CARDS).some(function (card) {
			return Object.keys(config.fields[card]).some(function (field) {
				return config.fields[card][field] === 'color' && !hex(typography[card][field]);
			});
		});
		if (bad) {
			notice('typography', t.badColor, 'error');
			return;
		}
		busy.typography = true;
		updateTypeState();
		panel('typography').querySelector('[data-kijs-ova-save-type]').textContent = t.saving;
		post('kijs_ap_save', { changes: JSON.stringify({ typography: typography }) }).then(function () {
			data.typography = copy(typography);
			notice('typography', t.typeSaved, 'success');
		}).catch(function (error) {
			notice('typography', t.saveFailed + ' ' + error.message, 'error');
		}).then(function () {
			busy.typography = false;
			renderTypography();
		});
	}

	function bindTypography() {
		var box = panel('typography');
		var write = function (path, value) {
			var parts = path.split('.');
			typography[parts[0]][parts[1]] = value;
			updateTypeState();
			renderPreview();
		};
		box.addEventListener('input', function (event) {
			var path = event.target.getAttribute('data-type');
			if (path) {
				write(path, event.target.value);
			}
		});
		box.addEventListener('change', function (event) {
			var path = event.target.getAttribute('data-type');
			if (path) {
				write(path, event.target.value);
			}
		});
		bindColors(box, write);
		box.addEventListener('click', function (event) {
			if (event.target.closest('[data-match="typography"]')) {
				matchTheme('typography');
			} else if (event.target.closest('[data-reset="typography"]')) {
				typography = copy(data.typography);
				notice('typography', '', '');
				renderTypography();
				renderPreview();
			} else if (event.target.closest('[data-kijs-ova-save-type]')) {
				saveTypography();
			}
		});
	}

	/* ---------- tabs, Done, load ---------- */

	function showTab(name, focus) {
		tab = name;
		root.querySelectorAll('[data-kijs-ova-tab]').forEach(function (button) {
			var on = button.getAttribute('data-kijs-ova-tab') === name;
			button.classList.toggle('is-on', on);
			button.setAttribute('aria-selected', on ? 'true' : 'false');
			button.tabIndex = on ? 0 : -1;
			if (on && focus) {
				button.focus();
			}
		});
		root.querySelectorAll('[data-kijs-ova-panel]').forEach(function (p) {
			p.hidden = p.getAttribute('data-kijs-ova-panel') !== name;
		});
	}

	function bindTabs() {
		var buttons = Array.prototype.slice.call(root.querySelectorAll('[data-kijs-ova-tab]'));
		buttons.forEach(function (button, i) {
			button.addEventListener('click', function () {
				showTab(button.getAttribute('data-kijs-ova-tab'));
			});
			button.addEventListener('keydown', function (event) {
				var next = event.key === 'ArrowRight' ? i + 1 : (event.key === 'ArrowLeft' ? i - 1 : null);
				if (next !== null) {
					event.preventDefault();
					showTab(buttons[(next + buttons.length) % buttons.length].getAttribute('data-kijs-ova-tab'), true);
				}
			});
		});
	}

	function bindDone() {
		step.addEventListener('click', function (event) {
			var done = event.target.closest('[data-kijs-ova-done]');
			if (!done || busy.done) {
				return;
			}
			busy.done = true;
			step.querySelectorAll('[data-kijs-ova-done]').forEach(function (b) { b.disabled = true; });
			post('kijs_ap_step_done').then(function () {
				if (wizard) {
					wizard.dispatchEvent(new CustomEvent('kijs:step-done', { detail: { key: 'appearance' } }));
				}
			}).catch(function (error) {
				notice(tab, t.saveFailed + ' ' + error.message, 'error');
			}).then(function () {
				busy.done = false;
				step.querySelectorAll('[data-kijs-ova-done]').forEach(function (b) { b.disabled = false; });
			});
		});
	}

	function load() {
		var state = root.querySelector('[data-kijs-ova-state]');
		var layout = root.querySelector('[data-kijs-ova-layout]');
		state.hidden = false;
		state.innerHTML = '';
		state.appendChild(el('span', { class: 'kijs-fp-dots', 'aria-hidden': 'true' }, [el('span'), el('span'), el('span')]));
		state.appendChild(el('p', { text: t.loading }));

		Promise.all([post('kijs_ap_load'), loadStrings().catch(function () { return null; })]).then(function (results) {
			var loaded = results[0];
			data = {
				colors: loaded.colors,
				typography: loaded.typography,
				viewer: loaded.viewer || {},
				ringSizes: loaded.ringSizes,
				defaultLanguage: loaded.defaultLanguage,
				selectedLanguages: loaded.selectedLanguages,
				uploads: loaded.uploads || []
			};
			colors = copy(data.colors);
			typography = copy(data.typography);
			renderLanguage();
			renderTheme();
			renderTypography();
			renderPreview();
			state.hidden = true;
			layout.hidden = false;
		}).catch(function (error) {
			state.textContent = '';
			state.appendChild(el('p', { text: t.loadFailed + ' ' + error.message }));
			var retry = el('button', { type: 'button', class: 'kijs-btn kijs-btn-outline' }, [t.retry]);
			retry.addEventListener('click', load);
			state.appendChild(retry);
		});
	}

	bindTabs();
	bindLanguage();
	bindTheme();
	bindTypography();
	bindDone();
	load();

	window.addEventListener('beforeunload', function (event) {
		if (data && (colorsDirty() || typographyDirty())) {
			event.preventDefault();
			event.returnValue = '';
		}
	});
}());
