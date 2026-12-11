#!/usr/bin/env python3
"""Structural checks for the repository. No WordPress, no network.

    python3 tools/check-repo.py            # human output, exit 1 on problems
    python3 tools/check-repo.py --quiet    # only problems

Checks:
  * every project has a README, a theme, a plugin, one .pot in each, demo content
  * every WXR imports as XML and has <item> and <wp:term> children
  * every .pot has a header and at least one string
  * every package's Text Domain matches its folder and its .pot file
    (this is the check that catches "the plugin ships translations nobody
    can ever load", which is exactly what project 07 had)
  * every JSON file parses
  * the workflows and docker-compose.yml parse (when PyYAML is installed)
"""

from __future__ import annotations

import argparse
import glob
import json
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
WP_NS = {"wp": "http://wordpress.org/export/1.2/"}

problems: list[str] = []
checks = 0


def check(label: str, ok: bool, detail: str = "") -> None:
    global checks
    checks += 1
    if ok:
        if not QUIET:
            print(f"  ok   {label}{(' — ' + detail) if detail else ''}")
    else:
        print(f"  FAIL {label}{(' — ' + detail) if detail else ''}")
        problems.append(label)


def project_structure() -> None:
    print("\nProject structure")
    for project in sorted((ROOT / "projects").iterdir()):
        if not project.is_dir():
            continue
        missing = []
        if not (project / "README.md").is_file():
            missing.append("README.md")
        for kind in ("theme", "plugin"):
            if not (project / kind).is_dir():
                missing.append(f"{kind}/")
            elif not list((project / kind).glob("*/languages/*.pot")):
                missing.append(f"{kind} .pot")
        if not list((project / "demo-content").glob("*.xml")):
            missing.append("demo-content")
        if not list((project / "tests").glob("matrix*.py")):
            missing.append("tests/matrix*.py")
        check(project.name, not missing, ", ".join(missing))


def wxr_files() -> None:
    print("\nDemo content (WXR)")
    for wxr in sorted((ROOT / "projects").glob("*/demo-content/*.xml")):
        label = f"{wxr.parent.parent.name}/{wxr.name}"
        try:
            root = ET.parse(wxr).getroot()
        except ET.ParseError as error:
            check(label, False, f"not XML: {error}")
            continue
        items = root.findall("./channel/item")
        terms = root.findall("./channel/wp:term", WP_NS)
        kinds = {
            (item.findtext("wp:post_type", default="", namespaces=WP_NS) or "")
            for item in items
        }
        thin = [item for item in items if item.find("wp:post_type", WP_NS) is None]
        ok = bool(items) and bool(terms) and not thin and len(kinds) >= 1
        check(
            label,
            ok,
            f"{len(items)} items, {len(terms)} terms, types: {', '.join(sorted(k for k in kinds if k))}",
        )


def pot_files() -> None:
    print("\nTranslation templates")
    for pot in sorted((ROOT / "projects").glob("*/*/*/languages/*.pot")):
        text = pot.read_text(encoding="utf-8", errors="replace")
        strings = text.count("\nmsgid ") + text.startswith("msgid ")
        header = "Content-Type: text/plain; charset=UTF-8" in text
        check(f"{pot.parent.parent.name}/{pot.name}", strings > 1 and header, f"{max(strings - 1, 0)} strings")


def text_domains() -> None:
    """The header, the folder and the .pot have to agree, or no string translates."""
    print("\nText domains")
    import re  # noqa: PLC0415 -- only this check needs it

    for kind in ("theme", "plugin"):
        for src in sorted((ROOT / "projects").glob("*/" + kind + "/*")):
            slug = src.name
            if kind == "theme":
                main = src / "style.css"
            else:
                main = src / f"{slug}.php"
            if not main.exists():
                check(f"{slug}: header file", False, f"{main.name} is missing")
                continue
            head = main.read_text(encoding="utf-8", errors="replace")[:4000]
            found = re.search(r"^\s*(?:\*\s*)?Text Domain:\s*(\S+)", head, re.M)
            domain = found.group(1) if found else ""
            pot = src / "languages" / f"{slug}.pot"
            pot_domain = ""
            if pot.exists():
                hit = re.search(r'"X-Domain:\s*([^\\"]+)', pot.read_text(encoding="utf-8", errors="replace"))
                pot_domain = hit.group(1) if hit else ""
            ok = domain == slug and slug == pot_domain
            detail = f"header '{domain}' · pot '{pot_domain}'" if domain or pot_domain else "no Text Domain"
            check(f"{slug}", ok, detail)


def json_files() -> None:
    print("\nJSON")
    patterns = [
        "blueprints/*.json",
        "*.json",
        ".htmlvalidate.json",
        "projects/*/tests/*.json",
    ]
    files: list[str] = []
    for pattern in patterns:
        files += glob.glob(str(ROOT / pattern))
    bad = []
    for path in files:
        try:
            json.loads(Path(path).read_text(encoding="utf-8"))
        except json.JSONDecodeError as error:
            bad.append(f"{Path(path).name}: {error}")
    check(f"{len(files)} JSON files parse", not bad, "; ".join(bad))


def yaml_files() -> None:
    print("\nYAML")
    try:
        import yaml  # noqa: PLC0415
    except ImportError:
        check("PyYAML installed", True, "skipped — pip install pyyaml to check the workflows")
        return

    files = sorted(glob.glob(str(ROOT / ".github/workflows/*.yml"))) + [str(ROOT / "docker-compose.yml")]
    bad = []
    for path in files:
        try:
            yaml.safe_load(Path(path).read_text(encoding="utf-8"))
        except yaml.YAMLError as error:
            bad.append(f"{Path(path).name}: {error}")
    check(f"{len(files)} YAML files parse", not bad, "; ".join(bad))


def main() -> int:
    global QUIET
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--quiet", action="store_true", help="print only problems")
    QUIET = parser.parse_args().quiet

    project_structure()
    wxr_files()
    pot_files()
    text_domains()
    json_files()
    yaml_files()

    print()
    if problems:
        print(f"{len(problems)} problem(s) out of {checks} checks")
        return 1
    print(f"all {checks} checks passed")
    return 0


QUIET = False

if __name__ == "__main__":
    sys.exit(main())
