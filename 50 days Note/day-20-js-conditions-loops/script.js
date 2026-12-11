/* =========================================================
   Day 20 - conditions and loops
   ========================================================= */

const output = document.getElementById('output');
function log(message) {
  console.log(message);
  output.textContent += message + '\n';
}
output.textContent = '';

/* =========================================================
   1. IF / ELSE IF / ELSE
   ========================================================= */
log('--- if / else if / else ---');

function gradeOf(mark) {
  // Order matters: the FIRST true branch wins, so check high marks first.
  if (mark >= 90) {
    return 'A+';
  } else if (mark >= 80) {
    return 'A';
  } else if (mark >= 70) {
    return 'B';
  } else if (mark >= 60) {
    return 'C';
  } else if (mark >= 40) {
    return 'D';
  } else {
    return 'F';
  }
}

log('gradeOf(95) -> ' + gradeOf(95));
log('gradeOf(74) -> ' + gradeOf(74));
log('gradeOf(39) -> ' + gradeOf(39));

// Truthy / falsy in a condition
const username = '';
if (username) {
  log('username is truthy — would greet ' + username);
} else {
  log('username is falsy (empty string) — would ask for a name');
}

/* =========================================================
   2. SWITCH (strict comparison, needs break)
   ========================================================= */
log('');
log('--- switch ---');

function modeName(mode) {
  switch (mode) {
    case 'online':
      return 'Online batch (live classes)';
    case 'offline':
      return 'Offline batch (lab room)';
    case 'hybrid':
      return 'Hybrid batch (both)';
    default:
      return 'Unknown mode: ' + mode;
  }
}
log('modeName("online")  -> ' + modeName('online'));
log('modeName("weekend") -> ' + modeName('weekend'));

// Fall-through demo: consecutive cases can share one body WITHOUT break
function dayType(dayNum) {
  switch (dayNum) {
    case 5:
    case 6:
      return 'Weekend (demo)';
    case 0:
    case 1:
    case 2:
    case 3:
    case 4:
      return 'Working day (demo)';
    default:
      return 'Invalid day number';
  }
}
log('dayType(5) -> ' + dayType(5) + ' · dayType(2) -> ' + dayType(2));

/* =========================================================
   3. TERNARY & LOGICAL OPERATORS IN CONDITIONS
   ========================================================= */
log('');
log('--- ternary ---');

const marks = 66;
const result = marks >= 40 ? 'PASS' : 'FAIL';
log(`marks ${marks} -> ${result}`);

// Logical AND as a guard: only runs the second test if the first is true
const age = 22;
const hasTicket = false;
if (age >= 18 && hasTicket) {
  log('Allowed in (rare branch in this demo)');
} else {
  log('Not allowed — age>=18 is ' + (age >= 18) + ', ticket is ' + hasTicket);
}

/* =========================================================
   4. LOOPS
   ========================================================= */
log('');
log('--- for ---');

// Classic counted loop; let i lives only inside the loop
let sum = 0;
for (let i = 1; i <= 10; i++) {
  sum += i;
}
log('sum 1..10 = ' + sum);

// break exits the loop entirely; continue skips one round
log('first even number > 10:');
for (let n = 11; n < 100; n++) {
  if (n % 2 === 0) {
    log('  found: ' + n);
    break;
  }
}
log('odd numbers below 10 (continue skips evens):');
for (let n = 1; n < 10; n++) {
  if (n % 2 === 0) {
    continue;
  }
  log('  ' + n);
}

log('');
log('--- while / do...while ---');

// while: the condition is checked BEFORE each run — make sure it can become false
let countdown = 3;
while (countdown > 0) {
  countdown--;
}
log('while ended, countdown = ' + countdown);

// do...while: the body runs at least ONCE even if the condition is false
let firstRun = true;
do {
  log('do...while body executed (runs once even when condition is false)');
} while (firstRun === false);

log('');
log('--- for...of / for...in ---');

const tools = ['HTML', 'CSS', 'JavaScript'];

// for...of → VALUES (use this for arrays and strings)
for (const tool of tools) {
  log('  of: ' + tool);
}

// for...in → KEYS/indices (use this for object properties)
const batch = { name: 'Morning', seats: 30, room: 'Lab-2' };
for (const key in batch) {
  log('  in: ' + key + ' = ' + batch[key]);
}

// Looping a string gives its characters
for (const char of 'BD') {
  log('  char: ' + char);
}

/* =========================================================
   5. WIDGET: GRADE CALCULATOR
   ========================================================= */
document.getElementById('grade-form').addEventListener('submit', function (event) {
  event.preventDefault();

  const input = document.getElementById('mark-input');
  const out = document.getElementById('grade-out');
  const mark = Number(input.value);

  // Validate BEFORE the if-chain — invalid input is not a "branch"
  if (Number.isNaN(mark) || mark < 0 || mark > 100) {
    out.textContent = 'Please enter a number between 0 and 100.';
    out.style.color = '#b91c1c';
    return;
  }

  const grade = gradeOf(mark);
  out.textContent = `Marks ${mark} → Grade ${grade} (${mark >= 40 ? 'PASS' : 'FAIL'})`;
  out.style.color = mark >= 40 ? '#15803d' : '#b91c1c';
  log(`Widget: marks ${mark} → ${grade}`);
});

/* =========================================================
   6. WIDGET: MULTIPLICATION TABLE (nested loops)
   ========================================================= */
document.getElementById('table-form').addEventListener('submit', function (event) {
  event.preventDefault();

  const size = Number(document.getElementById('size-input').value);
  const box = document.getElementById('table-out');

  if (Number.isNaN(size) || size < 1 || size > 12) {
    box.textContent = 'Please enter a whole number from 1 to 12.';
    return;
  }

  // Build an HTML table with a nested for loop (outer = row, inner = column)
  let html = '<table><caption class="muted">Demo ' + size + '×' + size + ' table</caption><thead><tr><th scope="col">×</th>';
  for (let c = 1; c <= size; c++) {
    html += '<th scope="col">' + c + '</th>';
  }
  html += '</tr></thead><tbody>';

  for (let r = 1; r <= size; r++) {
    html += '<tr><th scope="row">' + r + '</th>';
    for (let c = 1; c <= size; c++) {
      html += '<td>' + r * c + '</td>';
    }
    html += '</tr>';
  }
  html += '</tbody></table>';

  box.innerHTML = html;
  log(`Widget: generated ${size}×${size} table (${size * size} cells).`);
});
