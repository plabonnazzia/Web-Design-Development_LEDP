/* =========================================================
   Day 19 - arrays, array methods, operators
   ========================================================= */

const output = document.getElementById('output');
function log(message) {
  console.log(message);
  output.textContent += message + '\n';
}
output.textContent = '';

/* =========================================================
   1. CREATING & READING ARRAYS
   ========================================================= */
log('--- Arrays 101 ---');

const fruits = ['mango', 'banana', 'litchi']; // const binding, mutable contents
const mixed = [1, 'two', true, null, [3, 4]];  // arrays can hold any types
const empty = [];

log('fruits[0]        -> ' + fruits[0]);       // index starts at 0
log('fruits[99]       -> ' + fruits[99]);      // undefined (no error)
log('fruits.length    -> ' + fruits.length);   // property, not a method
log('JSON.stringify    -> ' + JSON.stringify(mixed));

/* =========================================================
   2. MUTATING vs NON-MUTATING METHODS
   ========================================================= */
log('');
log('--- Mutating (changes the original array) ---');

const queue = ['a', 'b'];
queue.push('c');       // append to the end
log('after push("c")  -> ' + JSON.stringify(queue));
queue.pop();           // remove from the end
log('after pop()      -> ' + JSON.stringify(queue));
queue.unshift('z');    // add to the front
log('after unshift("z") -> ' + JSON.stringify(queue));
queue.shift();         // remove from the front
log('after shift()    -> ' + JSON.stringify(queue));

// splice(index, deleteCount, ...items) — cut and/or insert in the middle
const nums = [10, 20, 30, 40];
nums.splice(1, 1, 99); // remove 1 item at index 1, insert 99
log('after splice(1,1,99) -> ' + JSON.stringify(nums));

// sort() and reverse() also mutate! (and sort is lexicographic by default)
const ids = [10, 9, 100, 2];
log('default sort()   -> ' + JSON.stringify(ids.slice().sort()));
// slice() with no arguments = safe copy, so the demo does not keep reordering ids
log('numeric sort()   -> ' + JSON.stringify(ids.slice().sort((a, b) => a - b)));

log('');
log('--- Non-mutating (returns something new) ---');

const scores = [72, 58, 91, 45, 66];

// map: transform every item into a new array (same length)
const plusTen = scores.map((s) => s + 10);
log('map(s => s+10)   -> ' + JSON.stringify(plusTen));

// filter: keep items that pass the test (shorter array)
const passed = scores.filter((s) => s >= 60);
log('filter(s >= 60)  -> ' + JSON.stringify(passed));

// reduce: fold the array into a single value (here: the total)
const total = scores.reduce((sum, s) => sum + s, 0); // 0 = initial value
log('reduce(sum)      -> ' + total);
log('average          -> ' + (total / scores.length).toFixed(2));

// forEach: run a side effect for each item, returns undefined
log('forEach print:');
scores.forEach((s, i) => log(`  student ${i + 1}: ${s}`));

// slice / includes / join / indexOf
log('slice(1,3)       -> ' + JSON.stringify(scores.slice(1, 3)));
log('includes(91)     -> ' + scores.includes(91));
log('indexOf(45)      -> ' + scores.indexOf(45));
log('join(" / ")      -> ' + scores.join(' / '));

// spread copy + append — the immutable alternative to push
const more = [...scores, 84];
log('[...scores, 84]  -> ' + JSON.stringify(more));

/* =========================================================
   3. OPERATORS
   ========================================================= */
log('');
log('--- Operators ---');

let a = 10;
let b = 3;

log('a + b = ' + (a + b) + ' · a - b = ' + (a - b) +
    ' · a * b = ' + (a * b) + ' · a / b = ' + (a / b) +
    ' · a % b = ' + (a % b) + ' (remainder) · a ** b = ' + (a ** b)); // exponent

let counter = 5;
counter++;              // counter = 6  (post-increment)
counter--;              // counter = 5
counter += 3;           // 8 — compound assignment
log('counter after ++/--/+= -> ' + counter);

// Comparison: strict vs loose
log('5 === "5"  -> ' + (5 === '5'));   // false: different types
log('5 == "5"   -> ' + (5 == '5'));    // true: coerces (avoid ==)
log('5 !== "5"  -> ' + (5 !== '5'));   // true

// Logical operators and short-circuit
const age = 20;
log('age >= 18 && age < 60 -> ' + (age >= 18 && age < 60)); // AND
log('age < 10 || age > 20  -> ' + (age < 10 || age > 20));  // OR
log('!(age === 20)         -> ' + !(age === 20));           // NOT

// Default values: || (falsy) vs ?? (null/undefined only)
log('"0" || "fallback" -> ' + ('0' || 'fallback'));  // "0" kept (truthy string)
log('0   || "fallback" -> ' + (0 || 'fallback'));    // fallback (0 is falsy)
log('null ?? "fallback" -> ' + (null ?? 'fallback'));
log('0    ?? "fallback" -> ' + (0 ?? 'fallback'));   // 0 kept!

// Ternary operator: condition ? ifTrue : ifFalse
const mark = 75;
const grade = mark >= 80 ? 'A' : mark >= 60 ? 'B' : 'C';
log('ternary grade of 75 -> ' + grade);

// typeof operator (Day 18 recap)
log('typeof 3.14 -> ' + typeof 3.14);

/* =========================================================
   4. INTERACTIVE: marksheet with map + filter + reduce
   ========================================================= */

// Dummy students — fictional names, no real records
const students = [
  { name: 'Rahim (demo)',   marks: 72 },
  { name: 'Karim (demo)',   marks: 38 },
  { name: 'Fatema (demo)',  marks: 88 },
  { name: 'Sabbir (demo)',  marks: 55 },
  { name: 'Nusrat (demo)',  marks: 41 }
];

document.getElementById('run-sheet').addEventListener('click', function () {
  const resultBox = document.getElementById('sheet-result');

  // map: attach a pass/fail string to each record
  const withStatus = students.map((st) => ({
    ...st,
    status: st.marks >= 40 ? 'PASS' : 'FAIL'
  }));

  // filter: only failures, then reduce: average of the whole class
  const failures = withStatus.filter((st) => st.status === 'FAIL');
  const average =
    students.reduce((sum, st) => sum + st.marks, 0) / students.length;

  const rows = withStatus
    .map(
      (st) => `<tr class="${st.status === 'FAIL' ? 'fail' : ''}">
                 <td>${st.name}</td>
                 <td>${st.marks}</td>
                 <td>${st.status}</td>
               </tr>`
    )
    .join('');

  resultBox.innerHTML = `
    <table>
      <caption class="muted">Demo marksheet — fictional students</caption>
      <thead><tr><th scope="col">Student</th><th scope="col">Marks</th><th scope="col">Result</th></tr></thead>
      <tbody>${rows}</tbody>
    </table>
    <p><strong>Average:</strong> ${average.toFixed(2)} ·
       <strong>Failing:</strong> ${failures.length} of ${students.length}</p>`;

  log(`Marksheet rendered — average ${average.toFixed(2)}, ${failures.length} fail(s).`);
});
