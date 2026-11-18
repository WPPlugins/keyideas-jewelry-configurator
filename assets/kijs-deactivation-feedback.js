/**
 * Deactivation feedback form on the Plugins screen (as in the Keyideas Jewelry Customizer plugin).
 *
 * Opens the feedback dialog instead of following this plugin's "Deactivate" link, and renders
 * the Keyideas forms service's <central-form> in it. The link is followed once the feedback has
 * been submitted, or when "Skip & deactivate" is clicked. Config: window.KIJS_DEACTIVATION (KIJS_Deactivation_Feedback).
 */
(() => {
	const config = window.KIJS_DEACTIVATION;
	const dialog = document.getElementById('kijs-deactivation-dialog');
	const container = document.getElementById('kijs-deactivation-form');
	const status = document.getElementById('kijs-deactivation-status');

	if (!config || !dialog || typeof dialog.showModal !== 'function') {
		return;
	}

	let deactivateUrl = '';
	let form = null;
	let loaderPromise = null;
	let completed = false;

	// SUCCESS CALLBACK
	// Runs after the feedback submission succeeds.
	// Return false to prevent automatic deactivation.
	async function onSuccess(detail, element) {
		// Available submitted values:
		// detail.formData.reason
		// detail.formData.email
		// detail.formData.other_reason
		//
		// Server result: detail.result
		//
		// Add your custom success behavior here.

		return true;
	}

	// FAILURE CALLBACK
	// Runs if loading or submission fails.
	function onFailure(error, element) {
		status.textContent = error.message || config.i18n.submitFailed;

		// Add your custom failure behavior here.
		// error.code and error.message may be available.
	}

	// Flag the dialog while the form shows its submit button, so the stylesheet can put
	// "Skip" on the same row (the button is inside the form's shadow root)
	function watchSubmitButton(element) {
		const root = element.shadowRoot;

		if (!root) {
			return;
		}

		const sync = () => {
			dialog.classList.toggle(
				'kijs-has-submit',
				element.isConnected && Boolean(root.querySelector('[part~="button-primary"]'))
			);
		};

		new MutationObserver(sync).observe(root, { childList: true, subtree: true });
		sync();
	}

	// Tighter reason rows, as in the reference design, and long reasons wrap on small screens
	// (the form sizes each row to its text, `width: max-content`, which overflows on phones).
	// The option rows expose no ::part() or CSS variable, so these rules are added to the
	// form's (open) shadow root.
	function compactReasons(element) {
		const root = element.shadowRoot;

		if (!root || !('adoptedStyleSheets' in root)) {
			return;
		}

		const sheet = new CSSStyleSheet();
		sheet.replaceSync('.cf-field, .cf-options { grid-template-columns: minmax(0, 1fr); } ' +
			'.cf-options { gap: 10px; } .cf-option { gap: 13px; min-height: 19px; max-width: 100%; }');
		root.adoptedStyleSheets = [...root.adoptedStyleSheets, sheet];
	}

	function deactivate() {
		if (deactivateUrl) {
			// Preserve WordPress's original deactivation URL and nonce.
			window.location.assign(deactivateUrl);
		}
	}

	function ensureRuntime() {
		if (customElements.get('central-form')) {
			return Promise.resolve();
		}

		if (!loaderPromise) {
			loaderPromise = new Promise((resolve, reject) => {
				const script = document.createElement('script');

				script.type = 'module';
				script.src = config.loaderUrl;

				// Same loader as the Contact Us page (KIJS_FORMS_LOADER_URL).
				// The loader registers <central-form> asynchronously, after its own load event
				script.onload = () => {
					const timer = setTimeout(() => {
						script.remove();
						reject(new Error(config.i18n.initFailed));
					}, 10000);

					customElements.whenDefined('central-form').then(() => {
						clearTimeout(timer);
						resolve();
					});
				};

				script.onerror = () => {
					script.remove();
					reject(new Error(config.i18n.loadFailed));
				};

				document.head.appendChild(script);
			}).catch(error => {
				loaderPromise = null;
				throw error;
			});
		}

		return loaderPromise;
	}

	async function openFeedback(url) {
		deactivateUrl = url;
		status.textContent = '';
		dialog.showModal();

		// Preserve an unfinished submission when reopening the modal.
		if (form && !completed) {
			return;
		}

		status.textContent = config.i18n.loading;

		try {
			await ensureRuntime();
		} catch (error) {
			onFailure(error, null);
			return;
		}

		if (!dialog.open) {
			return;
		}

		status.textContent = '';
		completed = false;

		form = document.createElement('central-form');

		form.setAttribute('app-key', config.appKey);
		form.setAttribute('form-key', config.formKey);
		form.setAttribute('theme', 'light');
		form.setAttribute('store-url', config.storeUrl);
		form.setAttribute('field-config', JSON.stringify(config.fields));

		form.setAttribute('hide-heading', '');
		form.setAttribute('hide-subheading', '');
		form.setAttribute('hide-step-label', '');
		form.setAttribute('hide-step-heading', '');

		form.setAttribute('success-message', config.i18n.success);

		// Register listeners before mounting to catch load errors.
		form.addEventListener('central-form-success', async event => {
			completed = true;
			status.textContent = '';

			try {
				const shouldDeactivate = await onSuccess(event.detail, event.currentTarget);

				if (shouldDeactivate !== false && dialog.open) {
					deactivate();
				}
			} catch (error) {
				onFailure({
					code: 'HOST_CALLBACK_FAILED',
					message: config.i18n.callbackFailed
				}, form);
			}
		});

		form.addEventListener('central-form-error', event => {
			onFailure(event.detail.error || {}, event.currentTarget);
		});

		container.replaceChildren(form);
		watchSubmitButton(form);
		compactReasons(form);
	}

	// This plugin's Deactivate link (the row is identified by its plugin basename)
	document.addEventListener('click', event => {
		if (!(event.target instanceof Element)) {
			return;
		}

		const link = event.target.closest('a');

		if (!link) {
			return;
		}

		const row = link.closest('tr[data-plugin]');

		if (!row || row.dataset.plugin !== config.plugin) {
			return;
		}

		const url = new URL(link.href, window.location.href);

		if (
			url.origin !== window.location.origin ||
			url.searchParams.get('action') !== 'deactivate' ||
			url.searchParams.get('plugin') !== config.plugin
		) {
			return;
		}

		event.preventDefault();

		if (!dialog.open) {
			void openFeedback(link.href);
		}
	});

	document.getElementById('kijs-deactivation-cancel')
		.addEventListener('click', () => dialog.close());

	document.getElementById('kijs-deactivation-skip')
		.addEventListener('click', deactivate);
})();
