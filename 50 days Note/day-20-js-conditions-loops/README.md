# Day 20 — JavaScript: conditions and loops

**Topic:** Making decisions with `if`/`switch`/ternary and repeating work with every loop flavour.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 3 of 8.
**Reuses:** day 18 (comparison operators, types), day 19 (arrays to loop over).

---

## What I built

- `index.html` — output panel plus two interactive widgets: a **grade calculator** (input a mark → `if/else if` chain → grade) and a **multiplication table** generator (input N → nested `for` loops build the N×N table).
- `script.js` — commented demos of `if/else if/else`, `switch`, ternary, logical operators in conditions, and `for`, `while`, `do…while`, `for…of`, `for…in`, `break`/`continue`.

## Key concepts

- **`if (condition) { … } else if (…)` — conditions must evaluate to a boolean**; truthy/falsy rules apply (`0`, `""`, `null`, `undefined`, `NaN`, `false` are falsy).
- **Order matters in an `else if` chain** — the first true branch wins; put the most specific checks first.
- **`switch (value)` compares with strict equality (`===`) per `case`** — and each `case` needs `break` (or `return`) or execution *falls through* to the next one; `default` handles everything else.
- **Ternary `cond ? a : b` is great for inline choices**, unreadable when nested more than once.
- **`for (let i = 0; i < n; i++)` = init; test; step** — the classic counted loop; declare the counter *inside* the loop with `let` so it can't leak.
- **`while` runs while the condition is true — check it must be able to become false**, or you get an infinite loop; `do…while` always runs the body at least once (good for menus).
- **`for…of` iterates values (arrays, strings), `for…in` iterates keys (objects)** — use `for…of` for lists almost always.
- **`continue` skips one iteration; `break` exits the whole loop** — labelled loops exist but are rare.
- **Looping an array with its index is easiest with `forEach` or `for…of` + index counter** — see Day 19.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Output panel + two interactive widgets |
| `script.js` | Condition and loop demos + widget logic |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Try marks like `-5`, `101`, `45` in the calculator,
and `0`/`-3` in the table generator to see the validation branches.

## Practice ideas

1. Add a `switch`-based day-name lookup (`0` → Sunday … `6` → Saturday).
2. Print all numbers from 1–50 that are divisible by 3 using `continue`.
3. Build a "guess the number" loop with `while` and `prompt()` (Day 21 covers popups).
4. Convert the `for…of` grade loop to `forEach` and compare readability.
