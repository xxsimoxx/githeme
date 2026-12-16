/** Use the native bindings of the existing controls to update the changeset. */
(() => {
	'use strict';

	document.addEventListener('click', (event) => {
		const panel = event.target.closest('[data-githeme-presets]');
		if (!panel) return;

		const apply = panel.querySelector('[data-githeme-apply-preset]');
		const status = panel.querySelector('[data-githeme-preset-status]');
		const choice = event.target.closest('[data-githeme-preset]');
		if (choice) {
			const previous = panel.querySelector('[aria-pressed="true"]');
			previous?.setAttribute('aria-pressed', 'false');
			previous?.classList.remove('button-primary');
			choice.setAttribute('aria-pressed', 'true');
			choice.classList.add('button-primary');
			apply.disabled = false;
			status.textContent = '';
			return;
		}
		if (event.target.closest('[data-githeme-apply-preset]') !== apply) return;

		const selected = panel.querySelector('[aria-pressed="true"]');
		if (!selected) return;

		const fields = Object.entries(JSON.parse(selected.dataset.githemePreset)).map(([id, value]) => ({
			input: document.querySelector(`[data-customize-setting-link="${id}"]`),
			value,
		}));
		if (fields.some(({input}) => !input || input.disabled)) {
			status.textContent = status.dataset.unavailable;
			return;
		}

		// Update the whole form before notifying listeners, including contrast advice.
		const changed = fields.filter(({input, value}) => {
			if (input.type === 'checkbox') {
				if (input.checked === value) return false;
				input.checked = value;
			} else {
				if (input.value === String(value)) return false;
				input.value = value;
			}
			return true;
		});
		for (const {input} of changed) {
			if (input.hasAttribute('data-githeme-color')) {
				input.dispatchEvent(new Event('input', {bubbles: true}));
			}
			input.dispatchEvent(new Event('change', {bubbles: true}));
		}
		status.textContent = status.dataset.applied;
	});
})();
