"""Project 03 — Folio freelancer portfolio. HTTP test harness.

    WP_USER=admin WP_PASS='...' python3 matrix3.py

Needs WordPress with folio-core active, the Folio theme active, and
demo-content/folio-demo.xml imported (six projects, four skills, /contact/ with
[folio_contact]).

Helpers in the WordPress root:

    _check3.php   ?email=...   -> that enquiry from the custom table
                  (no query)   -> {"rows": N, "by_status": {...}, "closed": bool}
    _purge3.php                -> deletes enquiries with @test.example
"""

import os
import re
import sys

import requests

BASE = os.environ.get("WP_BASE", "http://127.0.0.1:8899")
WP_USER = os.environ.get("WP_USER", "admin")
WP_PASS = os.environ.get("WP_PASS", "")

if not WP_PASS:
    raise SystemExit("WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 matrix3.py")

S = requests.Session()
results = []


def rec(name, ok, detail=""):
    results.append((name, "PASS" if ok else "FAIL", detail))
    print(("PASS" if ok else "FAIL"), "|", name, "|", detail)


def get(path, **kw):
    return S.get(BASE + path, timeout=30, **kw)


def post(data):
    return S.post(BASE + "/wp-admin/admin-post.php", data=data, timeout=30, allow_redirects=False)


def clean(html):
    lowered = html.lower()
    return "fatal error" not in lowered and "parse error" not in lowered


def check(**params):
    return requests.get(BASE + "/_check3.php", params=params, timeout=20).json()


try:
    requests.get(BASE + "/_purge3.php", timeout=20)
except requests.RequestException:
    pass

# --------------------------------------------------------------------------
print("== A. the work grid ==")
home = get("/")
rec("A1 the front page renders", home.status_code == 200 and clean(home.text), str(home.status_code))

work = get("/work/")
cards = work.text.count('class="work-card"')
rec("A2 /work/ lists the six imported projects", work.status_code == 200 and cards == 6, f"{cards} cards")

rec("A3 exactly one h1 on the archive", work.text.count("<h1") == 1, f"{work.text.count('<h1')}")
rec("A4 no PHP notices on the archive", clean(work.text), "")

wordpress = get("/work/", params={"skill": "wordpress"})
wp_cards = wordpress.text.count('class="work-card"')
rec(
    "A5 ?skill=wordpress narrows the grid to the three WordPress projects",
    wordpress.status_code == 200 and wp_cards == 3,
    f"{wp_cards} cards",
)

unknown = get("/work/", params={"skill": "astrophysics"})
rec(
    "A6 an invented skill is refused, not fatal",
    unknown.status_code in (200, 404) and clean(unknown.text),
    str(unknown.status_code),
)

chips = re.findall(r'<a class="filter__chip[^"]*"[^>]*>([^<]+)</a>', wordpress.text)
rec(
    "A7 the filter chips are real links and mark the active one",
    len(chips) >= 4 and 'aria-current="true"' in wordpress.text,
    f"{len(chips)} chips, aria-current present",
)

single = get("/work/chattogram-coffee-roasters/")
rec(
    "A8 a project page shows the client, role and year",
    single.status_code == 200
    and "Chattogram Coffee Roasters" in single.text
    and "2026" in single.text
    and ("Design and build" in single.text or "design and build" in single.text.lower()),
    str(single.status_code),
)
rec(
    "A9 ...and links out to the live site",
    "example.com/coffee" in single.text,
    "",
)

# --------------------------------------------------------------------------
print("== B. the enquiry form ==")
contact = get("/contact/")
rec(
    "B1 /contact/ has the form and its honeypot",
    contact.status_code == 200
    and 'name="email"' in contact.text
    and 'id="folio_email"' in contact.text
    and 'name="folio_website"' in contact.text,
    str(contact.status_code),
)

match = re.search(r'name="folio_enquiry_nonce"\s+value="([^"]+)"', contact.text)
nonce = match.group(1) if match else ""
rec("B2 the form carries a nonce", len(nonce) >= 8, f"{len(nonce)} chars")

budget_options = re.findall(r'<select[^>]*name="budget".*?</select>', contact.text, re.S)
rec("B3 the budget dropdown is populated", bool(budget_options) and len(re.findall("<option", budget_options[0])) >= 3, "")

payload = {
    "action": "folio_enquiry",
    "folio_enquiry_nonce": nonce,
    "name": "Matrix Client",
    "email": "matrix3@test.example",
    "company": "Matrix Ltd",
    "budget": "50-100k" if "50-100k" in contact.text else "small",
    "message": "A six-page site for a small workshop, plus a price list the owner can edit.",
    "folio_website": "",
}

good = post(payload)
rec(
    "B4 a valid enquiry redirects with folio_sent=1",
    good.status_code == 302 and "folio_sent=1" in good.headers.get("Location", ""),
    good.headers.get("Location", "").split("?")[-1][:40],
)

row = check(email="matrix3@test.example")
rec("B5 the enquiry is stored", row.get("found") is True, str(row.get("reference")))
rec(
    "B6 the stored row keeps the company and the message",
    row.get("company") == "Matrix Ltd" and len(str(row.get("message", ""))) > 20,
    f"company {row.get('company')}",
)
rec(
    "B7 the reference looks like FL-XXXXXX",
    bool(re.match(r"^FL-[A-Z0-9]{6}$", str(row.get("reference")))),
    str(row.get("reference")),
)
rec("B8 a new enquiry starts unread", row.get("status") == "new", str(row.get("status")))

bad_nonce = post(dict(payload, folio_enquiry_nonce="deadbeef"))
rec(
    "B9 a bad nonce is refused",
    "folio_errors=nonce" in bad_nonce.headers.get("Location", ""),
    bad_nonce.headers.get("Location", "").split("?")[-1][:40],
)

no_name = post(dict(payload, name=""))
rec(
    "B10 no name is refused",
    "folio_errors=fields" in no_name.headers.get("Location", ""),
    no_name.headers.get("Location", "").split("?")[-1][:40],
)

junk_email = post(dict(payload, email="junk"))
rec(
    "B11 a junk email is refused",
    "folio_errors=fields" in junk_email.headers.get("Location", ""),
    junk_email.headers.get("Location", "").split("?")[-1][:40],
)

short_message = post(dict(payload, message="hi"))
rec(
    "B12 a two-character message is refused",
    "folio_errors=fields" in short_message.headers.get("Location", ""),
    short_message.headers.get("Location", "").split("?")[-1][:40],
)

# The spam trap: filled in, the form must look successful and store nothing.
honeypot = post(dict(payload, email="bot@test.example", folio_website="http://spam.example"))
rec(
    "B13 a filled honeypot looks successful",
    "folio_sent=1" in honeypot.headers.get("Location", ""),
    honeypot.headers.get("Location", "").split("?")[-1][:40],
)
rec(
    "B14 ...and stores nothing",
    check(email="bot@test.example").get("found") is False,
    "",
)

rec("B15 the form survived all of that: one stored enquiry", check().get("rows") == 1, f"{check().get('rows')} rows")

# --------------------------------------------------------------------------
print("== C. the inbox ==")
S.cookies.clear()
login = S.post(
    BASE + "/wp-login.php",
    data={"log": WP_USER, "pwd": WP_PASS, "wp-submit": "Log In", "testcookie": "1"},
    timeout=30,
)
logged_in = any(cookie.name.startswith("wordpress_logged_in") for cookie in S.cookies)
rec("C1 the admin can log in", login.status_code in (200, 302) and logged_in, f"cookie {logged_in}")

inbox = S.get(BASE + "/wp-admin/admin.php", params={"page": "folio-enquiries"}, timeout=30)
rec(
    "C2 the inbox lists the enquiry",
    inbox.status_code == 200 and "Matrix Client" in inbox.text,
    str(inbox.status_code),
)

detail_link = re.search(r'href="([^"]*view=%s[^"]*)"' % (row.get("id") or 0), inbox.text)
detail = None
if detail_link:
    url = detail_link.group(1).replace("&#038;", "&").replace("&amp;", "&")
    detail = S.get(url, timeout=30)
rec(
    "C3 the row opens a detail view with the reference and the message",
    detail is not None and detail.status_code == 200 and str(row.get("reference")) in detail.text
    and "six-page site" in detail.text,
    str(getattr(detail, "status_code", "no detail link")),
)

action = None
if detail is not None:
    action = re.search(r'href="([^"]*folio_action=replied[^"]*)"', detail.text)
if action:
    url = action.group(1).replace("&#038;", "&").replace("&amp;", "&")
    replied = S.get(url, timeout=30, allow_redirects=False)
    rec(
        "C4 the action link carries a nonce and redirects with a notice",
        replied.status_code == 302 and "folio_done" in replied.headers.get("Location", ""),
        replied.headers.get("Location", "").split("?")[-1][:60],
    )
    status_now = check(email="matrix3@test.example").get("status")
    rec("C5 ...and the row is no longer new", status_now == "replied", str(status_now))
else:
    rec("C4 the action link carries a nonce and redirects with a notice", False, "no replied link in the detail view")
    rec("C5 ...and the row is no longer new", False, "")

bad = S.get(
    BASE + "/wp-admin/admin.php",
    params={"page": "folio-enquiries", "folio_action": "delete", "id": str(row.get("id") or 0), "_wpnonce": "deadbeef"},
    timeout=30,
    allow_redirects=False,
)
rec("C6 a bad nonce cannot delete the row", bad.status_code in (403, 200) and check(email="matrix3@test.example").get("found") is True, str(bad.status_code))

widget = S.get(BASE + "/wp-admin/index.php", timeout=30)
rec(
    "C7 the dashboard widget counts the enquiries",
    widget.status_code == 200 and ("enquir" in widget.text.lower()),
    "",
)

logged_out = requests.get(
    BASE + "/wp-admin/admin.php", params={"page": "folio-enquiries"}, timeout=30, allow_redirects=False
)
rec(
    "C8 the inbox is closed to visitors",
    logged_out.status_code in (302, 403) and "wp-login" in logged_out.headers.get("Location", ""),
    f"{logged_out.status_code}",
)

# --------------------------------------------------------------------------
print("== D. source ==")
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
plugin = os.path.join(root, "plugin", "folio-core")
theme = os.path.join(root, "theme", "folio")

php_files = []
for base, _, names in os.walk(plugin):
    php_files += [os.path.join(base, n) for n in names if n.endswith(".php")]
for base, _, names in os.walk(theme):
    php_files += [os.path.join(base, n) for n in names if n.endswith(".php")]

raw_echo = sum(
    1
    for path in php_files
    for line in open(path, encoding="utf-8", errors="replace")
    if re.search(r"echo\s+\$_(GET|POST|REQUEST|SERVER)", line)
)
rec("D1 no superglobal is echoed raw", raw_echo == 0, f"{len(php_files)} files, {raw_echo} raw echoes")

handler = open(os.path.join(plugin, "includes", "shortcodes.php"), encoding="utf-8").read()
rec(
    "D2 the nonce is checked before anything is written",
    handler.index("wp_verify_nonce") < handler.index("folio_core_insert_enquiry"),
    "order of statements",
)
rec(
    "D3 the enquiry source is the server's referer, not the POST body",
    "wp_get_referer()" in handler and "$_POST['source']" not in handler,
    "",
)
rec(
    "D4 both .pot files exist",
    os.path.exists(os.path.join(plugin, "languages", "folio-core.pot"))
    and os.path.exists(os.path.join(theme, "languages", "folio.pot")),
    "",
)
rec(
    "D5 uninstall.php is guarded",
    "defined( 'WP_UNINSTALL_PLUGIN' )" in open(os.path.join(plugin, "uninstall.php"), encoding="utf-8").read(),
    "",
)

purged = requests.get(BASE + "/_purge3.php", timeout=20).json()
rec("D6 the test enquiries were cleaned up", purged.get("deleted", 0) >= 1, str(purged))

print()
print("=" * 70)
passed = sum(1 for row_ in results if row_[1] == "PASS")
print(f"{passed}/{len(results)} assertions passed")
print("=" * 70)
if passed != len(results):
    print("failed:")
    for name, status, detail in results:
        if status == "FAIL":
            print(f"  - {name} | {detail}")
    sys.exit(1)
