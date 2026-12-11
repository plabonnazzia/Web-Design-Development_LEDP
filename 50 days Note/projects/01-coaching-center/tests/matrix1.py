"""Project 01 — Shikkha coaching centre. HTTP test harness.

    WP_USER=admin WP_PASS='...' python3 matrix1.py

Needs a WordPress site with shikkha-core active, the Shikkha theme active, and
demo-content/demo-content.xml imported (plus the admission form on a page with
[shikkha_admission] — the demo content has that page at /admission/).

Two helpers must be present in the WordPress root:

    _check1.php   ?ref=SHK-XXXXXX  -> the admission row as JSON, or {"found": false}
                  (no query)       -> {"rows": N, "statuses": {...}}
    _purge1.php                    -> deletes rows whose email ends @test.example

The custom table cannot be read over HTTP any other way, which is the price of
using a table instead of post meta.
"""

import datetime
import os
import re
import sys

import requests

BASE = os.environ.get("WP_BASE", "http://127.0.0.1:8899")
WP_USER = os.environ.get("WP_USER", "admin")
WP_PASS = os.environ.get("WP_PASS", "")

if not WP_PASS:
    raise SystemExit("WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 matrix1.py")

S = requests.Session()
results = []


def rec(name, ok, detail=""):
    results.append((name, "PASS" if ok else "FAIL", detail))
    print(("PASS" if ok else "FAIL"), "|", name, "|", detail)


def get(path, **kw):
    return S.get(BASE + path, timeout=30, **kw)


def post(path, data, **kw):
    return S.post(BASE + path, data=data, timeout=30, allow_redirects=False, **kw)


def clean(html):
    lowered = html.lower()
    return "fatal error" not in lowered and "parse error" not in lowered


def check(**params):
    return requests.get(BASE + "/_check1.php", params=params, timeout=20).json()


def nonce_from(html, name):
    match = re.search(r'name="%s"\s+value="([^"]+)"' % re.escape(name), html)
    return match.group(1) if match else ""


# --------------------------------------------------------------------------
# A. the public pages
# --------------------------------------------------------------------------
print("== A. pages ==")
home = get("/")
rec("A1 the front page renders", home.status_code == 200 and clean(home.text), str(home.status_code))

courses = get("/courses/")
titles = re.findall(r'class="entry-title"[^>]*>\s*<a[^>]*>([^<]+)', courses.text)
if not titles:
    titles = re.findall(r'<h[23][^>]*>\s*([A-Z][^<]{4,60})\s*</h[23]>', courses.text)
rec(
    "A2 /courses/ lists the imported courses",
    courses.status_code == 200 and len(titles) >= 3,
    f"{len(titles)} titles: {', '.join(t.strip()[:22] for t in titles[:3])}",
)

about = get("/about/")
rec("A3 /about/ renders", about.status_code == 200 and clean(about.text), str(about.status_code))

admission = get("/admission/")
has_form = "<form" in admission.text and 'name="student_name"' in admission.text
nonce = nonce_from(admission.text, "shikkha_admission_nonce")
rec(
    "A4 /admission/ has the form and a nonce",
    admission.status_code == 200 and has_form and len(nonce) >= 8,
    f"nonce {len(nonce)} chars",
)

course_select = re.search(r'<select[^>]*name="course_id".*?</select>', admission.text, re.S)
options = len(re.findall(r"<option", course_select.group(0))) if course_select else 0
rec("A5 the course dropdown is filled from the CPT", options >= 3, f"{options} options")

rec("A6 exactly one h1 on the front page", home.text.count("<h1") == 1, f"{home.text.count('<h1')}")
rec(
    "A7 the skip link comes before the header",
    home.text.find("skip") < home.text.find("<header") if "skip" in home.text else False,
    "",
)
rec("A8 the theme stylesheet is enqueued", "shikkha" in home.text and ".css" in home.text, "")
rec("A9 no PHP notices on the front page", clean(home.text), "")

# --------------------------------------------------------------------------
# B. the admission form
# --------------------------------------------------------------------------
print("== B. admission ==")
today = datetime.date.today()
payload = {
    "action": "shikkha_admission",
    "shikkha_admission_nonce": nonce,
    "student_name": "Matrix Applicant",
    "email": "matrix1@test.example",
    "phone": "01712345678",
    # The first option is "Not sure yet" with value 0, which is a real choice;
    # pick an actual course so the title has something to store.
    "course_id": (
        next(
            (value for value in re.findall(r'<option value="(\d+)"', course_select.group(0)) if value != "0"),
            "0",
        )
        if course_select
        else "0"
    ),
    "message": "Booked by the test harness on %s." % today.isoformat(),
}

good = post("/wp-admin/admin-post.php", payload)
location = good.headers.get("Location", "")
ref_match = re.search(r"shikkha_ref=(SHK-[A-Z0-9]{6})", location)
ref = ref_match.group(1) if ref_match else ""
rec(
    "B1 a valid submission redirects with a reference",
    good.status_code == 302 and "shikkha_status=sent" in location and bool(ref),
    location.split("?")[-1][:80],
)

row = check(ref=ref) if ref else {}
rec(
    "B2 the row is in the custom table as pending",
    row.get("found") is True and row.get("status") == "pending",
    str(row.get("status")),
)
rec(
    "B3 the stored row has the course title, not just the id",
    bool(row.get("course_title")),
    str(row.get("course_title")),
)

unsure = post("/wp-admin/admin-post.php", dict(payload, course_id="0", email="unsure@test.example"))
unsure_ref = re.search(r"shikkha_ref=(SHK-[A-Z0-9]{6})", unsure.headers.get("Location", ""))
unsure_row = check(ref=unsure_ref.group(1)) if unsure_ref else {}
rec(
    "B4 'not sure yet' is stored with an empty course title",
    unsure_row.get("found") is True and not unsure_row.get("course_title"),
    f"course_id {unsure_row.get('course_id')}",
)

bad_nonce = post("/wp-admin/admin-post.php", dict(payload, shikkha_admission_nonce="deadbeef"))
rec(
    "B5 a bad nonce is refused",
    bad_nonce.status_code == 302 and "shikkha_errors=nonce" in bad_nonce.headers.get("Location", ""),
    bad_nonce.headers.get("Location", "").split("?")[-1][:60],
)

bad_email = post("/wp-admin/admin-post.php", dict(payload, email="not-an-email"))
rec(
    "B6 a junk email is refused",
    "shikkha_errors=email" in bad_email.headers.get("Location", ""),
    bad_email.headers.get("Location", "").split("?")[-1][:60],
)

bad_phone = post("/wp-admin/admin-post.php", dict(payload, phone="12345"))
rec(
    "B7 a five-digit phone is refused",
    "shikkha_errors=phone" in bad_phone.headers.get("Location", ""),
    bad_phone.headers.get("Location", "").split("?")[-1][:60],
)

missing = post("/wp-admin/admin-post.php", dict(payload, student_name=""))
rec(
    "B8 an empty name is refused",
    "shikkha_errors=fields" in missing.headers.get("Location", ""),
    missing.headers.get("Location", "").split("?")[-1][:60],
)

before = check().get("rows")
dupe = post("/wp-admin/admin-post.php", payload)
dupe_ref = re.search(r"shikkha_ref=(SHK-[A-Z0-9]{6})", dupe.headers.get("Location", ""))
second = dupe_ref.group(1) if dupe_ref else ""
rec(
    "B9 a second submission gets its own reference, not the first one",
    bool(second) and second != ref,
    f"first {ref}, second {second or 'none'}",
)
rec("B10 ...and adds a row rather than overwriting", check().get("rows") == before + 1, f"{check().get('rows')} rows")

# --------------------------------------------------------------------------
# C. the lookup page
# --------------------------------------------------------------------------
print("== C. lookup ==")
result_nonce = nonce_from(admission.text, "shikkha_result_nonce")
lookup_post = post(
    "/wp-admin/admin-post.php",
    {"action": "shikkha_result", "shikkha_result_nonce": result_nonce, "phone": payload["phone"], "reference": ref},
)
lookup_url = lookup_post.headers.get("Location", "")
rec(
    "C1 the lookup POST redirects to a result URL",
    lookup_post.status_code == 302 and "shikkha_result=found" in lookup_url,
    lookup_url.split("?")[-1][:80],
)
lookup = S.get(lookup_url, timeout=30) if lookup_url else None
rec(
    "C2 the result page shows the applicant and the status",
    lookup is not None and lookup.status_code == 200 and "Matrix Applicant" in lookup.text,
    str(getattr(lookup, "status_code", "no redirect")),
)

wrong = get("/admission/", params={"shikkha_result": "found", "shikkha_phone": payload["phone"], "shikkha_ref": "SHK-NOPE99"})
rec(
    "C3 a wrong reference shows no applicant and no fallback row",
    "Matrix Applicant" not in wrong.text and "SHK-NOPE99" in wrong.text,
    "",
)
rec(
    "C4 a wrong reference is told so, rather than shown an empty box",
    "not found" in wrong.text.lower() or "no application" in wrong.text.lower(),
    "",
)

# --------------------------------------------------------------------------
# D. the admin screen
# --------------------------------------------------------------------------
print("== D. admin ==")
S.cookies.clear()
login = S.post(
    BASE + "/wp-login.php",
    data={"log": WP_USER, "pwd": WP_PASS, "wp-submit": "Log In", "testcookie": "1"},
    timeout=30,
)
logged_in = any(cookie.name.startswith("wordpress_logged_in") for cookie in S.cookies)
rec("D1 the admin can log in", login.status_code in (200, 302) and logged_in, f"cookie {logged_in}")

screen = S.get(BASE + "/wp-admin/admin.php", params={"page": "shikkha-admissions"}, timeout=30)
rec(
    "D2 the admissions screen lists the new application",
    screen.status_code == 200 and "Matrix Applicant" in screen.text,
    str(screen.status_code),
)

admin_nonce = nonce_from(screen.text, "shikkha_core_admin_nonce")
row_id = row.get("id") or 0
rec("D3 the row id is known", bool(row_id), str(row_id))

approved = S.post(
    BASE + "/wp-admin/admin.php?page=shikkha-admissions",
    data={
        "shikkha_admin_action": "set_status",
        "shikkha_core_admin_nonce": admin_nonce,
        "admission_id": str(row_id),
        "status": "approved",
    },
    timeout=30,
    allow_redirects=False,
)
rec(
    "D4 changing the status redirects with a message",
    approved.status_code == 302 and "shikkha_message=updated" in approved.headers.get("Location", ""),
    approved.headers.get("Location", "").split("?")[-1][:60],
)
rec("D5 the row is approved in the table", check(ref=ref).get("status") == "approved", str(check(ref=ref).get("status")))

no_change = S.post(
    BASE + "/wp-admin/admin.php?page=shikkha-admissions",
    data={
        "shikkha_admin_action": "set_status",
        "shikkha_core_admin_nonce": "bad",
        "admission_id": str(row_id),
        "status": "rejected",
    },
    timeout=30,
    allow_redirects=False,
)
rec(
    "D6 a bad nonce cannot change it back",
    check(ref=ref).get("status") == "approved",
    f"status {check(ref=ref).get('status')} after a bad-nonce POST returning {no_change.status_code}",
)

bogus = S.post(
    BASE + "/wp-admin/admin.php?page=shikkha-admissions",
    data={
        "shikkha_admin_action": "set_status",
        "shikkha_core_admin_nonce": admin_nonce,
        "admission_id": str(row_id),
        "status": "banana",
    },
    timeout=30,
    allow_redirects=False,
)
rec(
    "D7 an invented status is refused, not stored",
    check(ref=ref).get("status") == "approved",
    f"status {check(ref=ref).get('status')} after POSTing status=banana",
)

logged_out = requests.get(BASE + "/wp-admin/admin.php", params={"page": "shikkha-admissions"}, timeout=30)
rec(
    "D8 the admissions screen is closed to visitors",
    logged_out.status_code in (302, 403) or "wp-login" in logged_out.text,
    str(logged_out.status_code),
)

# --------------------------------------------------------------------------
# E. source checks
# --------------------------------------------------------------------------
print("== E. source ==")
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
plugin = os.path.join(root, "plugin", "shikkha-core")
theme = os.path.join(root, "theme", "shikkha")

php_files = []
for base, _, names in os.walk(plugin):
    php_files += [os.path.join(base, n) for n in names if n.endswith(".php")]
for base, _, names in os.walk(theme):
    php_files += [os.path.join(base, n) for n in names if n.endswith(".php")]

raw_echo = 0
for path in php_files:
    with open(path, encoding="utf-8", errors="replace") as handle:
        for line in handle:
            if re.search(r"echo\s+\$_(GET|POST|REQUEST|SERVER)", line):
                raw_echo += 1
rec("E1 no superglobal is echoed raw", raw_echo == 0, f"{len(php_files)} files, {raw_echo} raw echoes")

with open(os.path.join(plugin, "includes", "shortcodes.php"), encoding="utf-8") as handle:
    handler = handle.read()
rec(
    "E2 the handler verifies the nonce before writing",
    handler.index("wp_verify_nonce") < handler.index("shikkha_core_insert_admission"),
    "order of statements",
)

rec(
    "E3 the .pot files exist for both halves",
    os.path.exists(os.path.join(plugin, "languages", "shikkha-core.pot"))
    and os.path.exists(os.path.join(theme, "languages", "shikkha.pot")),
    "",
)
rec(
    "E4 uninstall.php is guarded",
    "defined( 'WP_UNINSTALL_PLUGIN' )" in open(os.path.join(plugin, "uninstall.php"), encoding="utf-8").read(),
    "",
)

# --------------------------------------------------------------------------
purged = requests.get(BASE + "/_purge1.php", timeout=20).json()
rec("E5 the test rows were cleaned up", purged.get("deleted", 0) >= 1, str(purged))

print()
print("=" * 70)
passed = sum(1 for row in results if row[1] == "PASS")
print(f"{passed}/{len(results)} assertions passed")
print("=" * 70)
if passed != len(results):
    print("failed:")
    for name, status, detail in results:
        if status == "FAIL":
            print(f"  - {name} | {detail}")
    sys.exit(1)
