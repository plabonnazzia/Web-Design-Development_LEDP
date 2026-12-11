/* =========================================================
   Day 23 - jQuery syntax, selectors, effects
   Vanilla equivalents from Day 22 are in the comments.
   ========================================================= */

// Everything runs after the DOM is ready (classic jQuery idiom)
$(document).ready(function () {

  // Console mirror with a prefix so logs are easy to spot
  function log(message) {
    console.log('[day23] ' + message);
  }

  /* =======================================================
     1. SELECTORS  $(...) instead of querySelector(...)
     ======================================================= */
  function echo(text) {
    $('#echo').text(text); // vanilla: document.getElementById('echo').textContent = text
    log('selector echo: ' + text);
  }

  $('#sel-id').on('click', function () {
    // vanilla: document.querySelector('#by-id')
    echo($('#by-id').text());
  });

  $('.by-class').length; // count of matches (vanilla: querySelectorAll('.by-class').length)
  $('#sel-class').on('click', function () {
    echo('matches for .by-class: ' + $('.by-class').length);
  });

  $('#sel-tag').on('click', function () {
    echo($('p.demo').text());
  });

  $('#sel-first').on('click', function () {
    // :first is a jQuery extension (vanilla: document.querySelector('li'))
    echo($('li:first').text());
  });

  $('#sel-attr').on('click', function () {
    echo($('input[type="text"]').first().val()); // .first() = first match only
  });

  /* =======================================================
     2. GET vs SET — the same method reads OR writes
     ======================================================= */

  $('#btn-css').on('click', function () {
    // vanilla: box.style.background = 'purple'
    $('#target-box').css('background', 'purple');
    log('.css() applied');
  });

  $('#btn-class').on('click', function () {
    // vanilla: box.classList.toggle('big')
    $('#target-box').toggleClass('big');
    log('.toggleClass("big") → classes: ' + $('#target-box').attr('class'));
  });

  $('#btn-attr').on('click', function () {
    // vanilla: box.setAttribute('data-state', value) / box.dataset.state
    const next = $('#target-box').attr('data-state') === 'ready' ? 'idle' : 'ready';
    $('#target-box').attr('data-state', next);
    $('#box-state').text(next);
    log('.attr("data-state") → ' + next);
  });

  $('#btn-text').on('click', function () {
    // no argument = READ, argument = WRITE
    echo('read .text(): "' + $('#target-box').text() + '"');
  });

  /* =======================================================
     3. EFFECTS — duration in ms or 'slow'; optional callback
     ======================================================= */

  $('#fx-hide').on('click', function () {
    // vanilla equivalent: box.style.display = 'none' (no animation)
    $('#fx-box').hide('slow', function () {
      log('.hide() finished — box is display:none now');
    });
  });

  $('#fx-show').on('click', function () {
    $('#fx-box').show('slow');
  });

  $('#fx-toggle').on('click', function () {
    $('#fx-box').toggle(); // show ⇄ hide in one call
  });

  $('#fx-fade').on('click', function () {
    // Sequencing with callbacks: fade out, then fade back in
    $('#fx-box').fadeOut(600, function () {
      log('fadeOut done → fading back in');
      $(this).fadeIn(600); // $(this) = the box inside this callback
    });
  });

  $('#fx-slide').on('click', function () {
    $('#slide-box').slideToggle('slow'); // height animation = show/hide combo
  });

  $('#fx-animate').on('click', function () {
    // Animate any numeric CSS property (margin, width, opacity, …)
    const box = $('#fx-box');
    if (box.width() > 200) {
      box.animate({ width: 140 }, 400);
    } else {
      box.animate({ width: 420 }, 400);
    }
  });

  /* =======================================================
     4. EVENTS + COUNTER
     ======================================================= */

  let count = 0;

  function renderCount() {
    // .text(value) writes; vanilla: el.textContent = value
    $('#count-value').text(count);
  }

  $('#count-up').on('click', function () {
    count++;
    renderCount();
    log('count → ' + count);
  });

  $('#count-down').on('click', function () {
    count--;
    renderCount();
    log('count → ' + count);
  });

  $('#count-reset').on('click', function () {
    count = 0;
    renderCount();
  });

  // 'input' event on a collection: .val() reads the field value
  $('#echo-input').on('input', function () {
    const value = $(this).val(); // vanilla: event.target.value
    $('#echo').text(value === '' ? '—' : 'you typed: ' + value);
  });

  // Delegation demo: listen on the <ul>, filter to <li> targets
  $('ul').on('click', 'li', function () {
    // vanilla: ul.addEventListener('click', e => { const li = e.target.closest('li'); … })
    log('delegated click on: ' + $(this).text());
  });

  log('Day 23 jQuery script ready (jQuery ' + $.fn.jquery + ').');
});
