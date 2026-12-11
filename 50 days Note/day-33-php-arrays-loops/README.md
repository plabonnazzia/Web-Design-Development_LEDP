# Day 33 — PHP: arrays, conditions, loops, functions, date/time

**Topic:** The core language constructs every PHP app is built from.
**Course unit:** PHP/MySQL module (course outline days 32–37) · day 2 of 6.
**Reuses:** day 19/20/21 (the same concepts in JavaScript — compare as you read), day 32 (echo, strings).

---

## What I built

`index.php` — one page covering:

- indexed arrays, associative arrays, `foreach`, array functions (`count`, `array_push`, `in_array`, `array_keys`, `array_sum`, `sort`/`ksort`, `array_merge`, `array_filter`),
- control flow: `if/elseif/else`, `switch`, ternary, comparison (`===`), logical operators,
- loops: `for`, `while`, `do…while`, `foreach` (and why `foreach` wins for lists),
- functions: declaration, parameters, default values, return values, `use`-free closures, variable functions vs named,
- date/time: `date()`, `strtotime()`, `DateTime`, relative strings (`'-7 days'`), timestamps — **exactly the tool the NEW-badge rule needs** (day 30 in JS → project 01 in PHP).

## Key concepts

- **PHP arrays are ordered maps** — one structure covers lists *and* dictionaries: `[0 => 'a', 'name' => 'b']`.
- **`foreach ($list as $key => $value)`** is the idiomatic loop; index loops are for when you need the position math.
- **Comparison discipline:** `===` checks type **and** value (`'1' === 1` is false); `==` coerces — use it only when you mean to.
- **`switch` uses loose comparison historically, but `match` (PHP 8) uses strict** — this course shows `switch` (taught in 2020 syllabus) and notes `match` as the modern alternative.
- **Functions are first-class:** declare with `function name($a, $b = default)`, return with `return` (no `return` → `null`), pass closures anonymously: `array_filter($x, fn($v) => $v > 0)`.
- **Scope:** variables inside functions are local unless `global` (avoid) — prefer parameters and returns.
- **`date('Y-m-d')` is the canonical date format** for storage and comparison (sortable, unambiguous).
- **`strtotime('-7 days')` parses English-ish relative strings into timestamps** — the whole NEW-badge rule is `strtotime(date('Y-m-d')) >= strtotime('-7 days')`.
- **Timezone matters:** set `date_default_timezone_set('Asia/Dhaka')` once per app or your "today" shifts.

## Files

| File | Purpose |
| --- | --- |
| `index.php` | All demos rendered as tables/lists |
| `README.md` | These notes |

## How to run

```bash
cd day-33-php-arrays-loops
php -S localhost:8000
# open http://localhost:8000
```

XAMPP: copy into `htdocs` as before. No database needed.

## Practice ideas

1. Reimplement the day-20 grade calculator (`if/elseif`) in PHP.
2. Use `array_filter` to list only courses with fee > 10000 (dummy fees).
3. Print every Friday of the current month with a `while` loop + `strtotime`.
4. Write `function is_new(string $date): bool` implementing the 7-day rule — you'll reuse it on day 37.
