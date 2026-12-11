# Day 22 — JavaScript: DOM and events

**Topic:** Selecting and changing page elements, creating nodes, and reacting to user events (including delegation).
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 5 of 8.
**Reuses:** day 18 (`const`/`let`, types), day 20 (conditions in handlers), day 21 (functions as callbacks).

---

## What I built

- `index.html` — a playground page with: a theme-toggle button, an "add task" form that builds list items with `createElement`, a delete-button delegation demo, and an editable card.
- `script.js` — commented coverage of selectors (`getElementById`, `querySelector`, `querySelectorAll`), reading/writing `textContent` vs `innerHTML`, attributes/`dataset`, `classList`, node creation & removal, and events: `click`, `input`, `submit`, `keydown`, `mouseover`, listener options (`{ once }`, `{ passive }`), `preventDefault`, and **event delegation**.

## Key concepts

- **The DOM is a tree of objects created from your HTML** — JavaScript doesn't change the file on disk; it changes the in-memory tree, and the browser re-renders.
- **Select precisely:** `getElementById` (fast, one element) → `querySelector` (any CSS selector, first match) → `querySelectorAll` (all matches, a static NodeList — loop with `forEach`).
- **`textContent` vs `innerHTML`:** `textContent` sets plain text (safe with user input); `innerHTML` parses markup (only use with *your own* strings — never raw user input: XSS risk).
- **`classList.add/remove/toggle/contains`** is the clean way to restyle; avoid `el.className = …` (it wipes all classes).
- **Attributes:** `getAttribute`/`setAttribute`/`removeAttribute`; `dataset.foo` reads `data-foo` attributes (used heavily by Bootstrap's `data-bs-*`).
- **Build elements with `createElement` + `append`/`prepend`/`remove`** — never construct HTML from concatenated user strings.
- **Events = "something happened" callbacks:** `element.addEventListener('click', handler)`; the handler receives an `event` object (`target`, `key`, `value`, `preventDefault()`).
- **Delegation:** listen on a *parent* and check `event.target.closest('li')` — works for elements that don't exist yet and for many repeated items with one listener.
- **`submit` must be `preventDefault()`-ed** when there is no server, or the page reloads (Day 34 will handle it server-side instead).

## Files

| File | Purpose |
| --- | --- |
| `index.html` | DOM playground markup |
| `script.js` | Selectors, DOM changes, event handlers, delegation |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Try: toggling the theme, adding tasks (they persist
for the page session), deleting via the delegated ×, typing in the live-preview
box, and pressing Enter in inputs.

## Practice ideas

1. Add a "clear all" button using `element.replaceChildren()`.
2. Implement a `mouseover` tooltip that reads `data-tip` attributes via delegation.
3. Change the task counter using the list's `children.length` after each add/delete.
4. Add `{ once: true }` to a button and explain what changes.
