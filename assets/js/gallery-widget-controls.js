/** Keep conditional widget fields in the form so their values are submitted. */
(() => {
	'use strict';

	const selector = '[data-githeme-gallery-widget-form]';

	function update(form) {
		const mode = form.querySelector('[data-gallery-mode]');
		const lightbox = form.querySelector('[data-gallery-lightbox]');
		const manualFields = form.querySelector('[data-gallery-manual]');
		const categoryFields = form.querySelector('[data-gallery-category]');
		const nameField = form.querySelector('[data-gallery-name]');
		if (!mode || !lightbox || !manualFields || !categoryFields || !nameField) return;
		manualFields.hidden = mode.value === 'category';
		categoryFields.hidden = !manualFields.hidden;
		nameField.hidden = !lightbox.checked;
	}

	function initialize() {
		document.querySelectorAll(selector).forEach(update);
		// Widgets and the Customizer can replace or clone a form after startup.
		const observer = new MutationObserver((records) => {
			for (const { addedNodes } of records) {
				for (const node of addedNodes) {
					if (!(node instanceof Element)) continue;
					const form = node.closest(selector);
					if (form) update(form);
					else node.querySelectorAll(selector).forEach(update);
				}
			}
		});
		observer.observe(document.body, { childList: true, subtree: true });
	}

	document.addEventListener('change', (event) => {
		if (!(event.target instanceof Element) || !event.target.matches('[data-gallery-mode], [data-gallery-lightbox]')) return;
		const form = event.target.closest(selector);
		if (form) update(form);
	});
	window.addEventListener('pageshow', () => document.querySelectorAll(selector).forEach(update));
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
	else initialize();
})();
