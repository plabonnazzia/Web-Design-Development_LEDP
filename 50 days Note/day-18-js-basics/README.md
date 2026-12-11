# Day 18 — JavaScript: syntax, variables, data types

**Topic:** Running JS in a page, declaring values safely, and understanding the eight fundamental data types.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 1 of 8.
**Reuses:** day 01 (`<script>` placement), day 14 (form controls used by the demo inputs).

---

## What I built

- `index.html` — output panel + an interactive "type inspector": type any value into the input and the script reports its `typeof`, whether it's "truthy", and what `Number()`/`String()` conversions produce.
- `script.js` — commented demos of: `let`/`const` (and why `var` is avoided), all practical data types with `typeof`, type conversion and coercion gotchas, template literals, and string basics.

## Key concepts

- **`let` for values that change, `const` for everything else** — `const` is the default; `var` (function-scoped, hoisted) is shown only for history.
- **Data types:** `string`, `number`, `boolean`, `null` (intentionally empty), `undefined` (never assigned), `object` (incl. arrays and functions), `bigint`, `symbol` — `typeof null` is famously `"object"` (a legacy bug you should recognise).
- **`typeof` tells you the type of a value** — except `null`, which reports `"object"`; use `=== null` to check for it.
- **Strict equality `===` compares value *and* type** — `"5" === 5` is false, while `==` coerces first and surprises you; always prefer `===`/`!==`.
- **Explicit conversion beats implicit:** `Number("42")`, `String(9)`, `Boolean("")` — know that `Number("")` is `0` and `Number("abc")` is `NaN`.
- **`NaN` is a number that means "not a number"** — and `NaN !== NaN`, so test with `Number.isNaN(x)`.
- **Template literals (backticks) interpolate expressions:** `` `Total: ${price * qty}` `` — cleaner than `+` concatenation.
- **Strings are immutable:** methods like `toUpperCase()` return a *new* string; they never change the original.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Page shell + type-inspector input |
| `script.js` | All demos + inspector logic |
| `README.md` | These notes |

## How to run

Double-click `index.html` (keep both files together). Open DevTools → Console
to see the mirrored `console.log` output; the on-page panel shows the same
demos without needing the console.

## Practice ideas

1. Add a `bigint` demo (`9007199254740993n`) and compare with `number`.
2. Predict the results of `"10" - 5`, `"10" + 5`, `"10" * "2"` before running them.
3. Extend the inspector to report `Array.isArray(value)`.
4. Rewrite one `var` loop from a tutorial using `let` and explain the fix.
