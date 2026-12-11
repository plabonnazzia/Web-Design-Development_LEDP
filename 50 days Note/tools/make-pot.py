#!/usr/bin/env python3
"""A tiny gettext .pot writer — no xgettext, no gettext toolchain needed.

    python3 tools/make-pot.py <source-dir> <textdomain> <output.pot> [project>]

It understands the calls this repo actually uses:
    __() _e() esc_html__() esc_html_e() esc_attr__() esc_attr_e() _x() _n()

It does NOT parse plural forms perfectly, does not detect translators: comments,
and it only follows single-quoted or double-quoted literal strings on one line.
Good enough for a course project; not a replacement for wp i18n make-pot.
"""
import os
import re
import sys
from datetime import datetime, timezone

FUNCS = {
    "__": 1, "_e": 1, "esc_html__": 1, "esc_html_e": 1,
    "esc_attr__": 1, "esc_attr_e": 1, "_x": 2, "_n": 2,
    "_nx": 3,
}

CALL = re.compile(
    r"\b(" + "|".join(sorted(FUNCS, key=len, reverse=True)) + r")\s*\(\s*"
    r"(['\"])((?:\\.|(?!\2).)*)\2"
    r"(?:\s*,\s*(['\"])((?:\\.|(?!\4).)*)\4)?"
)

def unescape(s):
    return (s.replace("\\'", "'").replace('\\"', '"')
             .replace("\\\\", "\\").replace("\\n", "\n").replace("\\t", "\t"))

def main():
    if len(sys.argv) < 4:
        sys.exit(__doc__)
    src, domain, out = sys.argv[1], sys.argv[2], sys.argv[3]
    package = sys.argv[4] if len(sys.argv) > 4 else domain

    entries = {}
    for root, dirs, files in os.walk(src):
        dirs[:] = [d for d in dirs if d not in (".git", "node_modules", "vendor")]
        for name in sorted(files):
            if not name.endswith(".php"):
                continue
            path = os.path.join(root, name)
            rel = os.path.relpath(path, src)
            with open(path, encoding="utf-8", errors="replace") as fh:
                for lineno, line in enumerate(fh, 1):
                    for m in CALL.finditer(line):
                        func = m.group(1)
                        msg = unescape(m.group(3))
                        arg2 = unescape(m.group(5) or "")
                        if len(sys.argv) > 4 or True:
                            pass
                        # second argument is the textdomain for __()/esc_*_(), and
                        # the context (not the domain) for _x(); keep it simple:
                        # require the domain to appear somewhere on the line.
                        if domain not in line:
                            continue
                        key = (msg, arg2 if func in ("_x", "_nx") else "")
                        entries.setdefault(key, []).append(f"{rel}:{lineno}")

    now = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M+0000")
    lines = [
        '# Copyright (C) 2026 plabonnazzia',
        '# This file is distributed under the GPL-2.0-or-later licence.',
        'msgid ""',
        'msgstr ""',
        f'"Project-Id-Version: {package}\\n"',
        '"Report-Msgid-Bugs-To: https://github.com/plabonnazzia/wordpress-web-design-50-days/issues\\n"',
        f'"POT-Creation-Date: {now}\\n"',
        '"MIME-Version: 1.0\\n"',
        '"Content-Type: text/plain; charset=UTF-8\\n"',
        '"Content-Transfer-Encoding: 8bit\\n"',
        f'"X-Generator: tools/make-pot.py (hand-rolled, not xgettext)\\n"',
        f'"X-Domain: {domain}\\n"',
        '',
    ]

    for (msg, ctx), refs in sorted(entries.items()):
        for ref in refs:
            lines.append(f"#: {ref}")
        if ctx:
            lines.append(f'msgctxt "{ctx}"')
        lines.append(f'msgid "{msg}"')
        lines.append('msgstr ""')
        lines.append("")

    with open(out, "w", encoding="utf-8") as fh:
        fh.write("\n".join(lines))

    print(f"{out}: {len(entries)} strings from {src}")

if __name__ == "__main__":
    main()
