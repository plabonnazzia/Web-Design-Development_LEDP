# Day 21 — JavaScript: functions, objects, dates, callbacks, popups

**Topic:** Reusable behaviour (functions), structured data (objects), working with time, async callbacks, and browser dialogs.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 4 of 8.
**Reuses:** day 18 (types, template literals), day 19 (arrays as callback sources), day 20 (conditions inside functions).

---

## What I built

- `index.html` — output panel plus three interactive parts: a **fee calculator** (functions with parameters/returns), a **date clock** (updates every second with `setInterval`), and **popup playground** buttons for `alert` / `confirm` / `prompt` with the results printed on the page.
- `script.js` — commented demos of function declaration/expression/arrow, parameters (defaults, rest), return values, objects (properties, methods, destructuring, JSON), `Date` usage, callbacks (`setTimeout`, array callbacks), and the three popups.

## Key concepts

- **Three ways to define a function:** declaration (`function f() {}`, hoisted), expression (`const f = function () {}`), and arrow (`const f = (x) => x * 2`, concise, no own `this`). Prefer arrow functions for callbacks.
- **Parameters vs arguments;** defaults (`function f(a = 1)`), rest (`...rest` collects the rest into an array), and `return` — a function without `return` gives `undefined`.
- **A function is a value:** you can store it in a variable, pass it to another function (that's a **callback**), or return it.
- **Objects group related data + behaviour:** `{ name, fee }` properties; methods (`study() {}`); access with dot `obj.name` or bracket `obj['name']`; destructuring pulls fields out: `const { name, fee } = obj`.
- **`JSON.stringify` / `JSON.parse`** convert objects ↔ text — the exact pair localStorage needs on Day 25.
- **`new Date()`** gives the current time; use `getFullYear()`, `getMonth()` (0-based!), `getDate()`, `toLocaleDateString()`/`toLocaleTimeString()` — never hand-build date strings.
- **Callbacks run later:** `setTimeout(fn, ms)` schedules one run; `setInterval(fn, ms)` repeats (remember to `clearInterval` or it never stops). Array methods like `map`/`forEach` are synchronous callbacks.
- **Popups:** `alert(msg)` blocks with OK; `confirm(msg)` returns `true/false`; `prompt(msg)` returns the typed string or `null` (Cancel). Use them for learning — real apps use inline UI (like Day 15's modal).

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Output panel, fee calculator, live clock, popup buttons |
| `script.js` | All demos + widget logic |
| `README.md` | These notes |

## How to run

Double-click `index.html`. The clock ticks every second (stop it with the
button); popup demos use real browser dialogs — allow them if asked.

## Practice ideas

1. Add a `discount(percent)` arrow function and chain it with the fee calculator.
2. Store your birthday in a `Date` and log your age in years, months and days.
3. Replace `setInterval` with a recursive `setTimeout` and explain the difference.
4. Build a `getGreeting(time)` function using `switch` on `getHours()`.
