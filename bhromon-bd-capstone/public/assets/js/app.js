/* ==========================================================================
   Bhromon BD — application JavaScript.
   jQuery is the only framework used here (Bootstrap's bundle needs it too).
   Everything degrades: with JavaScript off the tours page is a normal GET form,
   the booking form posts and is validated again on the server, and the gallery
   images are still in the page.
   ========================================================================== */

(function ($) {
  'use strict';

  document.documentElement.classList.add('js');

  // ---------------------------------------------------------------------
  // Theme toggle. The stored value is applied before first paint by the small
  // inline script in the header; this only handles the button.
  // ---------------------------------------------------------------------
  var THEME_KEY = 'bhromon-theme';

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    var $toggle = $('#theme-toggle');
    var dark = theme === 'dark';
    $toggle.attr('aria-pressed', dark ? 'true' : 'false');
    $toggle.attr('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
    $toggle.find('[data-theme-icon]').attr('class', dark ? 'bi bi-sun' : 'bi bi-moon-stars');
  }

  function currentTheme() {
    return document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
  }

  // ---------------------------------------------------------------------
  // Scroll reveal.
  // ---------------------------------------------------------------------
  function initReveal(root) {
    var scope = root || document;
    var reveals = scope.querySelectorAll('.reveal:not(.is-visible)');
    if (!reveals.length) {
      return;
    }

    if (!('IntersectionObserver' in window)) {
      reveals.forEach(function (el) {
        el.classList.add('is-visible');
      });
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { rootMargin: '0px 0px -10% 0px', threshold: 0.08 }
    );

    reveals.forEach(function (el) {
      observer.observe(el);
    });
  }

  // ---------------------------------------------------------------------
  // Shared helpers.
  // ---------------------------------------------------------------------
  function csrf() {
    return $('meta[name="csrf-token"]').attr('content') || '';
  }

  function money(amount) {
    var value = Number(amount) || 0;
    return 'BDT ' + value.toLocaleString('en-US');
  }

  function debounce(fn, wait) {
    var timer = null;
    return function () {
      var args = arguments;
      var context = this;
      clearTimeout(timer);
      timer = setTimeout(function () {
        fn.apply(context, args);
      }, wait);
    };
  }

  var spinnerMarkup =
    '<div class="d-flex align-items-center gap-2 text-secondary py-5 justify-content-center" role="status">' +
    '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' +
    '<span>Loading tours…</span></div>';

  window.Bhromon = { csrf: csrf, money: money, debounce: debounce, initReveal: initReveal };

  // =====================================================================
  // Tours page: AJAX search, filters, pagination.
  // =====================================================================
  function initTourSearch() {
    var $form = $('#filters');
    if (!$form.length) {
      return;
    }

    var $results = $('[data-results]');
    var $formStatus = $form.find('[data-filter-status]');
    var $readout = $form.find('[data-price-readout]');
    var request = null;

    function params(page) {
      var data = {};
      $form.find('[data-filter-input]').each(function () {
        var $field = $(this);
        if ($field.is('#sort') && $field.val() === 'recommended') {
          return;
        }
        if ($field.val() !== '') {
          data[$field.attr('name')] = $field.val();
        }
      });
      if (page && page > 1) {
        data.page = page;
      }
      return data;
    }

    function readRanges() {
      var $min = $('#min_price');
      var $max = $('#max_price');
      if (!$min.length || !$max.length) {
        return;
      }
      var lo = Number($min.val());
      var hi = Number($max.val());
      if (lo > hi) {
        // Push the other handle rather than silently searching for nothing.
        $max.val(lo);
        hi = lo;
      }
      if ($readout.length) {
        $readout.text(money(lo) + ' – ' + money(hi));
      }
    }

    function syncUrl(data) {
      if (!window.history || !window.history.replaceState) {
        return;
      }
      var query = $.param(data);
      var url = window.location.pathname + (query ? '?' + query : '');
      window.history.replaceState({}, '', url);
    }

    function markBusy(busy) {
      $results.attr('aria-busy', busy ? 'true' : 'false');
      $form.attr('aria-busy', busy ? 'true' : 'false');
      $formStatus.text(busy ? 'Searching…' : 'Filters apply as you type.');
    }

    function search(page) {
      var data = params(page);
      readRanges();
      if ($('#min_price').length) {
        if (Number($('#min_price').val()) > 0) {
          data.min_price = $('#min_price').val();
        }
        if (Number($('#max_price').val()) > 0) {
          data.max_price = $('#max_price').val();
        }
      }

      if (request && request.abort) {
        request.abort();
      }

      markBusy(true);
      if (!$results.children().length) {
        $results.html(spinnerMarkup);
      }

      request = $.ajax({
        url: $results.data('endpoint') || window.location.pathname.replace(/[^/]*$/, 'api/search.php'),
        data: data,
        dataType: 'json',
        cache: false
      })
        .done(function (response) {
          if (!response || !response.ok) {
            $results.html('<p class="alert alert-danger">The search failed. Reload the page and try again.</p>');
            return;
          }
          $results.html(response.html);
          syncUrl(data);
          initReveal($results[0]);
          $results.find('.reveal').addClass('is-visible');
        })
        .fail(function (xhr) {
          if (xhr.statusText === 'abort') {
            return;
          }
          $results.html('<p class="alert alert-danger">The search failed (' + xhr.status + '). Reload the page and try again.</p>');
        })
        .always(function () {
          markBusy(false);
        });
    }

    var debouncedSearch = debounce(function () {
      search(1);
    }, 320);

    $form.on('input', 'input[type="search"]', debouncedSearch);
    $form.on('change', 'select, input[type="range"]', function () {
      readRanges();
      search(1);
    });
    $form.on('input', 'input[type="range"]', readRanges);
    $form.on('submit', function (event) {
      event.preventDefault();
      search(1);
    });

    $results.on('click', '[data-pagination] a', function (event) {
      event.preventDefault();
      var page = Number($(this).data('page'));
      if (!page || page < 1) {
        return;
      }
      search(page);
      var top = $('[data-results]').offset();
      if (top) {
        window.scrollTo({ top: top.top - 90, behavior: 'smooth' });
      }
      $results.find('[data-result-count]').attr('tabindex', '-1').trigger('focus');
    });

    $(document).on('click', '[data-clear-filters]', function () {
      $form.find('input[type="search"]').val('');
      $form.find('select').each(function () {
        $(this).val($(this).find('option').first().val());
      });
      var lo = Number($('#min_price').attr('min'));
      var hi = Number($('#max_price').attr('max'));
      $('#min_price').val(lo);
      $('#max_price').val(hi);
      readRanges();
      search(1);
    });

    readRanges();
  }

  // =====================================================================
  // Tour page: live price total, backed by the server.
  // =====================================================================
  function initBookingQuote() {
    var $form = $('#booking-form');
    if (!$form.length) {
      return;
    }

    var $guests = $form.find('[data-guests]');
    var $total = $form.find('[data-quote-total]');
    var $guestsLabel = $form.find('[data-quote-guests]');
    var $perPerson = $form.find('[data-quote-per-person]');
    var $note = $form.find('[data-quote-note]');
    var $summary = $form.find('[data-quote-summary]');
    var $status = $form.find('[data-form-status]');
    var $submit = $form.find('[data-submit]');
    var endpoint = $form.data('quote-url');
    var unitPrice = Number($form.data('unit-price')) || 0;
    var maxGuests = Number($form.data('max-guests')) || 12;
    var quoteRequest = null;

    function clientTotal(guests) {
      return unitPrice * guests;
    }

    function showQuote(total, guests, perPerson, fromServer) {
      $total.text(money(total));
      $guestsLabel.text(guests);
      if (perPerson) {
        $perPerson.text(perPerson + ' × ' + guests + ' guests');
      }
      $note.text(
        fromServer
          ? 'Checked with the server. Nothing is charged.'
          : 'Nothing is charged. This is the price you would be quoted.'
      );
    }

    function refreshQuote() {
      var guests = Number($guests.val()) || 0;
      if (!guests || guests < 1 || guests > maxGuests) {
        $summary.addClass('is-invalid');
        $note.text('Choose between 1 and ' + maxGuests + ' guests.');
        return;
      }

      $summary.removeClass('is-invalid');
      // Instant answer from the number already on the page…
      showQuote(clientTotal(guests), guests, money(unitPrice), false);

      // …then the same number from the server, which is the one that will be
      // stored. If they ever disagree, the server wins and the difference shows.
      if (quoteRequest && quoteRequest.abort) {
        quoteRequest.abort();
      }
      quoteRequest = $.ajax({
        url: endpoint,
        method: 'POST',
        dataType: 'json',
        data: { tour_id: $form.find('[name="tour_id"]').val(), guests: guests },
        headers: { 'X-CSRF-Token': csrf() }
      })
        .done(function (response) {
          if (response && response.ok) {
            showQuote(response.total, response.guests, response.per_person, true);
            return;
          }
          $summary.addClass('is-invalid');
          $note.text((response && response.error) || 'That quote could not be checked.');
        })
        .fail(function (xhr) {
          if (xhr.statusText === 'abort') {
            return;
          }
          $note.text('Could not reach the server. The total above is still the plain arithmetic.');
        });
    }

    $guests.on('change input', refreshQuote);
    refreshQuote();

    // --- validation before submit -------------------------------------
    function setStatus(message, isError) {
      $status.text(message).toggleClass('text-danger', !!isError).toggleClass('text-secondary', !isError);
    }

    function firstInvalid() {
      var invalid = null;

      var date = $form.find('[name="travel_date"]').val();
      var minDate = $form.find('[name="travel_date"]').attr('min');
      if (!date || (minDate && date < minDate)) {
        invalid = $form.find('[name="travel_date"]');
        setStatus('Pick a travel date from ' + minDate + ' onwards.', true);
        return invalid;
      }

      var name = $form.find('[name="customer_name"]').val().trim();
      if (name.length < 2) {
        setStatus('Please give a name of at least two characters.', true);
        return $form.find('[name="customer_name"]');
      }

      var email = $form.find('[name="customer_email"]').val().trim();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        setStatus('That email address does not look right.', true);
        return $form.find('[name="customer_email"]');
      }

      var phone = $form.find('[name="customer_phone"]').val().replace(/[\s\-()]/g, '').replace(/^\+?880/, '0');
      if (!/^01[3-9]\d{8}$/.test(phone)) {
        setStatus('A Bangladeshi mobile number, e.g. 01712345678.', true);
        return $form.find('[name="customer_phone"]');
      }

      setStatus('', false);
      return null;
    }

    $form.on('submit', function (event) {
      var $invalid = firstInvalid();
      if ($invalid) {
        event.preventDefault();
        $invalid.attr('aria-invalid', 'true').addClass('is-invalid').trigger('focus');
        return;
      }
      $form.find('.is-invalid').removeClass('is-invalid').removeAttr('aria-invalid');
      setStatus('Sending…', false);
      $submit.prop('disabled', true);
    });

    $form.on('input change', 'input, select, textarea', function () {
      $(this).removeClass('is-invalid').removeAttr('aria-invalid');
      setStatus('', false);
    });
  }

  // =====================================================================
  // Gallery modal: one modal, reused by every thumbnail.
  // =====================================================================
  function initGallery() {
    var $modal = $('#gallery-modal');
    if (!$modal.length) {
      return;
    }

    $('.gallery-thumb').on('click', function () {
      var $thumb = $(this);
      var $image = $modal.find('[data-modal-image]');
      $image.attr('src', $thumb.data('image')).attr('alt', $thumb.data('alt') || '');
      $modal.find('.modal-title').text('Image ' + ($thumb.data('index') || 1));
    });

    // Return focus to the thumbnail that opened the modal.
    var opener = null;
    $modal.on('show.bs.modal', function (event) {
      opener = event.relatedTarget ? $(event.relatedTarget) : null;
    });
    $modal.on('hidden.bs.modal', function () {
      if (opener) {
        opener.trigger('focus');
      }
    });
  }


  // =====================================================================
  // Wishlist heart. One AJAX toggle; the button is the only state that
  // changes, so a stale page cannot be "confirmed" by accident.
  // =====================================================================
  function initWishlist() {
    var endpoint = null;

    $(document).on('click', '[data-wish-toggle]', function () {
      var $button = $(this);
      var tourId = $button.data('wish-toggle');
      if (!tourId || $button.prop('disabled')) {
        return;
      }

      if (!endpoint) {
        endpoint = $('meta[name="wishlist-endpoint"]').attr('content') || '/api/wishlist.php';
      }

      $button.prop('disabled', true).attr('aria-busy', 'true');

      $.ajax({
        url: endpoint,
        method: 'POST',
        dataType: 'json',
        data: { tour_id: tourId },
        headers: { 'X-CSRF-Token': csrf() }
      })
        .done(function (response) {
          if (!response || !response.ok) {
            if (response && response.needs_login) {
              window.location.href = '/login.php';
              return;
            }
            return;
          }

          var saved = !!response.in_wishlist;
          $button
            .attr('aria-pressed', saved ? 'true' : 'false')
            .attr('aria-label', saved ? 'Remove from wishlist' : 'Save to wishlist')
            .attr('title', saved ? 'Saved' : 'Save to wishlist');
          $button
            .find('i')
            .attr('class', saved ? 'bi bi-heart-fill' : 'bi bi-heart');

          $('[data-wishlist-count]').text(response.count);
        })
        .fail(function (xhr) {
          // 401 means the session ended between page load and click.
          if (xhr.status === 401) {
            window.location.href = '/login.php';
          }
        })
        .always(function () {
          $button.prop('disabled', false).removeAttr('aria-busy');
        });
    });
  }


  // =====================================================================
  // Confirmation dialogs. Buttons that destroy something carry data-confirm
  // instead of an onsubmit attribute, so the content security policy can refuse
  // inline script entirely. A form without JavaScript still submits — it just
  // does not ask first, which is the same as a browser with dialogs turned off.
  // =====================================================================
  function initConfirmations() {
    $(document).on('submit', 'form[data-confirm]', function (event) {
      var message = $(this).data('confirm');
      if (message && !window.confirm(message)) {
        event.preventDefault();
      }
    });
  }

  // =====================================================================
  $(function () {
    applyTheme(currentTheme());

    $('#theme-toggle').on('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      try {
        localStorage.setItem(THEME_KEY, next);
      } catch (e) {
        /* private mode: the theme just does not persist */
      }
    });

    initReveal();
    initTourSearch();
    initBookingQuote();
    initGallery();
    initWishlist();
    initConfirmations();
  });
})(jQuery);
