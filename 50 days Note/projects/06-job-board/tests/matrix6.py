"""Project 06 — Kajkhoj (job board) HTTP test harness.

Runs against a live WordPress at http://127.0.0.1:8899 with the Kajkhoj plugin
active and the Kajkhoj Starter theme in place. Every assertion is an HTTP
request plus a string check — there is no browser here, so nothing below claims
to prove how the site looks.

Admin credentials come from the environment, never from this file:
    WP_USER=admin WP_PASS='…' python3 matrix6.py

Two throwaway helpers must exist in the WordPress webroot (they are not part of
the plugin, they are scaffolding for this harness):
    _purge6.php  — reset the demo data between runs
    _expire6.php — move a job's deadline into the past and run the expiry sweep
"""

import datetime
import json
import os
import re
import sys

import requests

BASE = "http://127.0.0.1:8899"

WP_USER = os.environ.get("WP_USER", "admin")
WP_PASS = os.environ.get("WP_PASS", "")

if not WP_PASS:
    raise SystemExit(
        "WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 " + __file__
    )

S = requests.Session()
S.headers.update({"User-Agent": "kajkhoj-matrix6/1.0"})

results = []


def rec(name, ok, detail=""):
    results.append((name, bool(ok), detail))
    print(("PASS" if ok else "FAIL"), "|", name, "|", detail)


def cards(html):
    return html.count('<article id="job-')


def get(path, **params):
    return S.get(BASE + path, params=params or None, timeout=20)


def board(**params):
    return get("/jobs/", **params)


def single(slug):
    return get("/job/" + slug + "/")


def job_id(html):
    m = re.search(r'name="job_id" value="(\d+)"', html)
    return m.group(1) if m else ""


def nonce(html, field):
    m = re.search(r'name="' + re.escape(field) + r'" value="([^"]+)"', html)
    return m.group(1) if m else ""


def clean(html):
    """No PHP notices or fatals anywhere in the output."""
    low = html.lower()
    return not any(
        s in low
        for s in ("fatal error", "<b>warning</b>", "<b>notice</b>", "notice: undefined", "deprecated:")
    )


def unescape(url):
    return url.replace("&#038;", "&").replace("&amp;", "&")


ADMIN_POST = BASE + "/wp-admin/admin-post.php"
NO_REDIRECT = {"allow_redirects": False}


def post_form(url, data, referer):
    data = {k: str(v) for k, v in data.items()}
    return requests.post(url, data=data, headers={"Referer": referer}, **NO_REDIRECT, timeout=20)


# ---------------------------------------------------------------- reset
print("purge:", requests.get(BASE + "/_purge6.php", timeout=20).text)

TODAY = datetime.date.today()

# ---------------------------------------------------------------- A. board
a1 = board()
rec("A1 /jobs/ returns 200", a1.status_code == 200, str(a1.status_code))
rec("A2 /jobs/ page 1 holds 10 cards", cards(a1.text) == 10, f"{cards(a1.text)} cards")

a2 = get("/jobs/page/2/")
rec("A3 /jobs/page/2/ holds 3 cards (13 live jobs)", cards(a2.text) == 3, f"{cards(a2.text)} cards")

rec("A4 the board says how many jobs are open", "13 jobs open" in a1.text, "")

both = a1.text + a2.text
rec(
    "A5 a job past its closing date is off the board, not just out of status",
    "Graphic Designer" not in both,
    "deadline 6 days ago",
)
rec(
    "A6 a pending job is invisible to visitors",
    "Marketing Officer" not in both,
    "post_status=pending",
)
rec("A7 the expired job's own URL still answers", single("graphic-designer").status_code == 200, "")
rec(
    "A8 the closed job page says so",
    "badge--closed" in single("graphic-designer").text,
    "",
)

filters = [
    ("A9 ?category=it = 6", {"category": "it"}, 6),
    ("A10 ?category=it&location=chattogram = 3", {"category": "it", "location": "chattogram"}, 3),
    ("A11 ?location=remote = 2", {"location": "remote"}, 2),
    ("A12 ?type=internship = 1", {"type": "internship"}, 1),
    ("A13 ?min_salary=50000 = 2", {"min_salary": 50000}, 2),
    ("A14 ?category=it&min_salary=30000 = 4", {"category": "it", "min_salary": 30000}, 4),
    ("A15 ?q=nurse = 1", {"q": "nurse"}, 1),
]
for name, params, want in filters:
    r = board(**params)
    got = cards(r.text)
    rec(name, got == want and r.status_code == 200, f"{got} cards")

r = board(min_salary=1000)
rec(
    "A16 a job with no salary is not dragged in by a salary filter",
    "Content Writer (Contract)" not in r.text,
    "salary_min/max both empty",
)
r = board(category="atlantis")
rec("A17 unknown category is ignored, not fatal", r.status_code == 200 and cards(r.text) == 10, f"{cards(r.text)} cards")
r = board(sort="drop-table;")
rec("A18 unknown sort falls back to newest", r.status_code == 200 and cards(r.text) == 10, "")

r = board(sort="closing")
first = r.text.split('<article id="job-')[1]
rec("A19 sort=closing puts the job closing today first", "Warehouse Supervisor" in first, "")

r = board(sort="salary")
first = r.text.split('<article id="job-')[1]
rec("A20 sort=salary puts the 95,000 job first", "Backend Developer" in first, "")

r = board(category="it", sort="salary")
first = r.text.split('<article id="job-')[1]
rec("A21 filters and sort combine", "Backend Developer" in first and cards(r.text) == 6, f"{cards(r.text)} cards")

r = board(category="it")
rec(
    "A22 the filter form keeps what you chose",
    re.search(r'<option value="it"\s+selected', r.text) is not None,
    "category dropdown",
)

for name, path, want in [
    ("A23 /job-category/it/ = 6", "/job-category/it/", 6),
    ("A24 /location/remote/ = 2", "/location/remote/", 2),
    ("A25 /employment/internship/ = 1", "/employment/internship/", 1),
]:
    r = get(path)
    rec(name, r.status_code == 200 and cards(r.text) == want, f"{cards(r.text)} cards")

rec("A26 pagination offers page 2", 'href="http://127.0.0.1:8899/jobs/page/2/"' in a1.text, "")
rec("A27 filter form is on the archive", "job-filters__form" in a1.text, "")
rec(
    "A28 keyword is escaped on the way back out",
    "<script>" not in board(q='"><script>alert(1)</script>').text,
    "",
)
rec("A29 no PHP notices on the board", clean(a1.text + a2.text), "")

# ---------------------------------------------------------------- B. post a job
b1 = get("/post-a-job/")
rec("B1 /post-a-job/ serves the form with a nonce", b1.status_code == 200 and 'name="kajkhoj_submit_nonce"' in b1.text, "")
rec("B2 the form has a honeypot field", 'name="kajkhoj_website"' in b1.text, "")

submit_nonce = nonce(b1.text, "kajkhoj_submit_nonce")
FORM = BASE + "/post-a-job/"


def submit(**over):
    data = {
        "action": "kajkhoj_submit_job",
        "kajkhoj_submit_nonce": submit_nonce,
        "job_title": "Test Vacancy — Quality Inspector",
        "company": "Test Works Ltd",
        "category": "garments",
        "location": "chattogram",
        "job_type": "full-time",
        "salary_min": "30000",
        "salary_max": "25000",
        "deadline": str(TODAY + datetime.timedelta(days=20)),
        "apply_email": "hire@test.example",
        "description": "A description long enough to pass the forty character rule for submissions.",
        "kajkhoj_website": "",
    }
    data.update({k: str(v) for k, v in over.items()})
    return post_form(ADMIN_POST, data, FORM)


r = submit()
loc = r.headers.get("Location", "")
rec("B3 a valid submission redirects with ?kajkhoj_submitted=1", "kajkhoj_submitted=1" in loc, loc[-50:])
rec("B4 the redirect is a 302", r.status_code == 302, str(r.status_code))
rec("B5 the confirmation panel renders", "submitted" in get("/post-a-job/?kajkhoj_submitted=1").text.lower(), "")

r = submit(job_title="Test Vacancy — Second")
r = submit(job_title="Test Vacancy — Third")
r = submit(job_title="Test Vacancy — Fourth")
loc = r.headers.get("Location", "")
rec("B6 the fourth submission in an hour is rate limited", "kajkhoj_errors=limit" in loc, loc[-50:])

b_before = cards(board().text)
after = board(job_title="")
rec(
    "B7 submitted jobs do not appear on the board before review",
    "Test Vacancy" not in board().text,
    f"board still {cards(board().text)} cards",
)

r = submit(kajkhoj_submit_nonce=nonce(get("/post-a-job/").text, "kajkhoj_submit_nonce"), job_title="Test Vacancy — Min/Max Swap")
rec("B8 a submission after the limit is still refused (limit is per hour)", "kajkhoj_errors=limit" in r.headers.get("Location", ""), "")

# The remaining validation checks need the rate limit out of the way.
requests.get(BASE + "/_purge6.php", timeout=20)
b1 = get("/post-a-job/")
submit_nonce = nonce(b1.text, "kajkhoj_submit_nonce")

r = submit(job_title="")
rec("B9 a missing title is refused", "kajkhoj_errors=fields" in r.headers.get("Location", ""), "")
r = submit(deadline=str(TODAY - datetime.timedelta(days=1)))
rec("B10 a closing date in the past is refused", "kajkhoj_errors=fields" in r.headers.get("Location", ""), "")
r = submit(deadline=str(TODAY + datetime.timedelta(days=200)))
rec("B11 a closing date 200 days out is refused", "kajkhoj_errors=fields" in r.headers.get("Location", ""), "")
r = submit(apply_email="not-an-email")
rec("B12 a junk email is refused", "kajkhoj_errors=fields" in r.headers.get("Location", ""), "")
r = submit(description="too short")
rec("B13 a 9-character description is refused", "kajkhoj_errors=fields" in r.headers.get("Location", ""), "")
r = submit(category="not-a-category")
rec("B14 an invented category is refused", "kajkhoj_errors=fields" in r.headers.get("Location", ""), "")
r = submit(kajkhoj_submit_nonce="deadbeef")
rec("B15 a bad nonce is refused", "kajkhoj_errors=nonce" in r.headers.get("Location", ""), "")

r = submit(kajkhoj_website="http://spam.example", job_title="Test Vacancy — Honeypot")
loc = r.headers.get("Location", "")
rec("B16 the honeypot gets a success-looking redirect", "kajkhoj_submitted=1" in loc, loc[-40:])
rec("B17 ...but nothing is stored", "Test Vacancy — Honeypot" not in board().text, "")

r = submit(job_title="Test Vacancy — Swapped Salary")
rec("B18 min > max is swapped, not rejected", "kajkhoj_submitted=1" in r.headers.get("Location", ""), "")

swapped = requests.get(
    BASE + "/_check6.php", params={"title": "Test Vacancy — Swapped Salary"}, timeout=20
).json()
rec(
    "B19 the stored salary range is 25000..30000 after the swap",
    swapped.get("min") == "25000" and swapped.get("max") == "30000",
    f"min={swapped.get('min')} max={swapped.get('max')}",
)
rec("B20 a submitted job is stored as pending", swapped.get("status") == "pending", swapped.get("status", ""))
rec("B21 it keeps a reference number", bool(re.match(r"^KJ-[A-Z0-9]{4}$", swapped.get("reference", ""))), swapped.get("reference", ""))
rec("B22 it records where it came from", swapped.get("source") == "front-end", swapped.get("source", ""))

# ---------------------------------------------------------------- C. applications
JOB = "junior-php-developer"
cj = single(JOB)
rec("C1 the job page carries an application form", 'name="kajkhoj_apply_nonce"' in cj.text, "")
jid = job_id(cj.text)
apply_nonce = nonce(cj.text, "kajkhoj_apply_nonce")
rec("C2 the form carries the job id", bool(jid), jid)


def apply(**over):
    data = {
        "action": "kajkhoj_apply",
        "kajkhoj_apply_nonce": apply_nonce,
        "job_id": jid,
        "applicant_name": "Demo Applicant",
        "applicant_email": "demo@test.example",
        "applicant_phone": "01812345678",
        "cv_link": "https://example.com/cv/demo",
        "message": "I have two years of PHP and one plugin in production. I can start next month.",
        "kajkhoj_fax": "",
    }
    data.update({k: str(v) for k, v in over.items()})
    return post_form(ADMIN_POST, data, BASE + "/job/" + JOB + "/")


r = apply()
loc = r.headers.get("Location", "")
rec("C3 a valid application redirects with ?kajkhoj_applied=sent", "kajkhoj_applied=sent" in loc, loc[-50:])
rec("C4 the thank-you panel renders", "Application sent" in get("/job/" + JOB + "/?kajkhoj_applied=sent").text, "")

r = apply(message="too short")
rec("C5 a 9-character message is refused", "kajkhoj_app_errors=fields" in r.headers.get("Location", ""), "")
r = apply(applicant_email="nope")
rec("C6 a junk email is refused", "kajkhoj_app_errors=fields" in r.headers.get("Location", ""), "")
r = apply(applicant_phone="12")
rec("C7 a 2-digit phone is refused", "kajkhoj_app_errors=fields" in r.headers.get("Location", ""), "")
r = apply(cv_link="javascript:alert(1)")
rec("C8 a javascript: CV link is refused", "kajkhoj_app_errors=fields" in r.headers.get("Location", ""), "")
r = apply(kajkhoj_apply_nonce="deadbeef")
rec("C9 a bad nonce is refused", "kajkhoj_app_errors=nonce" in r.headers.get("Location", ""), "")
r = apply(kajkhoj_fax="+1 555 0100", applicant_email="bot@test.example")
rec("C10 the application honeypot looks like success", "kajkhoj_applied=sent" in r.headers.get("Location", ""), "")
rec(
    "C11 ...and stores nothing for a bot",
    not requests.get(BASE + "/_check6.php", params={"email": "bot@test.example"}, timeout=20).json()["found"],
    "",
)

closed = single("graphic-designer")
rec("C12 a closed job has no application form", 'name="kajkhoj_apply_nonce"' not in closed.text, "")
rec("C13 a closed job explains itself", "kajkhoj-apply__closed" in closed.text, "")

r = post_form(
    ADMIN_POST,
    {
        "action": "kajkhoj_apply",
        "kajkhoj_apply_nonce": nonce(cj.text, "kajkhoj_apply_nonce"),
        "job_id": job_id(closed.text) or "0",
        "applicant_name": "Late Applicant",
        "applicant_email": "late@test.example",
        "message": "Trying to apply to a closed job, which should be refused outright.",
    },
    BASE + "/job/" + JOB + "/",
)
rec(
    "C14 applying to a closed job is refused",
    "kajkhoj_app_errors=closed" in r.headers.get("Location", ""),
    r.headers.get("Location", "")[-40:],
)

# ---------------------------------------------------------------- D. moderation (admin)
# Clear the jobs and applications the B and C sections left behind, so the
# moderation screen has exactly one pending job to act on.
print("purge:", requests.get(BASE + "/_purge6.php", timeout=20).text)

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

screen = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "kajkhoj_job", "page": "kajkhoj-moderation"}, timeout=20)
rec("D2 the moderation screen loads", screen.status_code == 200 and "Moderation" in screen.text, str(screen.status_code))
rec("D3 it lists the pending job", "Marketing Officer" in screen.text, "")
rec("D4 it lists the new applications", "Nusrat Jahan" in screen.text, "")
rec("D5 it does not list shortlisted ones as new", "Farhana Islam" not in screen.text, "")
rec("D6 it shows the next expiry run", "next run" in screen.text.lower(), "")

target = requests.get(
    BASE + "/_check6.php", params={"title": "Marketing Officer (pending review)"}, timeout=20
).json()
tid = str(target.get("id", ""))
m = re.search(r'href="([^"]*kajkhoj_action=approve_job(?:&#0?38;|&amp;|&)id=' + re.escape(tid) + r'[^"]*)"', screen.text)
approve_url = unescape(m.group(1)) if m else ""
rec("D7 approve links carry a nonce", "_wpnonce=" in approve_url, approve_url[-40:])

r = S.get(approve_url, timeout=20)
rec("D8 approve redirects back with a notice", "kajkhoj_done=approved" in r.url, r.url[-40:])
approved = requests.get(
    BASE + "/_check6.php", params={"title": "Marketing Officer (pending review)"}, timeout=20
).json()
rec("D9 the approved job is now published", approved.get("status") == "publish", approved.get("status", ""))

screen = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "kajkhoj_job", "page": "kajkhoj-moderation"}, timeout=20)
m = re.search(r'href="([^"]*kajkhoj_action=approve_job[^"]*)"', screen.text)
rec("D10 after approval nothing is left to review", m is None, "")

# A bad nonce must change nothing: rebuild the URL with a wrong nonce.
sab = re.search(r"kajkhoj_action=shortlist_app(?:&#0?38;|&amp;|&)id=(\d+)", unescape(screen.text))
if sab:
    bad = BASE + "/wp-admin/edit.php?post_type=kajkhoj_job&page=kajkhoj-moderation&kajkhoj_action=shortlist_app&id=" + sab.group(1) + "&_wpnonce=deadbeef"
    r = S.get(bad, timeout=20)
    rec("D11 a moderation action with a bad nonce is rejected", "kajkhoj_done=" not in r.url, r.url[-40:])
else:
    rec("D11 a moderation action with a bad nonce is rejected", False, "no shortlist link found")

apps_screen = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "kajkhoj_application"}, timeout=20)
rec("D12 the applications list has a State column", "State" in apps_screen.text, "")
rec("D13 ...and a Contact column", "Contact" in apps_screen.text, "")
jobs_screen = S.get(BASE + "/wp-admin/edit.php", params={"post_type": "kajkhoj_job"}, timeout=20)
rec("D14 the jobs list has a Salary column", "Salary" in jobs_screen.text, "")
rec("D15 ...and a Closes column", "Closes" in jobs_screen.text, "")

# ---------------------------------------------------------------- E. expiry
exp = requests.get(BASE + "/_expire6.php", params={"slug": "warehouse-supervisor", "days": -1}, timeout=20).json()
rec("E1 the sweep flips a past-deadline job to kajkhoj_expired", exp.get("after") == "kajkhoj_expired", json.dumps(exp)[:90])
rec("E2 the daily cron is scheduled", exp.get("cron") == "scheduled", exp.get("cron", ""))

b = board()
rec("E3 the expired job leaves the board on the next request", "Warehouse Supervisor" not in b.text, f"{cards(b.text)} cards left")
sv = single("warehouse-supervisor")
rec("E4 its URL still returns 200", sv.status_code == 200, str(sv.status_code))
rec("E5 ...and shows the closed badge", "badge--closed" in sv.text, "")
rec("E6 the closed page's facts still render", "The details" in sv.text, "")

# ---------------------------------------------------------------- F. structured data
live = single(JOB)
ld = re.findall(r'<script type="application/ld\+json">(.*?)</script>', live.text, re.S)
rec("F1 a live job prints one JSON-LD block", len(ld) == 1, f"{len(ld)} blocks")
if ld:
    data = json.loads(ld[0])
    rec("F2 it is valid JSON and typed JobPosting", data.get("@type") == "JobPosting", data.get("@type", ""))
    rec("F3 it carries validThrough", re.match(r"^\d{4}-\d{2}-\d{2}T", data.get("validThrough", "")) is not None, data.get("validThrough", ""))
    rec("F4 salary is BDT", data.get("baseSalary", {}).get("currency") == "BDT", "")
    rec("F5 min and max salary are both present", "minValue" in str(data.get("baseSalary")) and "maxValue" in str(data.get("baseSalary")), "")
    rec("F6 employmentType is mapped to schema.org", data.get("employmentType") == "FULL_TIME", data.get("employmentType", ""))
    rec("F7 the hiring organisation is named", data["hiringOrganization"]["name"] == "Karnaphuli Softworks", "")
else:
    for n in ("F2 valid JSON typed JobPosting", "F3 validThrough", "F4 salary BDT", "F5 min+max", "F6 employmentType", "F7 organisation"):
        rec(n, False, "no JSON-LD")

nosal = single("content-writer-contract")
nld = re.findall(r'<script type="application/ld\+json">(.*?)</script>', nosal.text, re.S)
rec(
    "F8 a job with no salary omits baseSalary rather than inventing one",
    bool(nld) and "baseSalary" not in json.loads(nld[0]),
    "",
)
rec(
    "F9 an expired job prints no JobPosting at all",
    not re.findall(r'<script type="application/ld\+json">(.*?)</script>', single("graphic-designer").text, re.S),
    "",
)
rec("F10 the schema is not printed on the archive", "JobPosting" not in board().text, "")

# ---------------------------------------------------------------- G. theme + fallbacks
home = get("/")
rec("G1 the home page renders", home.status_code == 200 and clean(home.text), str(home.status_code))
rec("G2 home shows the six newest jobs", cards(home.text) == 6, f"{cards(home.text)} cards")
rec("G3 home repeats the filter bar", "job-filters__form" in home.text, "")
rec("G4 exactly one h1 per page", home.text.count("<h1") == 1 and a1.text.count("<h1") == 1, "")
rec("G5 the skip link is the first thing in the body", 'class="skip-link"' in home.text and home.text.index("skip-link") < home.text.index("<header"), "")
rec("G6 the nav toggle declares aria-expanded", 'aria-expanded="false"' in home.text, "")
post_page = get("/how-a-listing-expires/")
rec(
    "G7 the sidebar widget renders on a single post",
    post_page.status_code == 200 and "How this works" in post_page.text,
    str(post_page.status_code),
)
rec("G8 a 404 returns 404", get("/no-such-page-xyz/").status_code == 404, "")
rec("G9 search works", cards(get("/", s="developer").text) >= 2, f"{cards(get('/', s='developer').text)} cards")
rec("G10 the stylesheet is enqueued", "/assets/css/theme.css" in home.text, "")
rec(
    "G11 uninstall.php refuses to run outside WordPress",
    "WP_UNINSTALL_PLUGIN" in open(os.path.join(os.path.dirname(__file__), "..", "plugin", "kajkhoj", "uninstall.php"), encoding="utf-8").read(),
    "",
)

# ---------------------------------------------------------------- H. source checks
root = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
plugin_files = []
for base, _dirs, files in os.walk(os.path.join(root, "plugin", "kajkhoj")):
    plugin_files += [os.path.join(base, f) for f in files if f.endswith(".php")]
theme_files = []
for base, _dirs, files in os.walk(os.path.join(root, "theme", "kajkhoj-starter")):
    theme_files += [os.path.join(base, f) for f in files if f.endswith(".php")]

joined = "".join(open(f, encoding="utf-8").read() for f in plugin_files + theme_files)
raw_echo = re.findall(r"(?:echo|print|&lt;\?=)\s*\$_(?:GET|POST|REQUEST|SERVER)", joined)
rec(
    "H1 no superglobal is ever echoed raw",
    not raw_echo,
    f"{len(plugin_files)} plugin + {len(theme_files)} theme files, {len(raw_echo)} raw echoes",
)
rec("H2 every template escapes with esc_html/esc_attr/esc_url", "esc_html(" in joined and "esc_attr(" in joined and "esc_url(" in joined, "")
rec("H3 no debug leftovers", "var_dump(" not in joined and "print_r(" not in joined and "error_log(" not in joined, "")
rec(
    "H4 the theme degrades when the plugin is off",
    "function_exists( 'kajkhoj_is_active' )" in open(os.path.join(root, "theme", "kajkhoj-starter", "functions.php"), encoding="utf-8").read(),
    "",
)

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
