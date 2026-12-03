/** Theme-owned controls only; hiding a control never clears or disables its value. */
(() => {
	'use strict';
	const modeId = '_customize-input-githeme_header_mode';
	const update = () => {
		const mode = document.getElementById(modeId);
		if (!mode) return;
		['githeme_sticky_mobile', 'githeme_compact_logo', 'githeme_compact_logo_height'].forEach((id) => {
			// These are the stable native container IDs for our registered controls.
			const control = document.getElementById(`customize-control-${id}`);
			if (!control) return;
			const visible = id === 'githeme_sticky_mobile'
				? mode.value === 'sticky' || mode.value === 'compact'
				: mode.value === 'compact';
			control.hidden = !visible;
			control.style.display = visible ? '' : 'none';
		});
	};
	// Delegation also supports controls inserted later by older Customizers.
	document.addEventListener('change', (event) => {
		if (event.target.id === modeId) update();
	});
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', update);
	else update();
})();
