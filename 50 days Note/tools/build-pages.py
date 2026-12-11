#!/usr/bin/env python3
"""Build a static site out of the 50 day folders.

The day folders are plain HTML/CSS/JS, so GitHub Pages can serve them as they
are. The projects under projects/ are WordPress themes and plugins and cannot be
served statically; they are linked to their READMEs instead.

    python3 tools/build-pages.py --out _site
    python3 tools/build-pages.py --check          # validate, write nothing

No dependencies outside the standard library.
"""

from __future__ import annotations

import argparse
import html
import json
import re
import shutil
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SHARE_EXTENSIONS = {
    ".html", ".css", ".js", ".vtt", ".mjs", ".json",
    ".png", ".jpg", ".jpeg", ".gif", ".svg", ".webp", ".ico",
    ".woff", ".woff2", ".ttf", ".md",
}

# One line per phase, used for the group headings on the index page.
PHASES = [
    ("Days 01–05", "HTML", range(1, 6)),
    ("Days 06–12", "CSS and layout", range(6, 13)),
    ("Days 13–17", "Bootstrap 5", range(13, 18)),
    ("Days 18–25", "JavaScript and jQuery", range(18, 26)),
    ("Days 26–31", "Design and slicing", range(26, 32)),
    ("Days 32–37", "PHP and MySQL", range(32, 38)),
    ("Days 38–50", "WordPress", range(38, 51)),
]


def day_dirs() -> list[Path]:
    return sorted(p for p in ROOT.glob("day-*") if p.is_dir())


def day_number(path: Path) -> int:
    match = re.match(r"day-(\d+)", path.name)
    return int(match.group(1)) if match else 999


def day_title(path: Path) -> str:
    """The README's first heading, minus the 'Day NN — ' prefix."""
    readme = path / "README.md"
    if readme.exists():
        for line in readme.read_text(encoding="utf-8").splitlines():
            if line.startswith("# "):
                title = line[2:].strip()
                title = re.sub(r"^Day \d+\s*[—–-]\s*", "", title)
                return title
    return path.name


def check() -> int:
    """Validate the day folders. Returns the number of problems found."""
    problems: list[str] = []
    seen: set[int] = set()

    for path in day_dirs():
        number = day_number(path)
        if number in seen:
            problems.append(f"duplicate day number {number} ({path.name})")
        seen.add(number)

        # Not every day has a page: 27 and 28 are planning documents, 32-37 are
        # PHP exercises and 38-50 are WordPress notes. Those get a README and,
        # for the PHP days, a runnable index.php that needs a local server.
        if not (path / "README.md").is_file():
            problems.append(f"{path.name}: no README.md")
        if not (path / "index.html").is_file() and not (path / "index.php").is_file():
            notes = [f.name for f in path.iterdir() if f.suffix in {".md", ".svg"}]
            if not notes:
                problems.append(f"{path.name}: no page, no notes")

        index = path / "index.html"
        if index.is_file():
            text = index.read_text(encoding="utf-8", errors="replace")
            for attr in re.findall(r'(?:href|src)="([^"#?:]+)"', text):
                if attr.startswith(("http", "//", "mailto:", "tel:", "data:")):
                    continue
                target = (path / attr).resolve()
                if not target.exists():
                    problems.append(f"{path.name}: broken link to {attr}")

    missing = sorted(set(range(1, 51)) - seen)
    for number in missing:
        problems.append(f"day {number:02d} folder is missing")

    if problems:
        print(f"{len(problems)} problem(s):")
        for problem in problems:
            print("  -", problem)
    else:
        print(f"{len(seen)} day folders, no problems")
    return len(problems)


def build(out: Path) -> None:
    if out.exists():
        shutil.rmtree(out)
    out.mkdir(parents=True)

    days = []
    for path in day_dirs():
        number = day_number(path)
        target = out / path.name
        target.mkdir()
        for file in sorted(path.iterdir()):
            if file.is_file() and file.suffix.lower() in SHARE_EXTENSIONS:
                shutil.copy2(file, target / file.name)
        if (path / "index.html").is_file():
            entry, href = "page", f"./{path.name}/index.html"
        elif (path / "index.php").is_file():
            entry, href = "php", f"./{path.name}/README.md"
        else:
            entry, href = "notes", f"./{path.name}/README.md"
        days.append({"number": number, "slug": path.name, "title": day_title(path), "entry": entry, "href": href})

    (out / "days.json").write_text(json.dumps(days, indent=1) + "\n", encoding="utf-8")
    (out / "index.html").write_text(index_html(days), encoding="utf-8")
    (out / ".nojekyll").write_text("", encoding="utf-8")
    print(f"built {len(days)} day pages into {out}")


def index_html(days: list[dict]) -> str:
    by_number = {day["number"]: day for day in days}
    groups = []
    for heading, blurb, numbers in PHASES:
        cards = []
        for number in numbers:
            day = by_number.get(number)
            if not day:
                continue
            badge = "" if day["entry"] == "page" else f' <span class="badge">{day["entry"]}</span>'
            cards.append(
                '        <li class="card">\n'
                f'          <a class="card__num" href="{html.escape(day["href"])}">Day {number:02d}</a>{badge}\n'
                f'          <p class="card__title">{html.escape(day["title"])}</p>\n'
                "        </li>"
            )
        groups.append(
            f'    <section class="group">\n      <h2>{html.escape(heading)} · {html.escape(blurb)}</h2>\n'
            '      <ul class="grid">\n' + "\n".join(cards) + "\n      </ul>\n    </section>"
        )

    projects = sorted((ROOT / "projects").glob("*/README.md"))
    project_items = "\n".join(
        f'        <li><strong>{html.escape(p.parent.name)}</strong> — see its README in the repository</li>'
        for p in projects
    )

    return f"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>50 days of web design — exercises</title>
<style>
  :root {{ color-scheme: light dark; --ink:#16181d; --paper:#fbfaf7; --line:#d9d5cc; --accent:#0b5d5b; }}
  @media (prefers-color-scheme: dark) {{ :root {{ --ink:#eceae4; --paper:#14161a; --line:#33373f; --accent:#6fd0c8; }} }}
  * {{ box-sizing: border-box; }}
  body {{ margin:0; padding:2.5rem 1.25rem 4rem; background:var(--paper); color:var(--ink);
         font:16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }}
  header, main, footer {{ max-width: 62rem; margin: 0 auto; }}
  h1 {{ font-size: clamp(1.9rem, 4vw, 2.6rem); margin:0 0 .4rem; }}
  .lede {{ color: color-mix(in srgb, var(--ink) 72%, transparent); margin:0 0 2rem; }}
  .group h2 {{ font-size:1rem; text-transform:uppercase; letter-spacing:.08em; color:var(--accent);
               border-bottom:1px solid var(--line); padding-bottom:.4rem; margin:2.4rem 0 1rem; }}
  .grid {{ list-style:none; margin:0; padding:0; display:grid; gap:.75rem;
           grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }}
  .card {{ border:1px solid var(--line); border-radius:.6rem; padding:.85rem .9rem; background:color-mix(in srgb, var(--paper) 88%, var(--ink)); }}
  .card__num {{ font-weight:700; color:var(--accent); text-decoration:none; font-variant-numeric: tabular-nums; }}
  .card__num:hover, .card__num:focus-visible {{ text-decoration:underline; }}
  .card__title {{ margin:.3rem 0 0; font-size:.95rem; }}
  .badge {{ font-size:.68rem; text-transform:uppercase; letter-spacing:.06em; border:1px solid var(--line);
            border-radius:1rem; padding:.05rem .45rem; margin-left:.35rem; vertical-align:.12em;
            color:color-mix(in srgb, var(--ink) 60%, transparent); }}
  footer {{ margin-top:3rem; border-top:1px solid var(--line); padding-top:1rem; font-size:.9rem; }}
  a {{ color:var(--accent); }}
</style>
</head>
<body>
<header>
  <h1>Fifty days of web design</h1>
  <p class="lede">Every exercise page, in order. Days marked <span class="badge">page</span> are
     standalone HTML, CSS and JavaScript you can open right here. Days marked
     <span class="badge">php</span> or <span class="badge">notes</span> are code and worksheets that
     need a local PHP server or a WordPress install — their README explains what to run.
     The seven projects under <code>projects/</code> are WordPress themes and plugins, documented
     separately.</p>
</header>
<main>
{chr(10).join(groups)}
    <section class="group">
      <h2>WordPress projects</h2>
      <ul>
{project_items}
      </ul>
    </section>
</main>
<footer>
  <p>Course material. The exercises are the work of the course; the theme and plugin projects
     have their own READMEs with the tests that were run against them.</p>
</footer>
</body>
</html>
"""


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--out", type=Path, default=ROOT / "_site", help="output directory")
    parser.add_argument("--check", action="store_true", help="validate only, write nothing")
    args = parser.parse_args()

    problems = check()
    if problems or args.check:
        return 1 if problems else 0

    build(args.out.resolve())
    return 0


if __name__ == "__main__":
    sys.exit(main())
