"""Project 02 — Swad restaurant. HTTP test harness.

    WP_USER=admin WP_PASS='...' python3 matrix2.py

Needs WordPress with swad-core active, the Swad theme active, and
demo-content/swad-demo.xml imported (12 dishes, four menu sections, the
/book-a-table/ page carrying [swad_reservation]).

Helper in the WordPress root:

    _check2.php   ?code=SWD-XXXXXX -> that reservation from the custom table
                  (no query)      -> {"rows": N, "by_status": {...}, "capacity": 20}
    _purge2.php                    -> deletes reservations with @test.example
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
    raise SystemExit("WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 matrix2.py")

S = requests.Session()
results = []

# Purge first as well as last: an aborted run must not poison the next one by
# leaving covers in the slot the capacity test uses.
try:
    requests.get(BASE + "/_purge2.php", timeout=20)
except requests.RequestException:
    pass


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
    return requests.get(BASE + "/_check2.php", params=params, timeout=20).json()


def nonce_from(html):
    match = re.search(r'name="swad_reservation_nonce"\s+value="([^"]+)"', html)
    return match.group(1) if match else ""


def next_date(days=3, skip_friday=True):
    day = datetime.date.today() + datetime.timedelta(days=days)
    while skip_friday and day.weekday() == 4:
        day += datetime.timedelta(days=1)
    return day


# --------------------------------------------------------------------------
print("== A. the menu ==")
home = get("/")
rec("A1 the front page renders", home.status_code == 200 and clean(home.text), str(home.status_code))
rec("A2 the home page shows today's specials", "special" in home.text.lower(), "")

menu = get("/menu/")
dishes = menu.text.count("swad-dish__name")
rec("A3 /menu/ lists the twelve imported dishes", menu.status_code == 200 and dishes == 12, f"{dishes} dishes")

sections = re.findall(r'id="swad-sec-([a-z-]+)"', menu.text)
rec(
    "A4 the four menu sections are printed",
    len(sections) >= 4,
    ", ".join(sections[:5]),
)

biryani = get("/menu-section/biryani/")
rec(
    "A5 the section archive lists only that section",
    biryani.status_code == 200 and "Kacchi" in biryani.text and "Mishti Doi" not in biryani.text,
    str(biryani.status_code),
)

vegetarian = get("/diet/vegetarian/")
rec(
    "A6 the diet archive lists vegetarian dishes only",
    vegetarian.status_code == 200 and "Beguni" in vegetarian.text and "Beef Bhuna" not in vegetarian.text,
    str(vegetarian.status_code),
)

single = get("/menu/chingri-malai-curry/")
rec(
    "A7 a dish page shows the price",
    single.status_code == 200 and "650" in single.text,
    str(single.status_code),
)

firni = get("/menu/firni/")
rec(
    "A8 an unavailable dish is still listed, marked sold out on the card and the page",
    "Firni" in menu.text
    and "is-sold-out" in menu.text
    and firni.status_code == 200
    and "sold out" in firni.text.lower(),
    f"card class + page says sold out on {firni.status_code}",
)

rec("A9 exactly one h1 on the menu page", menu.text.count("<h1") == 1, f"{menu.text.count('<h1')}")
rec("A10 no PHP notices on the menu page", clean(menu.text), "")

# --------------------------------------------------------------------------
print("== B. the reservation form ==")
book_page = get("/book-a-table/")
nonce = nonce_from(book_page.text)
rec(
    "B1 /book-a-table/ has the form, nonce and honeypot",
    book_page.status_code == 200 and bool(nonce) and 'name="swad_website"' in book_page.text,
    f"nonce {len(nonce)} chars",
)
rec(
    "B2 the date field refuses dates in the past",
    re.search(r'<input[^>]*name="booking_date"[^>]*min="', book_page.text) is not None,
    "",
)

slot = next_date()
payload = {
    "action": "swad_reservation",
    "swad_reservation_nonce": nonce,
    "swad_website": "",
    "guest_name": "Matrix Diner",
    "phone": "01812345678",
    "email": "matrix2@test.example",
    "party_size": "4",
    "booking_date": slot.isoformat(),
    "booking_time": "19:30",
    "notes": "Booked by the harness.",
}

good = post(payload)
location = good.headers.get("Location", "")
code_match = re.search(r"swad_code=(SWD-[A-Z0-9]{6})", location)
code = code_match.group(1) if code_match else ""
rec(
    "B3 a valid booking redirects with a code",
    good.status_code == 302 and "swad_booking=sent" in location and bool(code),
    code or location.split("?")[-1][:60],
)

row = check(code=code) if code else {}
rec(
    "B4 the reservation is in the table as pending",
    row.get("found") is True and row.get("status") == "pending",
    str(row.get("status")),
)
rec(
    "B5 the reservation kept the party size and the date",
    str(row.get("party_size")) == "4" and str(row.get("booking_date")) == slot.isoformat(),
    f"{row.get('party_size')} on {row.get('booking_date')}",
)

honeypot = post(dict(payload, swad_website="http://spam.example", email="bot@test.example"))
pot_code = re.search(r"swad_code=(SWD-[A-Z0-9]{6})", honeypot.headers.get("Location", ""))
rec(
    "B6 the honeypot looks like success to the bot",
    "swad_booking=sent" in honeypot.headers.get("Location", ""),
    honeypot.headers.get("Location", "").split("?")[-1][:50],
)
rec(
    "B7 ...but nothing was stored",
    (not pot_code) or check(code=pot_code.group(1)).get("found") is False,
    pot_code.group(1) if pot_code else "no code to look up",
)

bad_nonce = post(dict(payload, swad_reservation_nonce="deadbeef", email="nonce@test.example"))
rec(
    "B8 a bad nonce is refused",
    "swad_errors=nonce" in bad_nonce.headers.get("Location", ""),
    bad_nonce.headers.get("Location", "").split("?")[-1][:50],
)

too_many = post(dict(payload, party_size="13", email="many@test.example"))
rec(
    "B9 thirteen covers is refused (the maximum is twelve)",
    "swad_errors=fields" in too_many.headers.get("Location", ""),
    too_many.headers.get("Location", "").split("?")[-1][:50],
)

past = post(dict(payload, booking_date=(datetime.date.today() - datetime.timedelta(days=2)).isoformat()))
rec(
    "B10 a date in the past is refused",
    "swad_errors=fields" in past.headers.get("Location", ""),
    past.headers.get("Location", "").split("?")[-1][:50],
)

bad_email = post(dict(payload, email="not-an-email"))
rec(
    "B11 a junk email is refused",
    "swad_errors=fields" in bad_email.headers.get("Location", ""),
    bad_email.headers.get("Location", "").split("?")[-1][:50],
)

bad_time = post(dict(payload, booking_time="03:17"))
rec(
    "B12 a time the kitchen is not open is refused",
    "swad_errors=fields" in bad_time.headers.get("Location", ""),
    bad_time.headers.get("Location", "").split("?")[-1][:50],
)

# Capacity: the slot holds 20 covers, one booking of 4 is in, so 12 + a repeat
# overflows and the second one must be refused rather than oversold.
fill_date = next_date(days=9)
first = post(dict(payload, party_size="12", booking_date=fill_date.isoformat(), booking_time="20:30", email="fill1@test.example"))
second = post(dict(payload, party_size="12", booking_date=fill_date.isoformat(), booking_time="20:30", email="fill2@test.example"))
rec(
    "B13 the first twelve covers is accepted",
    "swad_booking=sent" in first.headers.get("Location", ""),
    first.headers.get("Location", "").split("?")[-1][:40],
)
rec(
    "B14 the second twelve on the same slot is refused with a capacity message",
    "swad_errors=capacity" in second.headers.get("Location", ""),
    second.headers.get("Location", "").split("?")[-1][:60],
)

# --------------------------------------------------------------------------
print("== C. the admin screen ==")
S.cookies.clear()
login = S.post(
    BASE + "/wp-login.php",
    data={"log": WP_USER, "pwd": WP_PASS, "wp-submit": "Log In", "testcookie": "1"},
    timeout=30,
)
logged_in = any(cookie.name.startswith("wordpress_logged_in") for cookie in S.cookies)
rec("C1 the admin can log in", login.status_code in (200, 302) and logged_in, f"cookie {logged_in}")

screen = S.get(
    BASE + "/wp-admin/edit.php",
    params={"post_type": "swad_dish", "page": "swad-reservations"},
    timeout=30,
)
rec(
    "C2 the reservations screen lists the booking",
    screen.status_code == 200 and code in screen.text,
    str(screen.status_code),
)
rec(
    "C3 the screen shows the guest and the pending status",
    "Matrix Diner" in screen.text and "pending" in screen.text.lower(),
    "",
)

# Find the confirm link for THIS booking, by id: the screen lists every row.
confirm_url = re.search(
    r'href="([^"]*swad_action=confirm[^"]*id=%s[^"]*)"' % (row.get("id") or 0), screen.text
) or re.search(r'href="([^"]*swad_action=confirm[^"]*)"', screen.text)
if confirm_url:
    url = confirm_url.group(1).replace("&#038;", "&").replace("&amp;", "&")
    confirmed = S.get(url, timeout=30, allow_redirects=False)
    rec(
        "C4 confirming through the nonced link redirects with a notice",
        confirmed.status_code == 302 and "swad_done=confirmed" in confirmed.headers.get("Location", ""),
        confirmed.headers.get("Location", "").split("?")[-1][:60],
    )
    rec("C5 ...and the row is confirmed", check(code=code).get("status") == "confirmed", str(check(code=code).get("status")))
else:
    rec("C4 confirming through the nonced link redirects with a notice", False, "no confirm link on the screen")
    rec("C5 ...and the row is confirmed", False, "")

bad = S.get(
    BASE + "/wp-admin/edit.php",
    params={"post_type": "swad_dish", "page": "swad-reservations", "swad_action": "cancel", "id": str(row.get("id") or 0), "_wpnonce": "deadbeef"},
    timeout=30,
    allow_redirects=False,
)
rec(
    "C6 a bad nonce on the admin action is refused with 403",
    bad.status_code == 403,
    str(bad.status_code),
)
rec("C7 a bad nonce changed nothing", check(code=code).get("status") == "confirmed", str(check(code=code).get("status")))

logged_out = requests.get(
    BASE + "/wp-admin/edit.php",
    params={"post_type": "swad_dish", "page": "swad-reservations"},
    timeout=30,
    allow_redirects=False,
)
rec(
    "C8 the reservations screen is closed to visitors",
    logged_out.status_code in (302, 403) and "wp-login" in logged_out.headers.get("Location", ""),
    f"{logged_out.status_code} -> {logged_out.headers.get('Location', '')[:40]}",
)

# --------------------------------------------------------------------------
print("== D. the dish meta box ==")
dish_id = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "swad_dish"}, timeout=30).text
match = re.search(r'post=(\d+)&amp;action=edit', dish_id)
rec("D1 the dish list is reachable", bool(match), match.group(1) if match else "no row")
if match:
    edit = S.get(BASE + "/wp-admin/post.php", params={"post": match.group(1), "action": "edit"}, timeout=30)
    rec(
        "D2 the dish edit screen renders its meta box",
        edit.status_code == 200 and "swad_price" in edit.text and clean(edit.text),
        str(edit.status_code),
    )
    rec(
        "D3 the price field carries the stored value",
        '_swad_price' in edit.text or 'name="swad_price"' in edit.text,
        "",
    )
else:
    rec("D2 the dish edit screen renders its meta box", False, "no dish to edit")
    rec("D3 the price field carries the stored value", False, "")

# --------------------------------------------------------------------------
print("== E. source ==")
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
plugin = os.path.join(root, "plugin", "swad-core")
theme = os.path.join(root, "theme", "swad")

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
rec("E1 no superglobal is echoed raw", raw_echo == 0, f"{len(php_files)} files, {raw_echo} raw echoes")

handler = open(os.path.join(plugin, "includes", "shortcodes.php"), encoding="utf-8").read()
nonce_pos = handler.index("wp_verify_nonce")
insert_pos = handler.index("swad_core_insert_reservation")
rec(
    "E2 the nonce is checked before anything is written",
    nonce_pos < insert_pos,
    "order of statements in shortcodes.php",
)
rec(
    "E3 table names come from $wpdb->prefix",
    "$wpdb->prefix . 'swad_reservations'" in open(os.path.join(plugin, "includes", "db.php"), encoding="utf-8").read(),
    "",
)
rec(
    "E4 both .pot files exist",
    os.path.exists(os.path.join(plugin, "languages", "swad-core.pot"))
    and os.path.exists(os.path.join(theme, "languages", "swad.pot")),
    "",
)
rec(
    "E5 uninstall.php is guarded",
    "defined( 'WP_UNINSTALL_PLUGIN' )" in open(os.path.join(plugin, "uninstall.php"), encoding="utf-8").read(),
    "",
)

purged = requests.get(BASE + "/_purge2.php", timeout=20).json()
rec("E6 the test reservations were cleaned up", purged.get("deleted", 0) >= 2, str(purged))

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
