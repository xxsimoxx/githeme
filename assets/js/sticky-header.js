/** Optional sticky enhancement; CSS alone supplies the uncontracted fallback. */
(() => {
	'use strict';
	const header = document.querySelector('.githeme-sticky-header');
	const surface = header?.querySelector('.githeme-header-surface');
	if (!surface) return;
	const compactMode = header.classList.contains('githeme-sticky-compact');
	const mobile = matchMedia('(max-width: 48rem)');
	const short = matchMedia('(max-height: 30rem)');
	const image = surface.querySelector('.custom-logo');
	const alternative = window.githemeStickyHeader?.logo;
	const original = image ? Object.fromEntries(['src', 'srcset', 'sizes', 'width', 'height'].map((name) => [name, image.getAttribute(name)])) : null;
	let active = false;
	let pastThreshold = false;
	let reserved = 0;
	let pending = false;
	let measuring = false;
	let lastSize = '';
	const setCompact = (compact) => {
		if (header.classList.contains('is-header-compact') === compact) return;
		header.classList.toggle('is-header-compact', compact);
		if (image && alternative && !image.closest('.githeme-compact-only')) {
			const attributes = compact ? alternative : original;
			Object.entries(attributes).forEach(([name, value]) => {
				if (value) image.setAttribute(name, value);
				else image.removeAttribute(name);
			});
		}
	};
	const obstruction = () => {
		const height = surface.getBoundingClientRect().height;
		header.style.setProperty('--sticky-surface-height', `${height}px`);
		document.documentElement.style.setProperty('--githeme-sticky-obstruction', active ? `${height + parseFloat(getComputedStyle(header).top)}px` : '0px');
	};
	const render = () => {
		// Do not change geometry while a keyboard user is interacting with the header.
		if (!active || !header.contains(document.activeElement)) {
			setCompact(active && compactMode && pastThreshold);
		}
		obstruction();
	};
	const measure = () => {
		if (measuring) return;
		measuring = true;
		setCompact(false);
		header.classList.remove('is-sticky-unavailable');
		reserved = surface.getBoundingClientRect().height;
		active = !short.matches && (!mobile.matches || header.classList.contains('githeme-sticky-mobile')) && reserved < innerHeight * .65;
		header.classList.toggle('is-sticky-unavailable', !active);
		header.style.setProperty('--sticky-reserved-height', `${reserved}px`);
		header.classList.toggle('is-sticky-ready', active && compactMode);
		document.documentElement.classList.toggle('githeme-has-sticky-header', active);
		render();
		measuring = false;
	};
	const schedule = () => {
		if (pending) return;
		pending = true;
		requestAnimationFrame(() => { pending = false; measure(); });
	};
	if (compactMode && 'IntersectionObserver' in window) {
		// Absolute document marker: contraction cannot move its own threshold.
		const marker = document.createElement('span');
		marker.setAttribute('aria-hidden', 'true');
		marker.style.cssText = 'position:absolute;top:96px;left:0;width:1px;height:1px;pointer-events:none;';
		document.body.prepend(marker);
		new IntersectionObserver(([entry]) => {
			pastThreshold = entry.boundingClientRect.bottom < 0;
			render();
		}).observe(marker);
	}
	window.addEventListener('resize', schedule);
	mobile.addEventListener('change', schedule);
	short.addEventListener('change', schedule);
	if ('ResizeObserver' in window) {
		new ResizeObserver(() => {
			const size = `${surface.offsetWidth}:${surface.offsetHeight}`;
			if (size === lastSize) return;
			lastSize = size;
			// A compact size change must not replace the expanded reserved height.
			if (header.classList.contains('is-header-compact')) obstruction();
			else schedule();
		}).observe(surface);
	}
	document.addEventListener('focusin', (event) => {
		if (!active) return;
		if (header.contains(event.target)) { render(); return; }
		requestAnimationFrame(() => {
			render();
			if (!event.target.matches(':focus-visible') || document.activeElement !== event.target) return;
			const top = event.target.getBoundingClientRect().top;
			const edge = surface.getBoundingClientRect().bottom + 8;
			if (top < edge) window.scrollBy({ top: top - edge, behavior: 'instant' });
		});
	});
	header.addEventListener('focusout', () => requestAnimationFrame(render));
	// The surface survives native menu replacement; measure only, never rebind it.
	window.wp?.customize?.selectiveRefresh?.bind('partial-content-rendered', schedule);
	document.fonts?.ready.then(schedule);
	surface.querySelectorAll('img').forEach((img) => img.addEventListener('load', schedule, { once: true }));
	measure();
})();
