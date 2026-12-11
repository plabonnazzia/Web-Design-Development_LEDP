#!/usr/bin/env python3
"""Generate one WordPress Playground blueprint per project.

A blueprint is a JSON file that tells https://playground.wordpress.net/ what to
install and import, so a reader can try a project without a server. Each one
installs the project's plugin and theme zips, imports the WXR demo content
through the real importer, and finishes with a little PHP that sets the front
page and pretty permalinks.

The zips live in dist/ and are built by .github/workflows/release.yml, so the
URLs only resolve once the repository is published and a release exists. That is
why the owner/repository are arguments:

    python3 tools/make-blueprints.py --owner yourname --repo wordpress-web-design-50-days
    python3 tools/make-blueprints.py --check      # structure only, no writes

Without --owner the placeholder PUBLISH-ME is used and every blueprint says so
in its description, rather than pretending to work.
"""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "blueprints"
SCHEMA = "https://playground.wordpress.net/blueprint-schema.json"

# number, title, plugin dir, theme dir, WXR, landing page, one-line pitch
PROJECTS = [
    (
        1,
        "Shikkha — coaching centre",
        "shikkha-core",
        "shikkha",
        "projects/01-coaching-center/demo-content/demo-content.xml",
        "/",
        "Courses, teachers and notices as custom post types, an admission form "
        "written to a plugin-owned table, and a reference number the applicant "
        "can look up later.",
    ),
    (
        2,
        "Swad — restaurant",
        "swad-core",
        "swad",
        "projects/02-restaurant/demo-content/swad-demo.xml",
        "/menu/",
        "A menu of dishes with price, spice and availability, a reservation form "
        "that checks covers against capacity, and an admin day view.",
    ),
    (
        3,
        "Folio — freelancer portfolio",
        "folio-core",
        "folio",
        "projects/03-freelancer-portfolio/demo-content/folio-demo.xml",
        "/work/",
        "Projects with client, role and skill taxonomy, a filterable grid, and a "
        "contact form that writes to its own table with a spam trap.",
    ),
    (
        4,
        "Sheba — clinic appointments",
        "sheba-core",
        "sheba",
        "projects/04-clinic-appointment/demo-content/demo-content.xml",
        "/",
        "Doctors and departments, a slot table with a UNIQUE index so two people "
        "cannot book the same minute, and an admin day view.",
    ),
    (
        5,
        "Basha — real estate",
        "basha-core",
        "basha",
        "projects/05-real-estate/demo-content/demo-content.xml",
        "/properties/",
        "Listings with area, type and purpose taxonomies, a price filter that "
        "understands lakh and crore, and viewing requests stored as private posts.",
    ),
    (
        6,
        "Kajkhoj — job board",
        "kajkhoj",
        "kajkhoj-starter",
        "projects/06-job-board/demo-content/kajkhoj-demo.xml",
        "/jobs/",
        "Public job submission with a rate limit, applications attached to jobs, a "
        "moderation queue, and a deadline sweep that expires listings.",
    ),
    (
        7,
        "Ghuraghuri — travel packages",
        "ghuraghuri-core",
        "ghuraghuri",
        "projects/07-travel-packages/demo-content/ghuraghuri-demo.xml",
        "/tours/",
        "Tours with a departure calendar, a server-side quote engine (season, child "
        "fare, group discount, deposit), bookings behind a nonce, and a cached "
        "read-only REST route that answers the same question.",
    ),
]

FRONT_PAGE_PHP = """<?php
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( ! is_plugin_active( '{plugin}/{plugin}.php' ) && file_exists( WP_PLUGIN_DIR . '/{plugin}/{plugin}.php' ) ) {{
    activate_plugin( '{plugin}/{plugin}.php' );
}}
switch_theme( '{theme}' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'show_on_front', 'page' );
foreach ( array( 'home', 'find-work', 'properties', 'menu' ) as $slug ) {{
    $page = get_page_by_path( $slug );
    if ( $page ) {{
        update_option( 'page_on_front', (int) $page->ID );
        break;
    }}
}}
flush_rewrite_rules( true );
"""


def blueprint(owner: str, repo: str, project: tuple) -> dict:
    number, title, plugin, theme, wxr, landing, pitch = project
    raw = f"https://raw.githubusercontent.com/{owner}/{repo}/main"
    published = owner != "PUBLISH-ME"
    note = "" if published else (
        " Generated with the placeholder owner PUBLISH-ME: run "
        "tools/make-blueprints.py --owner <you> --repo <repo> after publishing, "
        "and after a release has built dist/*.zip."
    )

    return {
        "$schema": SCHEMA,
        "meta": {
            "title": f"Project {number:02d} — {title}",
            "description": pitch + note,
            "author": "WordPress Web Design 50 Days",
            "categories": ["wordpress", "course"],
        },
        "landingPage": landing,
        "preferredVersions": {"php": "8.3", "wp": "6.7"},
        "features": {"networking": True},
        "steps": [
            {"step": "login", "username": "admin", "password": "password"},
            {
                "step": "installPlugin",
                "pluginZipFile": {"resource": "url", "url": f"{raw}/dist/{plugin}.zip"},
                "options": {"activate": True},
            },
            {
                "step": "installTheme",
                "themeZipFile": {"resource": "url", "url": f"{raw}/dist/{theme}.zip"},
                "options": {"activate": True},
            },
            {"step": "importWxr", "file": {"resource": "url", "url": f"{raw}/{wxr}"}},
            {"step": "runPHP", "code": FRONT_PAGE_PHP.format(plugin=plugin, theme=theme)},
        ],
    }


def check(files: list[tuple[Path, dict]]) -> int:
    """Structure only: valid JSON, the steps Playground needs, real WXR paths."""
    problems: list[str] = []
    for path, data in files:
        name = path.name
        if data.get("$schema") != SCHEMA:
            problems.append(f"{name}: $schema is not the Playground schema")
        steps = data.get("steps", [])
        kinds = [step.get("step") for step in steps]
        for needed in ("login", "installPlugin", "installTheme", "importWxr", "runPHP"):
            if needed not in kinds:
                problems.append(f"{name}: no {needed} step")
        if "landingPage" not in data:
            problems.append(f"{name}: no landingPage")

        for step in steps:
            for key in ("pluginZipFile", "themeZipFile", "file"):
                resource = step.get(key)
                if not isinstance(resource, dict):
                    continue
                url = resource.get("url", "")
                if "/main/" not in url:
                    continue
                repo_path = url.split("/main/", 1)[1]
                if repo_path.startswith("dist/"):
                    # built by the release workflow; absent until packaging runs
                    continue
                if not (ROOT / repo_path).exists():
                    problems.append(f"{name}: {repo_path} does not exist in the repository")

        code = next((s.get("code", "") for s in steps if s.get("step") == "runPHP"), "")
        if not code.startswith("<?php"):
            problems.append(f"{name}: runPHP code must start with <?php")
        if "show_on_front" not in code:
            problems.append(f"{name}: runPHP does not set the front page")

    if problems:
        print(f"{len(problems)} problem(s):")
        for problem in problems:
            print("  -", problem)
    else:
        print(f"{len(files)} blueprints, structure valid")
    return len(problems)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--owner", default="PUBLISH-ME")
    parser.add_argument("--repo", default="wordpress-web-design-50-days")
    parser.add_argument("--check", action="store_true", help="validate what is on disk")
    args = parser.parse_args()

    OUT.mkdir(exist_ok=True)

    if args.check:
        files = [(path, json.loads(path.read_text(encoding="utf-8"))) for path in sorted(OUT.glob("*.json"))]
        if not files:
            print("no blueprints found")
            return 1
        return 1 if check(files) else 0

    for project in PROJECTS:
        number = project[0]
        data = blueprint(args.owner, args.repo, project)
        path = OUT / f"{number:02d}-{project[2].replace('-core', '')}.json"
        path.write_text(json.dumps(data, indent=2) + "\n", encoding="utf-8")
        print("wrote", path.relative_to(ROOT))

    if args.owner == "PUBLISH-ME":
        print("\nNote: URLs use the placeholder owner PUBLISH-ME.")
        print("Re-run with --owner <github-user> --repo <repo> once the repo is published.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
