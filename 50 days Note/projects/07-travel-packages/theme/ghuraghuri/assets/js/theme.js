/* Ghuraghuri — a menu toggle, and a live price preview that asks the REST
   endpoint for the same quote the server would print. If the fetch fails, the
   form still works: the server renders the answer on submit. */
(function () {
	'use strict';

	var toggle = document.querySelector('[data-nav-toggle]');
	var nav = document.querySelector('[data-nav]');

	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = nav.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	var form = document.querySelector('.tour-quote__form');
	var live = document.querySelector('[data-quote-live]');

	if (!form || !live || !window.ghuraghuriData || !window.fetch) {
		return;
	}

	var timer = null;

	function preview() {
		var data = new FormData(form);
		var size = parseInt(data.get('adults') || '0', 10) + parseInt(data.get('children') || '0', 10);

		if (size < 1) {
			live.hidden = true;
			return;
		}

		var url = window.ghuraghuriData.quoteUrl +
			'?package=' + encodeURIComponent(data.get('package_id') || '') +
			'&date=' + encodeURIComponent(data.get('date') || '') +
			'&adults=' + encodeURIComponent(data.get('adults') || '0') +
			'&children=' + encodeURIComponent(data.get('children') || '0') +
			'&infants=' + encodeURIComponent(data.get('infants') || '0') +
			'&singles=' + encodeURIComponent(data.get('singles') || '0');

		data.getAll('extras[]').forEach(function (extra) {
			url += '&extras[]=' + encodeURIComponent(extra);
		});

		fetch(url, { headers: { Accept: 'application/json' } })
			.then(function (response) {
				return response.json();
			})
			.then(function (quote) {
				if (!quote || !quote.ok) {
					live.hidden = true;
					return;
				}

				live.hidden = false;
				live.textContent = quote.money.subtotal + ' total · ' + quote.money.deposit + ' deposit';
			})
			.catch(function () {
				live.hidden = true;
			});
	}

	form.addEventListener('input', function () {
		window.clearTimeout(timer);
		timer = window.setTimeout(preview, 350);
	});
}());
