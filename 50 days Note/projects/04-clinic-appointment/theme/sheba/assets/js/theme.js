/**
 * Sheba theme behaviour.
 *
 * Three small things, no dependencies:
 *  1. Mobile nav toggle with aria-expanded kept in sync.
 *  2. Booking form: swap slots when the doctor or date changes (progressive
 *     enhancement — without JS the server renders the first doctor's slots).
 *  3. Nothing else. No carousels.
 */
(function () {
	'use strict';

	/* ---------- 1. nav ---------- */
	var toggle = document.querySelector('[data-nav-toggle]');
	var nav = document.querySelector('[data-nav]');

	if (toggle && nav) {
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
			if (event.key === 'Escape' && nav.classList.contains('is-open')) {
				nav.classList.remove('is-open');
				toggle.setAttribute('aria-expanded', 'false');
				toggle.focus();
			}
		});
	}

	/* ---------- 2. slot refresh ---------- */
	var form = document.querySelector('[data-booking-form]');

	if (!form) {
		return;
	}

	var doctorSelect = form.querySelector('[name="doctor_id"]');
	var dateInput = form.querySelector('[name="appointment_date"]');
	var slotBox = form.querySelector('[data-slot-list]');
	var endpoint = form.getAttribute('data-endpoint');
	var state = form.querySelector('[data-slot-state]');

	if (!doctorSelect || !dateInput || !slotBox || !endpoint) {
		return;
	}

	var controller = null;

	function setState(text) {
		if (state) {
			state.textContent = text || '';
			state.hidden = !text;
		}
	}

	function render(payload) {
		slotBox.innerHTML = '';

		if (!payload || !payload.slots || !payload.slots.length) {
			var empty = document.createElement('p');
			empty.className = 'slots__hint';
			empty.textContent = (payload && payload.message) || 'No free slots on this day.';
			slotBox.appendChild(empty);
			return;
		}

		var grid = document.createElement('div');
		grid.className = 'slots__grid';

		payload.slots.forEach(function (slot) {
			var wrap = document.createElement('div');
			wrap.className = 'slot slot--' + (slot.state || (slot.taken ? 'booked' : 'free'));

			var input = document.createElement('input');
			input.type = 'radio';
			input.name = 'appointment_time';
			input.id = 'slot-' + slot.time.replace(/[^0-9]/g, '');
			input.value = slot.time;
			input.disabled = !!slot.taken;

			if (!slot.taken) {
				input.required = true;
			}

			var label = document.createElement('label');
			label.setAttribute('for', input.id);
			label.textContent = slot.label;

			if (slot.taken) {
				var note = document.createElement('span');
				note.className = 'slot__note';
				note.textContent = slot.state === 'past' ? 'unavailable' : 'booked';
				label.appendChild(note);
			}

			wrap.appendChild(input);
			wrap.appendChild(label);
			grid.appendChild(wrap);
		});

		slotBox.appendChild(grid);
	}

	function refresh() {
		var doctor = doctorSelect.value;
		var date = dateInput.value;

		if (!doctor || !date) {
			return;
		}

		if (controller) {
			controller.abort();
		}

		controller = ('AbortController' in window) ? new AbortController() : null;
		setState('Loading slots…');
		slotBox.setAttribute('aria-busy', 'true');

		var url = endpoint + '?doctor=' + encodeURIComponent(doctor) + '&date=' + encodeURIComponent(date);

		fetch(url, {
			credentials: 'same-origin',
			signal: controller ? controller.signal : undefined
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}
				return response.json();
			})
			.then(function (payload) {
				render(payload);
				setState('');
			})
			.catch(function (error) {
				if (error && error.name === 'AbortError') {
					return;
				}
				setState('Could not load slots. Reload the page and try again.');
			})
			.finally(function () {
				slotBox.removeAttribute('aria-busy');
			});
	}

	doctorSelect.addEventListener('change', refresh);
	dateInput.addEventListener('change', refresh);

	/* Prefill the doctor from ?doctor=ID on the doctors index links. */
	var params = new URLSearchParams(window.location.search);
	var wanted = params.get('doctor');

	if (wanted) {
		var option = doctorSelect.querySelector('option[value="' + wanted.replace(/"/g, '') + '"]');
		if (option) {
			doctorSelect.value = wanted;
			refresh();
		}
	}
})();
