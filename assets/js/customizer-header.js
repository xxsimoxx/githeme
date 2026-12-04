/** Theme-owned controls only; hiding a control never clears or disables its value. */
(() => {
	'use strict';
	const modeId = '_customize-input-githeme_header_mode';
	const controlIds = ['githeme_sticky_mobile', 'githeme_compact_logo', 'githeme_compact_logo_height'];
	const update = () => {
		const mode = document.getElementById(modeId);
		if (!mode) return false;
		let complete = true;
		for (const id of controlIds) {
			// These are the stable native container IDs for our registered controls.
			const control = document.getElementById(`customize-control-${id}`);
			if (!control) {
				complete = false;
				continue;
			}
			const visible = id === 'githeme_sticky_mobile'
				? mode.value === 'sticky' || mode.value === 'compact'
				: mode.value === 'compact';
			control.hidden = !visible;
			control.style.display = visible ? '' : 'none';
		}
		return complete;
	};
	const initialize = () => {
		if (update()) return;
		// Some Customizers embed controls after DOMContentLoaded, without a change event.
		const observer = new MutationObserver(() => {
			if (update()) observer.disconnect();
		});
		observer.observe(document.body, { childList: true, subtree: true });
	};
	// Delegation also supports controls inserted later by older Customizers.
	document.addEventListener('change', (event) => {
		if (event.target.id === modeId) update();
	});
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
	else initialize();
})();
