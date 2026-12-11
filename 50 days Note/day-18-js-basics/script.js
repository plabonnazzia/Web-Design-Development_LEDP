/* =========================================================
   Day 18 - JavaScript syntax, variables, data types
   Everything here is mirrored to the #output panel AND the console.
   ========================================================= */

// --- tiny helper: write a line to the page and to the console ---
const output = document.getElementById('output');
function log(message) {
  console.log(message);
  output.textContent += message + '\n';
}

output.textContent = ''; // clear the "Loading…" placeholder

/* =========================================================
   1. VARIABLES
   ========================================================= */
log('--- Variables ---');

// const: the default. The binding cannot be reassigned.
const courseName = 'Digital Bangladesh Web Design Course';
const courseYear = 2020;

// let: use ONLY when the value must change later.
let completedDays = 5;
completedDays = 6; // reassignment is fine with let

// var: old-style, function-scoped and hoisted — avoid it in new code.
var legacyDemo = 'prefer let/const instead';

log('const courseName = ' + JSON.stringify(courseName));
log('let completedDays = ' + completedDays);
log('var legacyDemo exists but should be avoided: ' + legacyDemo);

// const objects are mutable (the binding is fixed, the contents are not)
const student = { name: 'Rahim', batch: 'morning' };
student.batch = 'evening'; // allowed — we only changed a property
log('const object property change works: ' + JSON.stringify(student));

/* =========================================================
   2. DATA TYPES (with typeof)
   ========================================================= */
log('');
log('--- Data types ---');

const sampleString = 'Hello, web!';
const sampleNumber = 42;
const sampleFloat = 3.14;
const sampleBoolean = true;
const sampleNull = null;             // intentional empty value
let sampleUndefined;                 // declared, never assigned
const sampleArray = [1, 2, 3];
const sampleObject = { key: 'value' };
const sampleFunction = function () {};

log('typeof "' + sampleString  + '"   -> ' + typeof sampleString);   // string
log('typeof 42                 -> ' + typeof sampleNumber);          // number
log('typeof 3.14               -> ' + typeof sampleFloat);           // number
log('typeof true               -> ' + typeof sampleBoolean);         // boolean
log('typeof null               -> ' + typeof sampleNull);            // object (famous JS quirk!)
log('typeof sampleUndefined    -> ' + typeof sampleUndefined);       // undefined
log('typeof [1,2,3]            -> ' + typeof sampleArray);           // object
log('Array.isArray([1,2,3])    -> ' + Array.isArray(sampleArray));   // true
log('typeof {key:"value"}      -> ' + typeof sampleObject);          // object
log('typeof function(){}       -> ' + typeof sampleFunction);        // function

/* =========================================================
   3. TYPE CONVERSION & COERCION
   ========================================================= */
log('');
log('--- Conversion ---');

log('Number("42")      -> ' + Number('42'));        // 42 (explicit, good)
log('Number("abc")     -> ' + Number('abc'));       // NaN
log('Number("")        -> ' + Number(''));          // 0  (surprise!)
log('String(9)         -> ' + String(9));           // "9"
log('Boolean("")       -> ' + Boolean(''));         // false (empty string is falsy)
log('Boolean("hello")  -> ' + Boolean('hello'));    // true

// Implicit coercion: know the rules, avoid relying on them
log('');
log('"10" - 5  -> ' + ('10' - 5));   // 5   (minus forces number)
log('"10" + 5  -> ' + ('10' + 5));   // "105" (plus concatenates strings!)
log('"10" * "2" -> ' + ('10' * '2')); // 20 (times forces number)

// NaN checks: NaN is the only value that is not equal to itself
const badNumber = Number('abc');
log('badNumber !== badNumber  -> ' + (badNumber !== badNumber));       // true
log('Number.isNaN(badNumber)  -> ' + Number.isNaN(badNumber));         // true (use this)

/* =========================================================
   4. TEMPLATE LITERALS & STRINGS
   ========================================================= */
log('');
log('--- Strings and template literals ---');

const daysDone = 18;
const daysLeft = 50 - daysDone;
log(`Progress: ${daysDone}/50 days done, ${daysLeft} to go.`); // backticks + ${}
log('Uppercase: ' + sampleString.toUpperCase());
log('Slice(0,5): ' + sampleString.slice(0, 5));
log('Includes "web": ' + sampleString.includes('web'));

// Strings are immutable — this line creates a NEW string, it does not change the old one
const original = 'web';
original.toUpperCase();
log('Original still: ' + original);

/* =========================================================
   5. INTERACTIVE: type inspector
   ========================================================= */
const form = document.getElementById('inspect-form');
const input = document.getElementById('inspect-input');
const result = document.getElementById('result');

form.addEventListener('submit', function (event) {
  event.preventDefault(); // stop the page from reloading (Day 22 topic preview)

  const raw = input.value; // always a string coming from an input
  let value;

  // Try to interpret numbers and booleans; keep everything else as text
  if (raw === 'true') {
    value = true;
  } else if (raw === 'false') {
    value = false;
  } else if (raw !== '' && !Number.isNaN(Number(raw))) {
    value = Number(raw);
  } else {
    value = raw;
  }

  const type = Array.isArray(value) ? 'array' : typeof value;
  const truthy = Boolean(value);

  result.textContent =
    `typeof → ${type} · value → ${JSON.stringify(value)} · ` +
    `truthy → ${truthy} · Number() → ${Number(value)}`;

  log(`Inspector: input ${JSON.stringify(raw)} → ${type}`);
});
