/* =========================================================
   Day 30 - "NEW" badge rule (the same rule project 01
   implements in PHP inside shikkha-core):
   show the badge when the notice date is within the last 7 days.
   ========================================================= */

(function () {
  'use strict';

  const SEVEN_DAYS_MS = 7 * 24 * 60 * 60 * 1000;
  const today = new Date();
  // Normalize "now" to midnight so the comparison is date-based, not time-based
  today.setHours(0, 0, 0, 0);

  const badges = document.querySelectorAll('.badge-new[data-date]');
  let visibleCount = 0;

  badges.forEach(function (badge) {
    // Parse the YYYY-MM-DD value; getTime() gives a comparable timestamp
    const noticeDate = new Date(badge.dataset.date + 'T00:00:00');
    const age = today - noticeDate;

    if (age >= 0 && age <= SEVEN_DAYS_MS) {
      badge.hidden = false; // within 7 days → show NEW
      visibleCount++;
    }
  });

  console.log(
    '[day30] NEW-badge rule: checked ' + badges.length +
    ' notices, ' + visibleCount + ' flagged as new.'
  );
})();
