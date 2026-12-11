/* =========================================================
   Day 21 - functions, objects, dates, callbacks, popups
   ========================================================= */

const output = document.getElementById('output');
function log(message) {
  console.log(message);
  output.textContent += message + '\n';
}
output.textContent = '';

/* =========================================================
   1. FUNCTIONS — three definitions
   ========================================================= */
log('--- Function styles ---');

// (a) declaration — hoisted, can be called before this line
function add(a, b) {
  return a + b;
}
log('declaration add(2, 3) -> ' + add(2, 3));

// (b) function expression — stored in a variable
const multiply = function (a, b) {
  return a * b;
};
log('expression multiply(4, 5) -> ' + multiply(4, 5));

// (c) arrow function — concise, great for callbacks
const square = (n) => n * n; // implicit return without braces
const shout = (text) => {
  return text.toUpperCase() + '!';
};
log('arrow square(6) -> ' + square(6) + ' · shout("go") -> ' + shout('go'));

// Default parameters + rest parameters
function enroll(student, course = 'Web Design', ...extras) {
  return `${student} → ${course}${extras.length ? ' + ' + extras.join(', ') : ''}`;
}
log('enroll("Rahim") -> ' + enroll('Rahim'));
log('enroll("Fatema", "WordPress", "SEO", "copywriting") -> ' +
    enroll('Fatema', 'WordPress', 'SEO', 'copywriting'));

// No explicit return → undefined
const nothing = function () {};
log('function without return -> ' + nothing());

// Functions are values: pass them as callbacks
function applyTwice(fn, value) {
  return fn(fn(value));
}
log('applyTwice(square, 3) -> ' + applyTwice(square, 3)); // 3 → 9 → 81

/* =========================================================
   2. OBJECTS
   ========================================================= */
log('');
log('--- Objects ---');

const course = {
  name: 'Web Design Professional',
  days: 50,
  fee: 15000, // dummy figure
  tags: ['html', 'css', 'wp'],
  // method: a function inside an object
  describe: function () {
    return `${this.name} — ${this.days} days`;
  }
};

log('course.name -> ' + course.name);
log("course['days'] -> " + course['days']); // bracket access (dynamic keys)
log('course.describe() -> ' + course.describe());

// Add / change properties
course.mode = 'offline';
log('after course.mode = "offline" -> ' + JSON.stringify(course));

// Destructuring: pull fields into short variables
const { name, days } = course;
log(`destructured: name=${name}, days=${days}`);

// JSON round-trip — the pattern localStorage uses on Day 25
const asText = JSON.stringify({ topic: 'objects', ok: true });
log('JSON.stringify -> ' + asText);
log('JSON.parse back -> ' + JSON.parse(asText).topic);

/* =========================================================
   3. DATES
   ========================================================= */
log('');
log('--- Dates ---');

const now = new Date();
log('toString()      -> ' + now.toString());
log('getFullYear()   -> ' + now.getFullYear());
log('getMonth()      -> ' + now.getMonth() + '  (0 = January! add 1 for humans)');
log('getDate()       -> ' + now.getDate());
log('getDay()        -> ' + now.getDay() + '  (0 = Sunday)');
log('toLocaleDateString() -> ' + now.toLocaleDateString());
log('toLocaleTimeString() -> ' + now.toLocaleTimeString());

// Build a date from parts (month is 0-based: 5 = June)
const courseStart = new Date(2020, 0, 15); // 15 Jan 2020 (demo start date)
const daysSince = Math.floor((now - courseStart) / 86400000);
log('days since demo course start (2020-01-15): ' + daysSince);

/* =========================================================
   4. CALLBACKS — async scheduling
   ========================================================= */
log('');
log('--- Callbacks ---');

// setTimeout runs the callback ONCE after the delay
log('scheduling a message in 1.5 seconds…');
setTimeout(function () {
  log('⏰ setTimeout fired after 1500 ms (you probably see this line last).');
}, 1500);

// Synchronous callback: array methods call your function immediately
const topics = ['functions', 'objects', 'dates'];
topics.forEach((topic, index) => log(`sync callback: ${index + 1}. ${topic}`));

/* =========================================================
   5. POPUPS (interactive)
   ========================================================= */
log('');
log('--- Popups ---');

document.getElementById('pop-alert').addEventListener('click', function () {
  alert('This is alert() — a modal message with only an OK button.');
  log('alert() dismissed by the user.');
  document.getElementById('popup-out').textContent = 'alert() was shown and dismissed.';
});

document.getElementById('pop-confirm').addEventListener('click', function () {
  const ok = confirm('Do you like popup demos? (OK = true, Cancel = false)');
  log('confirm() returned: ' + ok);
  document.getElementById('popup-out').textContent = 'confirm() returned ' + ok;
});

document.getElementById('pop-prompt').addEventListener('click', function () {
  const answer = prompt('What is your favourite web technology?', 'CSS');
  if (answer === null) {
    log('prompt() cancelled by the user (returned null).');
    document.getElementById('popup-out').textContent = 'prompt() cancelled (null).';
  } else {
    log('prompt() answered: ' + JSON.stringify(answer));
    document.getElementById('popup-out').textContent = 'You answered: ' + answer;
  }
});

/* =========================================================
   6. WIDGET: FEE CALCULATOR (objects + functions + arrow)
   ========================================================= */

// Catalogue of dummy fees
const catalogue = {
  web: { name: 'Web Design', fee: 15000 },
  graphic: { name: 'Graphic Design', fee: 10000 },
  wp: { name: 'WordPress', fee: 12000 }
};

// Pure function: fee after discount, rounded to whole taka
const afterDiscount = (fee, percent) => Math.round(fee * (100 - percent) / 100);

document.getElementById('fee-form').addEventListener('submit', function (event) {
  event.preventDefault();

  const key = document.getElementById('course-select').value;
  const percent = Number(document.getElementById('discount-input').value);
  const courseInfo = catalogue[key]; // object lookup
  const out = document.getElementById('fee-out');

  if (Number.isNaN(percent) || percent < 0 || percent > 50) {
    out.textContent = 'Discount must be between 0 and 50.';
    out.style.color = '#b91c1c';
    return;
  }

  const finalFee = afterDiscount(courseInfo.fee, percent);
  out.textContent =
    `${courseInfo.name}: BDT ${courseInfo.fee} − ${percent}% = BDT ${finalFee} (demo figures)`;
  out.style.color = '#15803d';
  log(`Widget: ${courseInfo.name} ${courseInfo.fee} −${percent}% → ${finalFee}`);
});

/* =========================================================
   7. WIDGET: LIVE CLOCK (setInterval callback)
   ========================================================= */
const clockOut = document.getElementById('clock-out');
const clockBtn = document.getElementById('clock-toggle');
const clockHint = document.getElementById('clock-hint');
let clockTimer = null; // holds the interval id — needed to stop it

function renderClock() {
  const t = new Date();
  clockOut.textContent =
    t.toLocaleDateString() + '  ' + t.toLocaleTimeString();
}

clockBtn.addEventListener('click', function () {
  if (clockTimer === null) {
    renderClock(); // show immediately, then tick every second
    clockTimer = setInterval(renderClock, 1000);
    clockBtn.textContent = 'Stop clock';
    clockHint.textContent = ' (running — remember: always clear your intervals!)';
    log('clock started (setInterval 1000 ms)');
  } else {
    clearInterval(clockTimer); // without this the interval runs forever
    clockTimer = null;
    clockBtn.textContent = 'Start clock';
    clockHint.textContent = ' (stopped)';
    log('clock stopped (clearInterval)');
  }
});
