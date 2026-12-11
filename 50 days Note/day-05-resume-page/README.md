# Day 05 — Mini project: resume page

**Topic:** Combining everything from days 01–04 into one real page: semantic structure, links, images, lists and a table.
**Course unit:** HTML module (course outline days 1–5) · day 5 of 5 (module project).
**Reuses:** day 01 (document shell), day 02 (text, links, images, lists), day 03 (table), day 04 (meta tags, entities).

---

## What I built

A complete, **HTML-only resume** for a fictional applicant. It uses semantic
sections (`header`, `main`, `section`, `hgroup`), a skills list, an education
table, a photo from `picsum.photos`, and `mailto:`/`tel:` contact links.

Honesty notes:

- The person ("Rahim Uddin") is **demo data**, the phone is `01XXXXXXXXX`,
  the email is `@example.com` — nothing here refers to a real individual.
- It is deliberately **unstyled** (no CSS yet) — styling starts on Day 06,
  and the layout exercise at the end asks you to come back and style it.

## Key concepts

- **Semantic HTML first:** a resume is a document, so use `header`, `main`, `section`, `h1`…`h3` — divs are a last resort, and screen readers/ATS parsers rely on this structure.
- **One `h1` = your name;** every section gets an `h2`, sub-blocks an `h3`.
- **Text resumes must stay machine-readable:** tables for tabular data (education history), plain lists for skills — never text baked into images.
- **Contact links are actionable:** `mailto:` opens the mail client, `tel:` dials on phones, and external profile links open with `rel="noopener noreferrer"`.
- **`alt` text on the photo must describe the person's photo purpose**, not repeat the name.
- **Meta tags make the file shareable:** title, description and `og:` tags mean the page previews correctly when sent to someone.
- **Dummy-data discipline:** this repo never publishes real phone numbers, emails or employers — every value is obviously fake.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | The complete resume page |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Works offline except for the placeholder photo.

## Practice ideas

1. Translate the resume into Bangla (`<html lang="bn">`) and check that the glyphs render correctly.
2. Add a "Projects" section with three nested unordered lists.
3. After Day 08, return here and add `style.css` — compare the before/after.
4. Export the page to PDF from the browser and check the print layout.
