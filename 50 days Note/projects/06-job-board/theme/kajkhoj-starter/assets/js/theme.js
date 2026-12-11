/* Kajkhoj Starter — the only script: a mobile menu toggle.
   No dependencies, no build step, and it degrades to a visible menu if it fails. */
(function () {
	'use strict';

	var toggle = document.querySelector('[data-nav-toggle]');
	var nav = document.querySelector('[data-nav]');

	if (!toggle || !nav) {
		return;
	}

	toggle.addEventListener('click', function () {
		var open = nav.classList.toggle('is-open');
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
}());
