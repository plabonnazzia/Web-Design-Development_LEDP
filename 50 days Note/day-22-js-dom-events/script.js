/* =========================================================
   Day 22 - DOM selection, element creation, events
   ========================================================= */

// Console mirror (this page's #output role is played by the console itself)
function log(message) {
  console.log('[day22] ' + message);
}

/* =========================================================
   1. SELECTORS
   ========================================================= */
const byId = document.getElementById('theme-toggle');   // fastest, one element
const byQuery = document.querySelector('.panel');       // first match of any selector
const allPanels = document.querySelectorAll('.panel');  // static NodeList

log('getElementById -> ' + byId.id);
log('querySelector -> ' + byQuery.tagName);
log('querySelectorAll -> ' + allPanels.length + ' panels');

// NodeList has forEach (it is NOT a real Array, but this is enough)
allPanels.forEach((panel, i) => log(`panel ${i + 1}: ${panel.querySelector('h2').textContent}`));

/* =========================================================
   2. READING & WRITING CONTENT
   ========================================================= */
const previewInput = document.getElementById('preview-input');
const previewOutput = document.getElementById('preview-output');
const charCount = document.getElementById('char-count');

// input event: fires on every keystroke
previewInput.addEventListener('input', function (event) {
  const text = event.target.value; // event.target = the input that fired

  // textContent sets plain text — typing "<b>hi</b>" shows the tags literally,
  // never executes them. innerHTML would parse them (XSS risk with user data).
  previewOutput.textContent = text || '…';
  charCount.textContent = text.length + ' characters';
});

/* =========================================================
   3. CREATING AND REMOVING NODES
   ========================================================= */
const taskForm = document.getElementById('task-form');
const taskInput = document.getElementById('task-input');
const taskList = document.getElementById('task-list');
const taskCount = document.getElementById('task-count');

function updateCount() {
  // children.length = current number of <li> in the list
  taskCount.textContent = String(taskList.children.length);
}

function buildTaskItem(text) {
  // Build with createElement — no string concatenation of user input (XSS-safe)
  const li = document.createElement('li');

  const span = document.createElement('span');
  span.className = 'task-text';
  span.textContent = text; // safe: plain text assignment

  const del = document.createElement('button');
  del.type = 'button';
  del.className = 'del';
  del.textContent = '×';
  del.setAttribute('aria-label', 'Delete task: ' + text);

  li.append(span, del);
  return li;
}

taskForm.addEventListener('submit', function (event) {
  event.preventDefault(); // no server: stop the page from reloading

  const text = taskInput.value.trim();
  if (text === '') {
    return; // nothing to add
  }

  taskList.append(buildTaskItem(text)); // append puts it at the end
  taskInput.value = '';                 // clear the field
  taskInput.focus();                    // keep the flow for the next entry
  updateCount();
  log('added task: ' + text);
});

/* =========================================================
   4. EVENT DELETION — one listener for all current AND future buttons
   ========================================================= */
taskList.addEventListener('click', function (event) {
  // closest() walks UP from whatever was actually clicked
  const button = event.target.closest('.del');
  if (!button) {
    return; // click happened somewhere else inside the list
  }

  const item = button.closest('li');
  const text = item.querySelector('.task-text').textContent;
  item.remove(); // remove the whole <li>
  updateCount();
  log('deleted task: ' + text);
});

updateCount();

/* =========================================================
   5. THEME TOGGLE (classList + aria-pressed)
   ========================================================= */
const themeToggle = document.getElementById('theme-toggle');

themeToggle.addEventListener('click', function () {
  const isDark = document.body.classList.toggle('dark'); // returns new state
  themeToggle.setAttribute('aria-pressed', String(isDark));
  log('dark theme is now ' + (isDark ? 'ON' : 'OFF'));
});

/* =========================================================
   6. CLASSLIST, DATASET, ONCE
   ========================================================= */
const demoCard = document.getElementById('demo-card');
const cardState = document.getElementById('card-state');

document.getElementById('highlight-btn').addEventListener('click', function () {
  demoCard.classList.toggle('highlight');
  log('classes on card: ' + demoCard.className);
});

document.getElementById('badge-btn').addEventListener('click', function () {
  const existing = demoCard.querySelector('.badge-new');
  if (existing) {
    existing.remove();
    demoCard.dataset.state = 'normal'; // dataset ↔ data-state attribute
    cardState.textContent = 'normal';
    log('badge removed');
  } else {
    const badge = document.createElement('span');
    badge.className = 'badge-new';
    badge.textContent = 'NEW';
    demoCard.append(badge);
    demoCard.dataset.state = 'badge'; // writes data-state="badge"
    cardState.textContent = demoCard.dataset.state;
    log('badge added, data-state=' + demoCard.dataset.state);
  }
});

// { once: true } removes the listener automatically after the first run
document.getElementById('once-btn').addEventListener(
  'click',
  function () {
    log('this handler runs only once thanks to { once: true }');
    this.textContent = 'Already used (listener removed)';
    this.disabled = true;
  },
  { once: true }
);

/* =========================================================
   7. KEYBOARD EVENTS
   ========================================================= */
const keyInput = document.getElementById('key-input');
const keyOut = document.getElementById('key-out');

keyInput.addEventListener('keydown', function (event) {
  // event.key = the character/key name; event.code = physical key
  keyOut.textContent =
    `key: "${event.key}" · code: ${event.code} · ctrl: ${event.ctrlKey} · alt: ${event.altKey}`;

  if (event.key === 'Enter') {
    log('Enter pressed in the keyboard box');
  }
  if (event.key === 'Escape') {
    keyInput.value = '';
    keyOut.textContent = 'cleared with Escape';
  }
});

/* =========================================================
   8. EXTRA: hover logging with a passive listener
   ========================================================= */
document.querySelector('.card').addEventListener(
  'mouseover',
  function () {
    log('pointer entered the demo card');
  },
  { passive: true } // tells the browser we will never preventDefault
);

log('Day 22 script loaded — try the widgets above.');
