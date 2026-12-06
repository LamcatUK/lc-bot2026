/**
 * Links to other websites open in a new tab and say so to screen readers.
 * Links within this site, mail and phone links, and anything already marked
 * with a target are left alone.
 */
export function initExternalLinks() {
	document.querySelectorAll('main a[href^="http"], #footer a[href^="http"]').forEach((link) => {
		if (link.target || link.hostname === window.location.hostname) return;
		link.target = '_blank';
		link.rel = [...new Set([...link.rel.split(' ').filter(Boolean), 'noopener', 'noreferrer'])].join(' ');
		if (!link.querySelector('.visually-hidden') && !/opens in a new tab/i.test(link.getAttribute('aria-label') || '')) {
			const note = document.createElement('span');
			note.className = 'visually-hidden';
			note.textContent = ' (opens in a new tab)';
			link.append(note);
		}
	});
}
