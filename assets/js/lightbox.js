/** A single, delegated image viewer for all opt-in gallery instances. */
(() => {
	'use strict';

	const labels = window.githemeLightboxLabels;
	if (!window.HTMLDialogElement?.prototype.showModal || !labels) return;
	const groupSelector = '[data-githeme-lightbox]';
	let viewer, opener, entries, index;

	function createViewer() {
		const dialog = document.createElement('dialog');
		dialog.className = 'githeme-lightbox';
		dialog.setAttribute('aria-label', labels.dialog);
		dialog.innerHTML = `
			<div class="githeme-lightbox__toolbar">
				<button type="button" data-action="previous"></button>
				<span role="status" aria-atomic="true"></span>
				<button type="button" data-action="next"></button>
				<button type="button" data-action="close" autofocus></button>
			</div>
			<div class="githeme-lightbox__stage">
				<img class="githeme-lightbox__image" decoding="async" alt="">
			</div>
			<div class="githeme-lightbox__content" tabindex="0"></div>`;
		const previous = dialog.querySelector('[data-action="previous"]');
		const next = dialog.querySelector('[data-action="next"]');
		const close = dialog.querySelector('[data-action="close"]');
		const status = dialog.querySelector('[role="status"]');
		const image = dialog.querySelector('img');
		const content = dialog.querySelector('.githeme-lightbox__content');

		for (const [button, symbol] of [[previous, '‹'], [next, '›'], [close, '×']]) {
			button.setAttribute('aria-label', labels[button.dataset.action]);
			button.textContent = symbol;
		}
		previous.addEventListener('click', () => move(-1));
		next.addEventListener('click', () => move(1));
		close.addEventListener('click', () => dialog.close());
		dialog.addEventListener('keydown', (event) => {
			// Leave Escape to the native dialog, without invoking page shortcuts.
			if (event.key === 'Escape') {
				event.stopPropagation();
				return;
			}
			if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey
				|| content.contains(event.target) || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
			event.preventDefault();
			const forward = dialog.matches(':dir(rtl)') ? 'ArrowLeft' : 'ArrowRight';
			move(event.key === forward ? 1 : -1);
		});
		const outside = (event) => {
			if (event.target !== dialog) return false;
			const bounds = dialog.getBoundingClientRect();
			return event.clientX < bounds.left || event.clientX >= bounds.right
				|| event.clientY < bounds.top || event.clientY >= bounds.bottom;
		};
		let backdropPress = false;
		dialog.addEventListener('pointerdown', (event) => { backdropPress = outside(event); });
		dialog.addEventListener('click', (event) => {
			if (backdropPress && outside(event)) dialog.close();
			backdropPress = false;
		});
		dialog.addEventListener('close', () => {
			if (dialog.open) return;
			image.removeAttribute('src');
			content.replaceChildren();
			(opener?.isConnected ? opener : document.getElementById('main-content'))?.focus({ preventScroll: true });
			opener = entries = null;
		});
		document.body.append(dialog);
		return { dialog, previous, next, status, image, content };
	}

	function show() {
		const { link, thumbnail, template } = entries[index];
		viewer.image.alt = thumbnail.alt;
		viewer.image.src = link.href;
		viewer.content.replaceChildren(template.content.cloneNode(true));
		viewer.content.scrollTop = 0;
		viewer.previous.hidden = viewer.next.hidden = entries.length === 1;
		viewer.previous.setAttribute('aria-disabled', String(index === 0));
		viewer.next.setAttribute('aria-disabled', String(index === entries.length - 1));
		const numbers = [index + 1, entries.length].map(value => value.toLocaleString(document.documentElement.lang || undefined));
		viewer.status.textContent = labels.position.replace(/%([12])\$s/g, (_, n) => numbers[n - 1]);
	}

	function move(offset) {
		const next = index + offset;
		if (entries && next >= 0 && next < entries.length) {
			index = next;
			show();
		}
	}

	document.addEventListener('click', (event) => {
		if (event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey
			|| !(event.target instanceof Element)) return;
		const link = event.target.closest('a[href]');
		const group = link?.closest(groupSelector);
		if (!group || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

		const templates = new Map([...group.querySelectorAll(':scope > template[data-githeme-lightbox-file]')]
			.map(template => [template.dataset.githemeLightboxFile, template]));
		if (!templates.has(link.getAttribute('href'))) return;
		const candidates = [...group.querySelectorAll('a[href]')].flatMap(candidate => {
			const thumbnail = candidate.querySelector('img');
			const template = templates.get(candidate.getAttribute('href'));
			return template && thumbnail && !candidate.hasAttribute('download')
				&& (!candidate.target || candidate.target === '_self') && candidate.closest(groupSelector) === group
				? [{ link: candidate, thumbnail, template }] : [];
		});
		const selected = candidates.findIndex(entry => entry.link === link);
		if (selected < 0) return;

		viewer ??= createViewer();
		if (viewer.dialog.open) return;
		event.preventDefault();
		opener = link;
		entries = candidates;
		index = selected;
		viewer.dialog.dir = getComputedStyle(group).direction;
		show();
		viewer.dialog.showModal();
	});
})();
