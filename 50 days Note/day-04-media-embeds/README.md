# Day 04 — iframe, meta, entities, audio, video, YouTube embed

**Topic:** Page metadata, special characters, and embedding media and other pages.
**Course unit:** HTML module (course outline days 1–5) · day 4 of 5.
**Reuses:** day 01 (head/meta), day 02 (attributes, figure/figcaption).

---

## What I built

- `index.html` — demos for the important `<meta>` tags, an HTML entity cheat-sheet, a local `<iframe>` (safe, same-origin), HTML5 `<audio>` and `<video>` with a real WebVTT caption track, and a privacy-enhanced YouTube embed (`youtube-nocookie.com`).
- `frame-content.html` — the small page loaded inside the iframe (external sites like example.com refuse to be framed, which is why the demo page is local).
- `captions.vtt` — a valid WebVTT track file for the video.

## Key concepts

- **`charset` and `viewport` are the two meta tags every page needs** — without `charset` Bangla/English mixed text can be garbled; without `viewport` the page looks zoomed-out on phones.
- **`description` and `robots` meta tags influence search results** — they do not change the visible page.
- **HTML entities escape reserved characters:** `&amp;` `&lt;` `&gt;` `&quot;` `&#39;`, plus useful symbols like `&copy;`, `&reg;`, `&trade;`, `&mdash;`, `&hellip;`, `&#9733;`.
- **`<iframe>` embeds another document** inside the current one; it needs a `title` attribute for accessibility, and most big sites send `X-Frame-Options: DENY` — that is a security feature, so demo iframes should load local files.
- **`<video>`/`<audio>` accept multiple `<source>` files** so browsers can pick a format they support; `controls` is mandatory for keyboard users, `preload="metadata"` keeps bandwidth low, `poster` shows before playback.
- **Captions are `<track kind="captions">` pointing at a `.vtt` file** (WebVTT format: `WEBVTT` header, numbered cues, `00:00:00.000 --> 00:00:04.000` timestamps).
- **YouTube's nocookie embed** (`youtube-nocookie.com/embed/ID`) only contacts YouTube when the visitor presses play — better privacy; always wrap it in a responsive container with `allowfullscreen` and a `title`.
- **Media files need licences:** everything in this repo is either written by me, CC0, or a placeholder service (picsum) — no copyrighted stock media.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Meta tags, entities, iframe, audio, video, YouTube embed |
| `style.css` | Sizes the iframe and the responsive video wrapper |
| `frame-content.html` | Local page shown inside the iframe |
| `captions.vtt` | WebVTT caption track for the video |
| `README.md` | These notes |

## How to run

Double-click `index.html`. The video/audio files and the YouTube frame are
external (network needed); the iframe, entities and meta demos work offline.
The video is MDN's CC0 sample (`flower.mp4` + captions).

## Practice ideas

1. Add `<meta name="robots" content="noindex">` and explain in one sentence what it is for.
2. Write a paragraph containing at least five different entities, including a literal `<p>` shown as text.
3. Record a 10-second phone video, convert it to MP4, and embed it with your own `captions.vtt`.
4. Try framing `https://example.com` in an iframe, read the console error, and explain X-Frame-Options in your notes.
