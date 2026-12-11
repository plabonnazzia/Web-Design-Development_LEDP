#!/usr/bin/env python3
"""Build the release artefacts: 14 theme/plugin zips, their checksums, and the
two repository archives.

    python3 tools/build-dist.py                 # dist/*.zip + manifest + checksums
    python3 tools/build-dist.py --repo-zips     # also the two repo archives
    python3 tools/build-dist.py --repo-zips --out /tmp/dist

Every theme and plugin folder under projects/*/theme and projects/*/plugin is
zipped with its own folder as the top level, which is what WordPress expects
when you use "Upload Theme" / "Upload Plugin". Zips are byte-identical between
runs: entries are sorted and carry a fixed timestamp, so a release archive can
be diffed against the previous one.

Nothing here is installed by this script. `--verify` (see the end of this file)
unzips each archive and checks its headers without needing WordPress.
"""

from __future__ import annotations

import argparse
import hashlib
import os
import re
import shutil
import sys
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FIXED_DATE = (2026, 12, 10, 0, 0, 0)  # for reproducible archives
SKIP_DIRS = {".git", "node_modules", "vendor", "dist", "_site", "__pycache__", ".phpcs-cache"}
# Two archives, two meanings. "with-git" is the working tree plus history, with
# the dependency trees left in so it runs offline straight after unzipping.
# "clean" is what a reader or a marker needs: no history, no dependencies.
SKIP_ALWAYS = {"dist", "_site", "__pycache__", ".phpcs-cache"}
CLEAN_SKIP = SKIP_ALWAYS | {".git", "vendor", "node_modules"}
# For pushing to GitHub: keep the history, drop what .gitignore ignores anyway,
# so the archive is the repository rather than the working directory.
GITHUB_SKIP = SKIP_ALWAYS | {"vendor", "node_modules"}
SKIP_NAMES = {".DS_Store", "Thumbs.db", ".gitignore", ".phpcs-cache"}
SKIP_SUFFIXES = (".log", ".pyc", ".orig", ".rej")

THEME_HEADERS = ("Theme Name", "Version", "License", "Text Domain")
PLUGIN_HEADERS = ("Plugin Name", "Version", "License", "Text Domain", "Requires PHP")


def collect(src: str) -> list[str]:
    """Every file under src, relative to it, sorted, minus the usual junk."""
    out = []
    for base, dirs, names in os.walk(src):
        dirs[:] = sorted(d for d in dirs if d not in SKIP_DIRS)
        for name in sorted(names):
            if name in SKIP_NAMES or name.endswith(SKIP_SUFFIXES):
                continue
            path = os.path.join(base, name)
            out.append(os.path.relpath(path, src).replace(os.sep, "/"))
    return sorted(out)


def write_zip(src: str, slug: str, dest: str) -> tuple[int, int]:
    files = collect(src)
    tmp = dest + ".part"
    with zipfile.ZipFile(tmp, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for rel in files:
            path = os.path.join(src, rel)
            info = zipfile.ZipInfo(f"{slug}/{rel}", date_time=FIXED_DATE)
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = (0o644 & 0xFFFF) << 16
            with open(path, "rb") as fh:
                zf.writestr(info, fh.read())
    os.replace(tmp, dest)
    return len(files), os.path.getsize(dest)


def header_block(text: str, limit: int = 8192) -> str:
    """The leading comment of a PHP file, which is where WordPress looks."""
    head = text[:limit]
    start = head.find("/*")
    end = head.find("*/", start + 2)
    return head[start : end + 2] if start != -1 and end != -1 else ""


def header_lines(block: str) -> list[str]:
    """Header lines with the comment furniture removed, so a PHP docblock and a
    style.css comment block are read the same way."""
    lines = []
    for line in block.splitlines():
        line = re.sub(r"^\s*(/\*\*?|\*/|\*)", "", line).strip()
        if line:
            lines.append(line)
    return lines


def find_main_file(src: str, *, plugin: bool) -> str | None:
    """style.css for a theme; the plugin file carrying 'Plugin Name:' otherwise."""
    if not plugin:
        return "style.css" if os.path.exists(os.path.join(src, "style.css")) else None
    named = os.path.join(src, os.path.basename(src) + ".php")
    candidates = [named] if os.path.exists(named) else []
    candidates += [os.path.join(src, n) for n in sorted(os.listdir(src)) if n.endswith(".php")]
    for path in candidates:
        with open(path, encoding="utf-8", errors="replace") as fh:
            if "Plugin Name:" in header_block(fh.read()):
                return os.path.relpath(path, src)
    return None


def check_headers(src: str, *, plugin: bool) -> list[str]:
    main = find_main_file(src, plugin=plugin)
    if not main:
        return [f"no {'plugin' if plugin else 'theme'} header file found"]
    with open(os.path.join(src, main), encoding="utf-8", errors="replace") as fh:
        block = header_block(fh.read())
    wanted = PLUGIN_HEADERS if plugin else THEME_HEADERS
    flat = "\n".join(header_lines(block))
    missing = [name for name in wanted if not re.search(rf"^{name}:", flat, re.M)]
    problems = [f"{main} is missing the '{m}' header" for m in missing]
    version = re.search(r"^Version:\s*(\S+)", flat, re.M)
    if not version:
        problems.append(f"{main} has no Version")
    slug = os.path.basename(src)
    pot = os.path.join(src, "languages", f"{slug}.pot")
    if not os.path.exists(pot):
        problems.append(f"languages/{slug}.pot is missing")
    textdomain = re.search(r"^Text Domain:\s*(\S+)", flat, re.M)
    if textdomain and textdomain.group(1) != slug:
        problems.append(f"Text Domain '{textdomain.group(1)}' does not match the folder '{slug}'")
    return problems


def human(size: int) -> str:
    return f"{size / 1024:.0f} KB"


def verdict(problems: list[str]) -> str:
    return "ok" if not problems else "PROBLEM"


def build_units(out: str) -> list[tuple[str, str, bool, int, int, list[str]]]:
    """(slug, kind, is_plugin, files, bytes, problems) for every theme and plugin."""
    units = []
    projects = sorted(d for d in os.listdir(os.path.join(ROOT, "projects")) if d[:2].isdigit())
    for project in projects:
        for kind, is_plugin in (("theme", False), ("plugin", True)):
            base = os.path.join(ROOT, "projects", project, kind)
            if not os.path.isdir(base):
                continue
            for slug in sorted(os.listdir(base)):
                src = os.path.join(base, slug)
                if not os.path.isdir(src):
                    continue
                problems = check_headers(src, plugin=is_plugin)
                if find_main_file(src, plugin=is_plugin) is None:
                    units.append((slug, kind, is_plugin, 0, 0, problems))
                    continue
                files, size = write_zip(src, slug, os.path.join(out, f"{slug}.zip"))
                units.append((slug, kind, is_plugin, files, size, problems))
    return units


def verify_zips(out: str, units) -> list[str]:
    """Read every archive back: it must open, contain its folder, and keep its headers."""
    problems = []
    for slug, kind, is_plugin, _, _, _ in units:
        path = os.path.join(out, f"{slug}.zip")
        if not os.path.exists(path):
            problems.append(f"{slug}.zip was not created")
            continue
        with zipfile.ZipFile(path) as zf:
            bad = zf.testzip()
            if bad:
                problems.append(f"{slug}.zip is corrupt at {bad}")
                continue
            names = zf.namelist()
            if not names or any(not n.startswith(f"{slug}/") for n in names):
                problems.append(f"{slug}.zip has entries outside {slug}/")
            main = f"{slug}/style.css" if not is_plugin else None
            if main and main not in names:
                problems.append(f"{slug}.zip has no {main}")
            if not is_plugin and main:
                block = header_block(zf.read(main).decode("utf-8", "replace"))
                if "Theme Name:" not in block:
                    problems.append(f"{slug}.zip: style.css lost its Theme Name header")
            if is_plugin:
                php = [n for n in names if n.startswith(f"{slug}/") and n.count("/") == 1 and n.endswith(".php")]
                if not any("Plugin Name:" in header_block(zf.read(n).decode("utf-8", "replace")) for n in php):
                    problems.append(f"{slug}.zip has no plugin header in its top-level PHP files")
    return problems


def repo_zips(out_parent: str) -> list[tuple[str, int, int]]:
    """The two archives of the repository itself, written to the parent directory."""
    name = os.path.basename(ROOT)
    plans = {
        f"{name}-with-git.zip": SKIP_ALWAYS,
        f"{name}-clean.zip": CLEAN_SKIP,
        f"{name}-github.zip": GITHUB_SKIP,
    }
    built = []
    for archive, skip in plans.items():
        dest = os.path.join(out_parent, archive)
        tmp = dest + ".part"
        count = 0
        with zipfile.ZipFile(tmp, "w", zipfile.ZIP_DEFLATED, compresslevel=6) as zf:
            for base, dirs, names in os.walk(ROOT):
                rel_base = os.path.relpath(base, ROOT)
                if skip:
                    dirs[:] = sorted(d for d in dirs if d not in skip)
                else:
                    dirs[:] = sorted(dirs)
                for fname in sorted(names):
                    if fname.endswith(SKIP_SUFFIXES):
                        continue
                    if fname in (".DS_Store", "Thumbs.db"):
                        continue
                    if not skip and fname.endswith((".pyc", ".log")):
                        continue
                    path = os.path.join(base, fname)
                    arc = os.path.join(name, rel_base, fname) if rel_base != "." else os.path.join(name, fname)
                    info = zipfile.ZipInfo(arc.replace(os.sep, "/"), date_time=FIXED_DATE)
                    info.compress_type = zipfile.ZIP_DEFLATED
                    mode = 0o755 if os.access(path, os.X_OK) else 0o644
                    info.external_attr = (mode & 0xFFFF) << 16
                    with open(path, "rb") as fh:
                        zf.writestr(info, fh.read())
                    count += 1
        os.replace(tmp, dest)
        built.append((archive, count, os.path.getsize(dest)))
    return built


CHECKLIST = "The manual checklist lives in docs/final-manual-checklist.md.\n"


def main() -> int:
    ap = argparse.ArgumentParser(description="Build the release zips.")
    ap.add_argument("--out", default=os.path.join(ROOT, "dist"), help="where the theme/plugin zips go")
    ap.add_argument("--repo-zips", action="store_true", help="also write the two repository archives")
    ap.add_argument("--repo-out", default=os.path.dirname(ROOT), help="where the repository archives go")
    args = ap.parse_args()

    os.makedirs(args.out, exist_ok=True)
    for stale in os.listdir(args.out):
        if stale.endswith(".zip") or stale in ("manifest.txt", "CHECKSUMS.txt"):
            os.remove(os.path.join(args.out, stale))

    print(f"building into {args.out}\n")
    units = build_units(args.out)
    print(f"{'archive':28} {'kind':8} {'files':>5} {'size':>8}  headers")
    print("-" * 66)
    problems = []
    for slug, kind, is_plugin, files, size, unit_problems in units:
        print(f"{slug + '.zip':28} {kind:8} {files:>5} {human(size):>8}  {verdict(unit_problems)}")
        problems += [f"{slug}: {p}" for p in unit_problems]

    problems += verify_zips(args.out, units)

    themes = sum(1 for u in units if not u[2])
    plugins = len(units) - themes
    manifest = [f"{slug}.zip\t{kind}\t{files} files\t{size} bytes" for slug, kind, _, files, size, _ in units]
    with open(os.path.join(args.out, "manifest.txt"), "w", encoding="utf-8") as fh:
        fh.write(f"# {themes} themes + {plugins} plugins, built from {os.path.basename(ROOT)}\n")
        fh.write("\n".join(manifest) + "\n")

    sums = []
    for slug, *_ in units:
        path = os.path.join(args.out, f"{slug}.zip")
        digest = hashlib.sha256(open(path, "rb").read()).hexdigest()
        sums.append(f"{digest}  {slug}.zip")
    with open(os.path.join(args.out, "CHECKSUMS.txt"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(sums) + "\n")

    checklist_src = os.path.join(ROOT, "docs", "final-manual-checklist.md")
    if os.path.exists(checklist_src):
        shutil.copyfile(checklist_src, os.path.join(args.out, "FINAL-CHECKLIST.md"))
    else:
        with open(os.path.join(args.out, "FINAL-CHECKLIST.md"), "w", encoding="utf-8") as fh:
            fh.write(CHECKLIST)

    print(f"\n{themes} themes + {plugins} plugins, {len(problems)} problems")
    for problem in problems:
        print(f"  ! {problem}")

    if args.repo_zips:
        print("\nrepository archives:")
        for archive, count, size in repo_zips(args.repo_out):
            print(f"  {os.path.join(args.repo_out, archive)}  {count} files  {human(size)}")

    return 1 if problems else 0


if __name__ == "__main__":
    sys.exit(main())
