/**
 * Basha: the mobile nav, and nothing else. All the filtering, sorting and
 * calculating happens in PHP on the server, so this file is optional.
 */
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

		if (open) {
			var first = nav.querySelector('a');

			if (first) {
				first.focus();
			}
		}
	});

	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape' || !nav.classList.contains('is-open')) {
			return;
		}

		nav.classList.remove('is-open');
		toggle.setAttribute('aria-expanded', 'false');
		toggle.focus();
	});
})();
