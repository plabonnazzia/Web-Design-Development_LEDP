/* =========================================================
   Day 31 - complete template behaviour:
   1) NEW-badge rule (same rule as day 30 and project 01's PHP)
   2) nav scroll-spy: highlight the section currently in view
   ========================================================= */

(function () {
  'use strict';

  /* ---------- 1. NEW badge: date within the last 7 days ---------- */
  const SEVEN_DAYS_MS = 7 * 24 * 60 * 60 * 1000;
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  let flagged = 0;
  document.querySelectorAll('.badge-new[data-date]').forEach(function (badge) {
    const noticeDate = new Date(badge.dataset.date + 'T00:00:00');
    const age = today - noticeDate;
    if (age >= 0 && age <= SEVEN_DAYS_MS) {
      badge.hidden = false;
      flagged++;
    }
  });
  console.log('[day31] NEW badges shown: ' + flagged);

  /* ---------- 2. Scroll-spy for the active nav link ---------- */
  const navLinks = Array.prototype.slice.call(
    document.querySelectorAll('.site-header .nav-link[href^="#"]')
  );

  // Map each link to the section it points at
  const targets = navLinks
    .map(function (link) {
      const id = link.getAttribute('href').slice(1);
      const section = document.getElementById(id);
      return section ? { link: link, section: section } : null;
    })
    .filter(Boolean);

  if (targets.length > 0 && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) {
            return;
          }
          targets.forEach(function (t) {
            const active = t.section === entry.target;
            t.link.classList.toggle('active', active);
            if (active) {
              t.link.setAttribute('aria-current', 'page');
            } else {
              t.link.removeAttribute('aria-current');
            }
          });
        });
      },
      { rootMargin: '-40% 0px -55% 0px' } // section considered "current" near viewport middle
    );

    targets.forEach(function (t) {
      observer.observe(t.section);
    });
  }
})();
