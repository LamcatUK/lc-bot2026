import { initNavToggle } from './nav-toggle';
import { initNavDropdowns } from './nav-dropdown';
import { initDialogs } from './dialog';
import { initPostFilters } from './post-filter';
import { initVideoFacades } from './video-facade';
import { initQuoteSliders } from './quote-slider';
import { initCart } from './cart';
import { initSmoothScroll } from './smooth-scroll';
import { initMotion } from './motion';
import { initPrintButtons } from './print-button';
import { initExternalLinks } from './external-links';

document.addEventListener('DOMContentLoaded', () => {
	initNavToggle();
	initNavDropdowns();
	initDialogs();
	initPostFilters();
	initVideoFacades();
	initQuoteSliders();
	initCart();
	initSmoothScroll();
	initMotion();
	initPrintButtons();
	initExternalLinks();
});
