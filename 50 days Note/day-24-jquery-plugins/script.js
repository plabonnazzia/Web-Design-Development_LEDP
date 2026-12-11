/* =========================================================
   Day 24 - jQuery plugin initializations
   Load order in index.html: jQuery → plugins → this file.
   ========================================================= */

$(document).ready(function () {

  function log(message) {
    console.log('[day24] ' + message);
  }

  /* -------------------------------------------------
     1. OWL CAROUSEL
     ------------------------------------------------- */
  $('#demo-owl').owlCarousel({
    items: 3,            // visible slides on desktop
    loop: true,          // infinite rotation
    nav: true,           // prev/next arrows
    dots: true,          // indicator dots
    margin: 16,          // gap between slides (px)
    autoplay: false,     // keep it manual — auto-rotation hurts a11y
    responsive: {
      0:    { items: 1 },  // phones
      600:  { items: 2 },  // tablets
      900:  { items: 3 }   // desktops
    }
  });
  log('owl carousel initialized');

  /* -------------------------------------------------
     2. ISOTOPE — filterable grid
     ------------------------------------------------- */
  const $grid = $('#demo-grid').isotope({
    itemSelector: '.item',
    layoutMode: 'fitRows',   // equal-height rows (masonry is the staggered option)
    fitRows: { gutter: 0 }
  });
  log('isotope grid initialized (' + $grid.find('.item').length + ' items)');

  // One delegated handler for all filter buttons
  $('.filters').on('click', '.filter-btn', function () {
    const filterValue = $(this).attr('data-filter'); // '*', '.web', '.design', '.js'

    // Visual state for the pressed button (aria-pressed for assistive tech)
    $('.filter-btn').removeClass('active').attr('aria-pressed', 'false');
    $(this).addClass('active').attr('aria-pressed', 'true');

    $grid.isotope({ filter: filterValue });
    log('filter applied: ' + filterValue);
  });

  // Set initial aria-pressed states
  $('.filter-btn').each(function () {
    $(this).attr('aria-pressed', String($(this).hasClass('active')));
  });

  /* -------------------------------------------------
     3. COUNTER-UP + WAYPOINTS
     ------------------------------------------------- */
  // counterUp finds each .counter and animates 0 → number
  // when the element scrolls into view (Waypoints offset '100%').
  $('.counter').counterUp({
    time: 1200,   // total animation ms
    delay: 10     // ms between steps
  });
  log('counterUp bound to ' + $('.counter').length + ' elements');

  /* -------------------------------------------------
     4. MAGNIFIC POPUP (lightbox gallery)
     ------------------------------------------------- */
  $('.gallery').magnificPopup({
    delegate: 'a.popup-img', // listen for future links too (delegation)
    type: 'image',
    gallery: {
      enabled: true,          // arrow navigation between images
      navigateByImgClick: true
    },
    zoom: { enabled: false }, // use the built-in fade instead
    mainClass: 'mfp-fade'
  });
  log('magnific popup gallery ready');

  log('Day 24 plugins loaded (jQuery ' + $.fn.jquery + ')');
});
