# Day 03 — Tables and forms

**Topic:** Structured tabular data and the HTML form controls that collect user input.
**Course unit:** HTML module (course outline days 1–5) · day 3 of 5.
**Reuses:** day 02 (lists, links, attributes, dummy-data rule).

---

## What I built

`index.html` with two halves:

1. **A class schedule table** — `<table>`, `<caption>`, `<thead>/<tbody>`, `<th scope>`, `colspan`, and a striped-friendly structure that CSS (day 07) will style.
2. **A full admission enquiry form** — every common control: text, email, tel, number, date, select, textarea, radio, checkbox, fieldset/legend, `required`, `placeholder`, `pattern`, `min/max`, and a reset button. All demo data is obviously fake (`01XXXXXXXXX`).

Submitting the form reloads the page (`action="#"`), because real processing
comes in Day 34 (PHP) and inside WordPress later.

## Key concepts

- **Tables are for data, not layout:** `thead` for headers, `tbody` for rows, `tfoot` for totals — never use tables to position page sections.
- **`<th scope="col|row">` tells screen readers** what a header cell labels; without it a blind user hears orphan numbers.
- **`caption` titles the table** and is read first by assistive technology.
- **Every input needs a `<label for="…"`>** tied to the control's `id` — clicking the label focuses the field, and screen readers announce it.
- **Pick the right `type`:** `email`, `tel`, `number`, `date` give mobile users a matching keyboard/picker and basic browser validation for free.
- **`required`, `pattern`, `min`, `max`, `maxlength`** are native validation — the browser blocks bad input before any server code runs.
- **Group related controls** with `fieldset` + `legend` (e.g. "Preferred batch") so the relationship is clear to everyone.
- **`name` is what sends data:** without a `name`, the control's value is never submitted; `value` is the default content.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Schedule table + admission enquiry form |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Try submitting the empty form — the browser's
native validation messages appear because of the `required` attributes.

## Practice ideas

1. Add a `pattern="[0-9]{11}"` to a phone field and observe the custom error message.
2. Extend the table with a `tfoot` row that sums the weekly hours using `colspan`.
3. Convert one radio group into a `select` dropdown and compare the keyboard experience.
4. Run the page through the W3C validator and fix the reported issues.
