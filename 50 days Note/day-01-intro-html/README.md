# Day 01 — Setup, the Internet/WWW, editors, and your first HTML5 document

**Topic:** What the web is, how a browser loads a page, picking an editor, writing the first HTML5 document.
**Course unit:** HTML module (course outline days 1–5) · day 1 of 5.
**Reuses:** nothing yet — this is the starting point of the course.

---

## What I built

A single, heavily commented `index.html` that is a valid HTML5 document. Every
structural tag (`<!DOCTYPE html>`, `<html lang>`, `<head>`, `<meta>`, `<title>`,
`<body>`) is explained inline so the file doubles as study notes. The visible
page shows a welcome message and a short checklist for the day.

## Key concepts

- **Internet vs. WWW:** the Internet is the global network of cables and routers; the World Wide Web is the system of pages that travels over it using HTTP/HTTPS.
- **How a page loads:** browser asks a DNS server for the domain → opens a TCP/TLS connection → sends `GET /` → the server replies with HTML → the browser parses it and requests CSS, images and scripts.
- **Client and server:** your browser is the client; the machine that answers with files is the server. Every website you visit works this way.
- **HTML = markup, not a programming language:** tags describe meaning (heading, paragraph, list); the browser decides how they look.
- **Anatomy of an element:** opening tag `<p>`, content, closing tag `</p>`; most tags nest, and nesting must not overlap.
- **The head holds metadata:** character set (`utf-8`), `viewport` for mobile screens, and `title` (the browser tab text) — none of it is shown inside the page body.
- **HTML5 doctype is one short line:** `<!DOCTYPE html>` switches the browser into standards mode.
- **Editors:** any text editor works; I used a plain editor with UTF-8 and 2-space indentation (see `.editorconfig` at the repo root). VS Code, Sublime, Notepad++ and Kate are all fine choices.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | First HTML5 document with explanatory comments |
| `README.md` | These notes |

## How to run

No server, no build step: **double-click `index.html`** (or drag it into any
browser). It runs from `file://` and needs no internet connection.

## Practice ideas

1. Change the `<title>` and reload — find where the new text appears in the browser tab.
2. Add a second paragraph and an `<h2>` heading inside `<body>`; open the browser's "View Source" to confirm your tags arrived unchanged.
3. Delete `<!DOCTYPE html>` and refresh in "developer tools → elements" — observe how quirks mode changes layout.
4. Type `<p>Hello` without the closing tag, then run the file through the W3C validator and read the error it reports.
