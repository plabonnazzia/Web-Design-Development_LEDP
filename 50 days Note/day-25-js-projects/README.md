# Day 25 — Projects: todo app (localStorage) + small quiz

**Topic:** JavaScript module capstone — two complete mini-apps with persistent state and no server.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 8 of 8 (module project).
**Reuses:** day 18 (types, template literals), day 19 (array methods), day 20 (conditions), day 21 (functions/JSON), day 22 (DOM + events), day 07/11 (styling patterns).

---

## What I built

Two vanilla-JS applications on one page, both **persistent with `localStorage`**:

1. **Todo app** — add tasks, toggle done, delete, filter (All / Active / Done), clear completed, live counts. State is saved to `localStorage` under `day25.todos` as JSON (`JSON.stringify`/`parse` from Day 21) and restored on load. Uses `createElement` + `textContent` only (XSS-safe), so `<script>` text typed as a task shows literally.
2. **Quiz** — 5 demo questions, radio answers, graded on submit with per-question ✅/❌ feedback, score `X/5`, and a **best score** persisted in `localStorage` (`day25.quizBest`). Restart clears the attempt (not the best score).

## Key concepts

- **`localStorage` stores strings only** — wrap objects with `JSON.stringify` on save and `JSON.parse` on load, inside `try/catch` because private-mode/blocked storage throws.
- **State lives in one array; the DOM is a render of it** — after every mutation (`add`, `toggle`, `delete`), call `render()`; never edit the DOM and the array in two different code paths.
- **Event delegation survives re-renders:** one listener on the list handles clicks on buttons that didn't exist when the page loaded (Day 22 skill).
- **Forms need `preventDefault()`** — otherwise the browser reloads and wipes your in-memory state (storage would survive, but the UX would not).
- **`crypto.randomUUID()`** gives collision-safe ids (fallback included for older browsers).
- **Quiz grading is pure logic:** compare `selected === correct` per question, count, render feedback — the UI never decides what's right.
- **Render with `textContent`/`createElement`** — user-typed `<b>` stays visible text instead of becoming markup.
- **`file://` caveat:** most browsers allow localStorage on file://, but if your browser isolates it, run `python3 -m http.server` in this folder and open `http://localhost:8000` instead.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Page shell with both app containers |
| `style.css` | Shared styling for both widgets |
| `todo.js` | Todo app (state, render, localStorage) |
| `quiz.js` | Quiz questions, grading, best-score storage |
| `README.md` | These notes |

## How to run

Double-click `index.html` (keep all four files together). Add tasks → reload
the page → they're still there. Answer the quiz → submit → reload → your best
score survived.

## Practice ideas

1. Add an "edit task" button using `prompt()` and the array's `splice`.
2. Add a due-date field (`<input type="date">`) and sort active tasks by it.
3. Extend the quiz with a timer that stores `day25.quizFastest`.
4. Port the todo app to jQuery (Day 23) and diff the two versions.
