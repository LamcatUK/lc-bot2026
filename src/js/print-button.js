/**
 * "Print this walk" buttons. They are rendered hidden, because printing needs
 * JavaScript; this shows them and wires them to the browser's print dialogue.
 */
export function initPrintButtons() {
	document.querySelectorAll('[data-print]').forEach((button) => {
		button.hidden = false;
		button.addEventListener('click', () => window.print());
	});
}
