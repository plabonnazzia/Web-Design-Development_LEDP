# Day 19 — JavaScript: arrays, array methods, operators

**Topic:** Storing lists of data and transforming them with the core array methods; the full operator toolbox.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 2 of 8.
**Reuses:** day 18 (data types, `const`/`let`, template literals).

---

## What I built

- `index.html` — output panel plus an interactive demo: a mini "marksheet" where a button runs `map`/`filter`/`reduce` over dummy student marks and prints a formatted table.
- `script.js` — commented coverage of: array creation and mutation, non-mutating vs mutating methods, `map`/`filter`/`reduce`/`forEach`/`sort`/`includes`/`slice`/`spread`, and arithmetic, assignment, comparison, logical, ternary, `typeof`, string and `??`/`?.` operators.

## Key concepts

- **Arrays are objects holding ordered values:** `const list = [1, 2, 3]` — the binding is const, but `push` still works; the *replacement* of the whole array is what `const` blocks.
- **Mutating vs non-mutating methods — the critical split:**
  - mutates in place: `push`, `pop`, `shift`, `unshift`, `splice`, `sort`, `reverse`;
  - returns a new array/string: `map`, `filter`, `slice`, `concat`, `join`, `includes`, `slice`.
  Always know which one you are calling — it is the #1 source of bugs.
- **`map` transforms every item, `filter` keeps items passing a test, `reduce` folds a list into one value** (sum, average, lookup object) — these three replace most hand-written loops.
- **`sort()` sorts *lexicographically* by default:** `[10, 9, 100].sort()` → `[10, 100, 9]`; pass a comparator: `.sort((a, b) => a - b)`.
- **Access with `[]`, dynamic keys with variables;** `length` is a property, not a method; out-of-range reads give `undefined`, not an error.
- **Spread `[...old, newItem]` copies arrays immutably** — pairs perfectly with `const`.
- **Comparison:** `===`/`!==` strict; `<` `>` work on strings too (UTF-16 order) — convert with `Number()` when comparing numeric text.
- **Logical operators double as defaults:** `value || fallback` (falsy check) and the newer `value ?? fallback` (only `null`/`undefined`); `&&` short-circuits before running the right side.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Output panel + marksheet button |
| `script.js` | Operator and array-method demos |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Watch the console for the same logs; click
**Run marksheet demo** to see `map` + `filter` + `reduce` working together.

## Practice ideas

1. Add `sort()` by marks descending using a comparator and print the top 3.
2. Show the difference between `[1,2,3].slice()` and `[1,2,3].splice()` with logs.
3. Use `reduce` to count how many students failed (< 40) in the dummy data.
4. Rewrite one `for` loop from Day 20's preview using `forEach`.
