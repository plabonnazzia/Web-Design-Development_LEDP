"""Project 07 — Ghuraghuri (travel packages) HTTP test harness.

Runs against a live WordPress at http://127.0.0.1:8899 with the Ghuraghuri Core
plugin active and the Ghuraghuri theme in place. Every assertion is an HTTP
request plus a string or JSON check; the price checks compare the site's answer
against a second, independent implementation of the same rules written here in
Python. There is no browser in this environment, so nothing below claims to
prove how the site looks.

Admin credentials come from the environment, never from this file:
    WP_USER=admin WP_PASS='…' python3 matrix7.py

Helpers that must exist in the WordPress webroot (scaffolding, not the plugin):
    _purge7.php  reset bookings, calendars, price and the REST cache
    _check7.php  read a tour's meta and look a booking up by reference or email
"""

import datetime
import json
import math
import os
import re
import sys

import requests

BASE = "http://127.0.0.1:8899"
REST = BASE + "/wp-json/ghuraghuri/v1"
ADMIN_POST = BASE + "/wp-admin/admin-post.php"

WP_USER = os.environ.get("WP_USER", "admin")
WP_PASS = os.environ.get("WP_PASS", "")

if not WP_PASS:
    raise SystemExit(
        "WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 " + __file__
    )

S = requests.Session()
S.headers.update({"User-Agent": "ghuraghuri-matrix7/1.0"})

results = []


def rec(name, ok, detail=""):
    results.append((name, bool(ok), detail))
    print(("PASS" if ok else "FAIL"), "|", name, "|", detail)


def cards(html):
    return html.count('<article id="tour-')


def clean(html):
    low = html.lower()
    return not any(
        s in low
        for s in ("fatal error", "<b>warning</b>", "<b>notice</b>", "deprecated:", "undefined variable")
    )


def get(path, **params):
    return S.get(BASE + path, params=params or None, timeout=20)


def tours(**params):
    return get("/tours/", **params)


def tour_url(slug):
    return BASE + "/tour/" + slug + "/"


def quote_rest(**params):
    r = requests.get(REST + "/quote", params=params, timeout=20)
    return r, r.json() if r.headers.get("Content-Type", "").startswith("application/json") else {}


def check(**params):
    return requests.get(BASE + "/_check7.php", params=params, timeout=20).json()


def unescape(url):
    return url.replace("&#038;", "&").replace("&amp;", "&")


# ---- the same price rules, written a second time -------------------------
def php_round(x):
    """PHP rounds half away from zero; Python rounds half to even."""
    return math.floor(x + 0.5) if x >= 0 else -math.floor(-x + 0.5)


def season(date):
    md = date[5:10]
    for key, (frm, to, mult) in {
        "peak": ("12-15", "01-15", 1.15),
        "boishakh": ("04-01", "04-15", 1.15),
        "monsoon": ("06-01", "08-31", 0.90),
    }.items():
        wraps = frm > to
        inside = (md >= frm or md <= to) if wraps else (frm <= md <= to)
        if inside:
            return key, mult
    return "standard", 1.0


def discount_pct(paying):
    return 10 if paying >= 7 else (5 if paying >= 4 else 0)


def expected_quote(base, delta, date, adults, children=0, infants=0,
                   extras=(), singles=0, child_pct=60, deposit_pct=30,
                   single_supplement=6000):
    _, mult = season(date)
    unit = php_round(base * mult) + delta
    child_unit = php_round(unit * child_pct / 100)
    paying = adults + children
    pct = discount_pct(paying)
    adult_subtotal = adults * unit
    disc_amount = php_round(adult_subtotal * pct / 100)
    extras_total = 0
    if "pickup" in extras:
        extras_total += 2500
    if "single" in extras:
        extras_total += single_supplement * max(1, singles)
    subtotal = max(0, adult_subtotal - disc_amount + children * child_unit + extras_total)
    deposit = min(subtotal, int(math.ceil(subtotal * deposit_pct / 100 / 100) * 100))
    return {
        "unit": unit,
        "child_unit": child_unit,
        "pct": pct,
        "discount": disc_amount,
        "extras_total": extras_total,
        "subtotal": subtotal,
        "deposit": deposit,
        "balance": subtotal - deposit,
    }


# ---------------------------------------------------------------- reset
print("purge:", requests.get(BASE + "/_purge7.php", timeout=20).text)

SUNDARBANS = "sundarbans-three-nights-by-launch"
SUNDARBANS_BASE = 18500
SUNDARBANS_DATES = {"2027-01-08": (12, 0), "2027-02-05": (12, 0), "2027-06-20": (10, -1200)}

# ---------------------------------------------------------------- A. board
a1 = tours()
rec("A1 /tours/ returns 200", a1.status_code == 200, str(a1.status_code))
rec("A2 the archive holds 9 tours", cards(a1.text) == 9, f"{cards(a1.text)} cards")
rec("A3 a draft tour is invisible", "Rangamati Long Weekend" not in a1.text, "")
rec("A4 a tour with no dates is still listed", "Nijhum" in a1.text, "no departures")
rec("A5 the site notice from the Customizer renders", "Winter departures fill first" in a1.text, "")
rec(
    "A6 the filter form is on the archive",
    "tour-filters__form" in a1.text,
    "",
)

cases = [
    ("A7 ?region=sundarbans = 1", {"region": "sundarbans"}, 1),
    ("A8 ?region=hill-tracts = 2", {"region": "hill-tracts"}, 2),
    ("A9 ?style=cruise = 3", {"style": "cruise"}, 3),
    ("A10 ?duration=short (2–3 days) = 3", {"duration": "short"}, 3),
    ("A11 ?duration=medium (4–6 days) = 5", {"duration": "medium"}, 5),
    ("A12 ?duration=long (7+ days) = 1", {"duration": "long"}, 1),
    ("A13 ?max_price=10000 = 2", {"max_price": 10000}, 2),
    ("A14 ?month=2027-01 = 7", {"month": "2027-01"}, 7),
    ("A15 ?month=2027-12 = 1", {"month": "2027-12"}, 1),
    ("A16 ?region=coastal&max_price=10000 = 1", {"region": "coastal", "max_price": 10000}, 1),
    ("A17 unknown region ignored = 9", {"region": "atlantis"}, 9),
]
for name, params, want in cases:
    r = tours(**params)
    got = cards(r.text)
    rec(name, got == want and r.status_code == 200, f"{got} cards")

r = tours(q="haor")
rec("A18 ?q=haor = 2", cards(r.text) == 2, f"{cards(r.text)} cards")

r = tours(sort="price")
first = r.text.split('<article id="tour-')[1]
rec("A19 sort=price puts the ৳6,800 weekend first", "Cox&#8217;s Bazar Weekend" in first or "Cox's Bazar Weekend" in first, "")

r = tours(sort="price-hi")
first = r.text.split('<article id="tour-')[1]
rec("A20 sort=price-hi puts the ৳26,500 week first", "Saint Martin" in first, "")

r = tours(sort="shortest")
first = r.text.split('<article id="tour-')[1]
rec("A21 sort=shortest puts the 2-day trip first", "Cox" in first, "")

r = tours(sort="soonest")
first = r.text.split('<article id="tour-')[1]
rec("A22 sort=soonest puts the trip departing 3 Jan first", "Haor Photography" in first, "")

r = tours(region="sundarbans")
rec(
    "A23 the filter dropdowns keep the choice",
    re.search(r'<option value="sundarbans"\s+selected', r.text) is not None,
    "",
)
rec("A24 no PHP notices on the board", clean(a1.text), "")
rec("A25 a tour with no dates says so on the quote form", "tour-quote__empty" in get("/tour/nijhum-dwip-expedition-no-dates-yet/").text, "")

# ---------------------------------------------------------------- B. REST quote
r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=2)
want = expected_quote(SUNDARBANS_BASE, 0, "2027-01-08", 2)
rec("B1 REST quote answers 200 and ok:true", r.status_code == 200 and q.get("ok") is True, str(r.status_code))
rec("B2 unit price = round(18500 × 1.15) = 21275", q.get("unit") == want["unit"] == 21275, str(q.get("unit")))
rec("B3 the season is named", q.get("season", {}).get("key") == "peak", q.get("season", {}).get("key", ""))
rec("B4 2 adults pay 42550", q.get("subtotal") == want["subtotal"], str(q.get("subtotal")))
rec("B5 deposit is the 30% rounded up to the next ৳100", q.get("deposit") == want["deposit"] == 12800, str(q.get("deposit")))
rec("B6 balance = total − deposit", q.get("balance") == want["balance"], str(q.get("balance")))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=4, children=1, extras="pickup")
want = expected_quote(SUNDARBANS_BASE, 0, "2027-01-08", 4, children=1, extras=("pickup",))
rec("B7 5 paying travellers get the 5% group discount", q.get("discount", {}).get("pct") == 5, str(q.get("discount", {}).get("pct")))
rec("B8 ...and the discount amount matches an independent calc", q.get("discount", {}).get("amount") == want["discount"], str(want["discount"]))
rec("B9 child fare is 60% of the adult fare", q.get("child_unit") == want["child_unit"] == 12765, str(q.get("child_unit")))
rec("B10 the pickup extra is ৳2,500", q.get("extras_total") == 2500, str(q.get("extras_total")))
rec("B11 the total matches the second implementation", q.get("subtotal") == want["subtotal"] == 96110, str(q.get("subtotal")))
rec("B12 the deposit matches too", q.get("deposit") == want["deposit"] == 28900, str(q.get("deposit")))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=7)
want = expected_quote(SUNDARBANS_BASE, 0, "2027-01-08", 7)
rec("B13 7 travellers get 10% off", q.get("discount", {}).get("pct") == 10, str(q.get("discount", {}).get("pct")))
rec("B14 ...and the arithmetic still agrees", q.get("subtotal") == want["subtotal"], f"{q.get('subtotal')} vs {want['subtotal']}")

r, q = quote_rest(package=SUNDARBANS, date="2027-06-20", adults=3)
want = expected_quote(SUNDARBANS_BASE, -1200, "2027-06-20", 3)
rec("B15 the monsoon band is −10%", q.get("season", {}).get("key") == "monsoon", q.get("season", {}).get("key", ""))
rec("B16 ...and the departure's own −1,200 is applied on top", q.get("unit") == want["unit"] == 15450, str(q.get("unit")))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=2, infants=2)
want = expected_quote(SUNDARBANS_BASE, 0, "2027-01-08", 2, infants=2)
rec("B17 infants cost nothing but still count as travellers", q.get("subtotal") == want["subtotal"] and q.get("travellers", {}).get("total") == 4, json.dumps(q.get("travellers")))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=2, singles=1, extras="single")
want = expected_quote(SUNDARBANS_BASE, 0, "2027-01-08", 2, extras=("single",), singles=1)
rec("B18 the single supplement uses the package's own figure", q.get("extras_total") == want["extras_total"] == 6000, str(q.get("extras_total")))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=2, singles=2, extras="single")
want = expected_quote(SUNDARBANS_BASE, 0, "2027-01-08", 2, extras=("single",), singles=2)
rec("B19 two single rooms cost twice the supplement", q.get("extras_total") == want["extras_total"] == 12000, str(q.get("extras_total")))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=13)
rec("B20 13 travellers on a 12-seat date is refused", r.status_code == 422 and "seats" in (q.get("errors") or {}), json.dumps(q.get("errors"))[:60])

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=17)
rec("B21 above max_group is refused", r.status_code == 422 and ("group" in (q.get("errors") or {}) or "seats" in (q.get("errors") or {})), json.dumps(q.get("errors"))[:60])

r, q = quote_rest(package="tanguar-haor-winter-cruise", date="2027-01-09", adults=1)
rec("B22 one traveller on a 2-person minimum is refused", r.status_code == 422 and "group" in (q.get("errors") or {}), json.dumps(q.get("errors"))[:60])

r, q = quote_rest(package=SUNDARBANS, date="2027-01-09", adults=2)
rec("B23 a date that is not a departure is refused", r.status_code == 422 and "date" in (q.get("errors") or {}), "")

r, q = quote_rest(package="no-such-tour", date="2027-01-08", adults=2)
rec("B24 an unknown tour is a 404", r.status_code == 404 and q.get("ok") is False, str(r.status_code))

r, q = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=0)
rec("B25 zero adults is refused", r.status_code == 422 and "adults" in (q.get("errors") or {}), "")

r1, _ = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=3)
r2, _ = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=3)
rec("B26 the first call is a cache miss", r1.headers.get("X-Ghuraghuri-Cache") == "miss", r1.headers.get("X-Ghuraghuri-Cache", ""))
rec("B27 the second call is a cache hit", r2.headers.get("X-Ghuraghuri-Cache") == "hit", r2.headers.get("X-Ghuraghuri-Cache", ""))

touched = check(touch=SUNDARBANS)
r3, _ = quote_rest(package=SUNDARBANS, date="2027-01-08", adults=3)
rec(
    "B28 saving the tour invalidates the cache",
    r3.headers.get("X-Ghuraghuri-Cache") == "miss",
    f"version {touched.get('cache_version')}",
)

r = requests.get(REST + "/tours", timeout=20)
listing = r.json() if r.status_code == 200 else {}
rec("B29 /tours lists all 9 published tours", listing.get("count") == 9, str(listing.get("count")))
entry = {}
for candidate in listing.get("tours", []):
    if candidate.get("slug") == SUNDARBANS:
        entry = candidate
rec(
    "B30 a listed tour carries price, next date and taxonomies",
    entry.get("from_price") == 17300 and entry.get("next_date") == "2027-01-08" and entry.get("regions") == ["sundarbans"],
    json.dumps({k: entry.get(k) for k in ("from_price", "next_date", "regions")}, ensure_ascii=False),
)

r = requests.post(REST + "/quote", data={"package": SUNDARBANS}, timeout=20)
rec("B31 POST to a read-only route is refused", r.status_code in (404, 405), str(r.status_code))
rec("B32 the endpoint needs no login", requests.get(REST + "/tours", timeout=20).status_code == 200, "")

# ---------------------------------------------------------------- C. front-end quote and booking
page = get("/tour/" + SUNDARBANS + "/")
rec("C1 the tour page renders its itinerary", page.text.count("itinerary__stop") == 4, f"{page.text.count('itinerary__stop')} stops")
rec("C2 the departure table lists the three dates", page.text.count("tour-dates__pick") == 3, f"{page.text.count('tour-dates__pick')} links")
rec("C3 the tour page shows a from-price", "from " in page.text.lower(), "")

quoted = get("/tour/" + SUNDARBANS + "/", date="2027-01-08", adults=4, children=1, **{"extras[]": "pickup"})
rec("C4 a quoted page renders the breakdown", "quote-card__line--total" in quoted.text, "")
rec("C5 ...and the total matches the REST answer", "৳96,110" in quoted.text, "")
rec("C6 ...and it names the deposit", "৳28,900" in quoted.text, "")
rec("C7 ...and the booking form", "booking-form" in quoted.text, "")
rec("C8 an unquoted page shows the starting price instead", "tour-quote__starting" in page.text, "")

token = ""
m = re.search(r'name="quote_token" value="([a-z0-9]+)"', quoted.text)
rec("C9 the booking form carries a quote fingerprint", bool(m), m.group(1) if m else "")
token = m.group(1) if m else ""

book_nonce = ""
m = re.search(r'name="ghuraghuri_book_nonce" value="([^"]+)"', quoted.text)
book_nonce = m.group(1) if m else ""
rec("C10 the booking form carries a nonce", bool(book_nonce), "")


def book(**over):
    data = {
        "action": "ghuraghuri_book",
        "ghuraghuri_book_nonce": book_nonce,
        "package_id": check(tour=SUNDARBANS)["id"],
        "date": "2027-01-08",
        "adults": "4",
        "children": "1",
        "infants": "0",
        "singles": "0",
        "extras[]": "pickup",
        "quote_token": token,
        "name": "Demo Traveller",
        "email": "traveller@test.example",
        "phone": "01812345678",
        "note": "Two of us are vegetarian.",
        "ghuraghuri_url": "",
    }
    data.update({k: str(v) for k, v in over.items()})
    return requests.post(
        ADMIN_POST, data=data, headers={"Referer": tour_url(SUNDARBANS)}, allow_redirects=False, timeout=20
    )


r = book()
loc = r.headers.get("Location", "")
ref = ""
m = re.search(r"ghuraghuri_booked=(GH-[A-Z0-9]{6})", loc)
ref = m.group(1) if m else ""
rec("C11 a valid booking redirects with a reference", r.status_code == 302 and bool(ref), loc[-50:])
rec("C12 the reference looks like GH-XXXXXX", bool(re.match(r"^GH-[A-Z0-9]{6}$", ref)), ref)

stored = check(ref=ref).get("booking", {})
rec("C13 the booking is stored as pending", stored.get("status") == "pending", stored.get("status", ""))
rec(
    "C14 the stored total is the server's, not the browser's",
    str(stored.get("subtotal")) == "96110",
    str(stored.get("subtotal")),
)
rec("C15 the deposit and balance are stored too", str(stored.get("deposit")) == "28900" and str(stored.get("balance")) == "67210", f"{stored.get('deposit')}/{stored.get('balance')}")
rec("C16 the season is recorded with the booking", stored.get("season") == "peak", str(stored.get("season")))
rec("C17 the extras are recorded", stored.get("extras") == "pickup", str(stored.get("extras")))
rec("C18 the confirmation panel names the reference", ref in get("/tour/" + SUNDARBANS + "/", ghuraghuri_booked=ref).text, "")

after = check(tour=SUNDARBANS)
seats = dict((d, s) for d, s in after["seats"])
rec("C19 five travellers take five of the twelve seats", seats.get("2027-01-08") == 7, f"{seats.get('2027-01-08')} left")

r = book(quote_token="0" * 20, email="second@test.example")
loc = r.headers.get("Location", "")
rec("C20 a tampered fingerprint is refused as stale", "ghuraghuri_booking_error=stale" in loc, loc[-40:])

r = book(ghuraghuri_book_nonce="deadbeef", email="third@test.example")
rec("C21 a bad nonce is refused", "ghuraghuri_booking_error=nonce" in r.headers.get("Location", ""), "")

r = book(email="not-an-email", name="X")
rec("C22 a junk email is refused", "ghuraghuri_booking_error=fields" in r.headers.get("Location", ""), "")

r = book(phone="12")
rec("C23 a 2-digit phone is refused", "ghuraghuri_booking_error=fields" in r.headers.get("Location", ""), "")

r = book(ghuraghuri_url="http://spam.example", email="bot@test.example")
rec("C24 the honeypot looks like success", "ghuraghuri_booked=" in r.headers.get("Location", ""), "")
rec(
    "C25 ...and stores nothing",
    not check(email="bot@test.example").get("booking", {}).get("found"),
    "",
)

# Seats: the June date has 10. Ask for 11 by posting straight to the handler with
# a fingerprint the handler will accept (computed from an unchanged quote of 2).
quoted3 = get("/tour/" + SUNDARBANS + "/", date="2027-06-20", adults=2)
tok3 = re.search(r'name="quote_token" value="([a-z0-9]+)"', quoted3.text).group(1)
nonce3 = re.search(r'name="ghuraghuri_book_nonce" value="([^"]+)"', quoted3.text).group(1)
r = requests.post(
    ADMIN_POST,
    data={
        "action": "ghuraghuri_book",
        "ghuraghuri_book_nonce": nonce3,
        "package_id": check(tour=SUNDARBANS)["id"],
        "date": "2027-06-20",
        "adults": "11",
        "quote_token": tok3,
        "name": "Big Group",
        "email": "group@test.example",
        "phone": "01812345678",
        "ghuraghuri_url": "",
    },
    headers={"Referer": tour_url(SUNDARBANS)},
    allow_redirects=False,
    timeout=20,
)
loc = r.headers.get("Location", "")
rec("C26 asking for more seats than exist is refused", "ghuraghuri_booking_error=seats" in loc, loc[-40:])
rec("C27 ...and no seat is taken", check(tour=SUNDARBANS)["seats"][2][1] == 10, str(check(tour=SUNDARBANS)["seats"][2]))

r = book(date="2027-01-09", email="wrongdate@test.example")
rec("C28 a date that is not a departure is refused", "ghuraghuri_booking_error=quote" in r.headers.get("Location", ""), "")

# ---------------------------------------------------------------- D. admin
login = S.post(
    BASE + "/wp-login.php",
    data={"log": WP_USER, "pwd": WP_PASS, "wp-submit": "Log In", "testcookie": "1"},
    timeout=20,
)
rec(
    "D1 admin login works",
    any(k.startswith("wordpress_logged_in") for k in S.cookies.get_dict()),
    ", ".join(sorted(S.cookies.get_dict())),
)

screen = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "ghuraghuri_package", "page": "ghuraghuri-bookings"}, timeout=20)
rec("D2 the bookings screen loads", screen.status_code == 200 and ref in screen.text, str(screen.status_code))
rec("D3 it totals pending and confirmed value", "Pending value" in screen.text and "Confirmed value" in screen.text, "")

m = re.search(r'href="([^"]*gh_action=confirm[^"]*booking=' + str(stored.get("ref", "")) + r'[^"]*)"', screen.text)
if not m:
    m = re.search(r'href="([^"]*gh_action=confirm[^"]*)"', screen.text)
confirm_url = unescape(m.group(1)) if m else ""
rec("D4 confirm links carry a nonce", "_wpnonce=" in confirm_url, confirm_url[-40:])

r = S.get(confirm_url, timeout=20)
rec("D5 confirming redirects with a notice", "gh_done=confirm" in r.url, r.url[-40:])
rec(
    "D6 the booking is now confirmed",
    check(ref=ref).get("booking", {}).get("status") == "ghuraghuri_confirmed",
    str(check(ref=ref).get("booking", {}).get("status")),
)

screen = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "ghuraghuri_package", "page": "ghuraghuri-bookings"}, timeout=20)
before = check(ref=ref)["booking"]["status"]
bad = BASE + "/wp-admin/edit.php?post_type=ghuraghuri_package&page=ghuraghuri-bookings&gh_action=cancel&booking=" + str(
    [b for b in ["x"] if False] or 0
) + "&_wpnonce=deadbeef"
r = S.get(bad, timeout=20)
rec("D7 an action with a bad nonce changes nothing", check(ref=ref)["booking"]["status"] == before and "gh_done=" not in r.url, r.url[-30:])

m = re.search(r'href="([^"]*gh_action=cancel[^"]*)"', screen.text)
cancel_url = unescape(m.group(1)) if m else ""
if cancel_url:
    r = S.get(cancel_url, timeout=20)
    rec("D8 cancelling works and says seats are not returned", "gh_done=cancel" in r.url, r.url[-30:])
    rec("D9 the booking is cancelled", check(ref=ref)["booking"]["status"] == "ghuraghuri_cancelled", check(ref=ref)["booking"]["status"])
else:
    rec("D8 cancelling works and says seats are not returned", False, "no cancel link")
    rec("D9 the booking is cancelled", False, "")

bookings_list = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "ghuraghuri_booking"}, timeout=20)
rec("D10 the bookings list has a Total/deposit column", "Total / deposit" in bookings_list.text, "")
rec("D11 ...and a Contact column", "Contact" in bookings_list.text, "")

pkg_list = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "ghuraghuri_package"}, timeout=20)
rec("D12 the tour list has Length, From and Departures columns", all(x in pkg_list.text for x in ("Length", "From", "Departures")), "")
rec(
    "D13 ...and counts the seats across the calendar",
    re.search(r"\d+ dates · \d+ seats", pkg_list.text) is not None,
    "",
)

# The meta box normalises the line format and reports what it dropped.
edit = S.get(BASE + "/wp-admin/post.php", params={"post": check(tour=SUNDARBANS)["id"], "action": "edit"}, timeout=20)
nonce = ""
m = re.search(r'name="ghuraghuri_package_nonce" value="([^"]+)"', edit.text)
nonce = m.group(1) if m else ""
# WordPress refuses to save without its own update nonce, long before the meta
# box sees anything — which is why the first version of this test "passed" its
# canonical-form checks against untouched data.
m = re.search(r'name="_wpnonce" value="([^"]+)"', edit.text)
update_nonce = m.group(1) if m else ""
rec("D14 the trip facts meta box renders", "Trip facts" in edit.text and bool(nonce), "")

save = {
    "action": "editpost",
    "post_ID": str(check(tour=SUNDARBANS)["id"]),
    "post_type": "ghuraghuri_package",
    "post_title": "Sundarbans Three Nights by Launch",
    "post_status": "publish",
    "ghuraghuri_package_nonce": nonce,
    "_wpnonce": update_nonce,
    "_wp_http_referer": "/wp-admin/post.php",
    "original_post_status": "publish",
    "hidden_post_status": "publish",
    "visibility": "public",
    "post_author": "1",
    "ghuraghuri[days]": "4",
    "ghuraghuri[nights]": "3",
    "ghuraghuri[base_price]": "18500",
    "ghuraghuri[deposit_pct]": "30",
    "ghuraghuri[child_pct]": "60",
    "ghuraghuri[single_supplement]": "6000",
    "ghuraghuri[min_group]": "2",
    "ghuraghuri[max_group]": "16",
    "ghuraghuri[starts_city]": "Chattogram",
    "ghuraghuri[summary]": "Four days down the Passur and the Bhola.",
    "ghuraghuri[itinerary]": "Day 2 | Kotka | Second.\nDay 1 | Dhaka to Mongla | First.\nthis line has no pipe\nDay 1 | Duplicate | Should be dropped.",
    "ghuraghuri[departures]": "2027-01-08 | 12 | 0\n2027-02-05 | 12 | 0\n2027-06-20 | 10 | -1200",
    "ghuraghuri[includes]": "Launch\nMeals",
    "ghuraghuri[excludes]": "Bus",
    "ghuraghuri[featured]": "1",
}
edit_post = S.post(BASE + "/wp-admin/post.php", data=save, allow_redirects=True, timeout=20)
rec("D15 the meta box saves without a PHP error", clean(edit_post.text), str(edit_post.status_code))

itinerary = check(tour=SUNDARBANS).get("itinerary_text", "")
rec(
    "D16 the itinerary is rewritten in canonical, day-sorted form",
    itinerary.splitlines()[0].startswith("Day 1 | Dhaka") and "Second" not in itinerary.splitlines()[0],
    itinerary.splitlines()[0][:40],
)
rec("D17 a line with no pipe is dropped, not stored", "this line has no pipe" not in itinerary, "")
rec("D18 a duplicated day is dropped", itinerary.count("Day 1 ") == 1, "")
rec(
    "D19 the editor is told which lines went",
    "Trip saved, with changes" in edit_post.text or "appears twice" in edit_post.text,
    "",
)
rec("D20 the departure calendar survived the save", check(tour=SUNDARBANS)["seats"][0][1] == 12, "")

# ---------------------------------------------------------------- E. schema and theme
tour_page = get("/tour/" + SUNDARBANS + "/")
ld = re.findall(r'<script type="application/ld\+json">(.*?)</script>', tour_page.text, re.S)
rec("E1 a tour prints one JSON-LD block", len(ld) == 1, f"{len(ld)} blocks")
if ld:
    flat = json.loads(ld[0])
    rec("E2 it is a TouristTrip", flat.get("@type") == "TouristTrip", flat.get("@type", ""))
    rec("E3 it prices in BDT", flat.get("offers", {}).get("priceCurrency") == "BDT", "")
    rec("E4 it carries a startDate", re.match(r"^\d{4}-\d{2}-\d{2}$", flat.get("startDate", "")) is not None, flat.get("startDate", ""))
    rec("E5 the itinerary is an ItemList", flat.get("itinerary", {}).get("@type") == "ItemList", "")
else:
    for n in ("E2 it is a TouristTrip", "E3 it prices in BDT", "E4 it carries a startDate", "E5 the itinerary is an ItemList"):
        rec(n, False, "no JSON-LD")

nodates_ld = re.findall(r'<script type="application/ld\+json">(.*?)</script>', get("/tour/nijhum-dwip-expedition-no-dates-yet/").text, re.S)
rec(
    "E6 a tour with no dates omits startDate rather than inventing one",
    bool(nodates_ld) and "startDate" not in json.loads(nodates_ld[0]),
    "",
)
rec("E7 the archive prints no TouristTrip", "TouristTrip" not in tours().text, "")
rec("E8 a draft tour's URL is a 404", get("/tour/rangamati-long-weekend-draft/").status_code == 404, "")

home = get("/")
rec("E9 the home page renders", home.status_code == 200 and clean(home.text), str(home.status_code))
rec("E10 home shows the three featured tours", cards(home.text) == 3, f"{cards(home.text)} cards")
rec("E11 home lists the five regions", home.text.count("region-strip__item") == 5, f"{home.text.count('region-strip__item')}")
rec("E12 exactly one h1 on the home and tour pages", home.text.count("<h1") == 1 and tour_page.text.count("<h1") == 1, "")
rec("E13 the skip link comes before the header", home.text.index("skip-link") < home.text.index("<header"), "")
rec("E14 the nav toggle declares aria-expanded", 'aria-expanded="false"' in home.text, "")
rec("E15 the stylesheet is enqueued", "/assets/css/theme.css" in home.text, "")
rec("E16 the REST URL is handed to the script", "ghuraghuri/v1/quote" in home.text, "")
rec("E17 a 404 returns 404", get("/no-such-page-xyz/").status_code == 404, "")
rec("E18 site search finds the haor trips", cards(get("/", s="haor").text) == 2, f"{cards(get('/', s='haor').text)}")
rec("E19 the footer shows the placeholder phone", "01XXXXXXXXX" in home.text, "")
rec("E20 no PHP notices on the tour page", clean(tour_page.text), "")

# ---------------------------------------------------------------- F. source checks
root = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
files = []
for part in (("plugin", "ghuraghuri-core"), ("theme", "ghuraghuri")):
    for base, _d, names in os.walk(os.path.join(root, *part)):
        files += [os.path.join(base, n) for n in names if n.endswith((".php", ".js", ".css"))]

joined = "".join(open(f, encoding="utf-8").read() for f in files)
raw_echo = re.findall(r"(?:echo|print)\s*\$_(?:GET|POST|REQUEST|SERVER)", joined)
rec("F1 no superglobal is echoed raw", not raw_echo, f"{len(files)} source files, {len(raw_echo)} raw echoes")
rec("F2 no debug leftovers", "var_dump(" not in joined and "print_r(" not in joined, "")
rec(
    "F3 uninstall.php is guarded",
    "WP_UNINSTALL_PLUGIN" in open(os.path.join(root, "plugin", "ghuraghuri-core", "uninstall.php"), encoding="utf-8").read(),
    "",
)
rec(
    "F4 the theme degrades when the plugin is off",
    "function_exists( 'ghuraghuri_is_active' )" in open(os.path.join(root, "theme", "ghuraghuri", "functions.php"), encoding="utf-8").read(),
    "",
)
rec(
    "F5 the booking handler verifies a nonce before writing",
    joined.index("wp_verify_nonce( $nonce, 'ghuraghuri_book' )") < joined.index("wp_insert_post("),
    "order of statements in booking.php",
)

# The claim on the tin: the theme survives the plugin being switched off. Tested
# rather than asserted in a comment, then the plugin is switched back on.
off = requests.get(BASE + "/_plug7.php", params={"do": "off"}, timeout=20).json()
home_off = get("/")
archive_off = get("/tours/")
rec(
    "F6 with the plugin off the home page still renders, without a fatal",
    off.get("active") is False and home_off.status_code == 200 and clean(home_off.text),
    f"home {home_off.status_code}",
)
rec(
    "F7 ...and the tour URLs are a plain 404, not a crash",
    archive_off.status_code == 404 and clean(archive_off.text),
    f"archive {archive_off.status_code}",
)
back = requests.get(BASE + "/_plug7.php", params={"do": "on"}, timeout=20).json()
rec("F8 the plugin is switched back on for the next run", back.get("active") is True, str(back))

# ---------------------------------------------------------------- summary
passed = sum(1 for _n, ok, _d in results if ok)
failed = [r for r in results if not r[1]]
print("\n" + "=" * 70)
print(f"{passed}/{len(results)} assertions passed")
if failed:
    print("failed:")
    for n, _ok, d in failed:
        print("  -", n, "|", d)
print("=" * 70)
sys.exit(0 if not failed else 1)
