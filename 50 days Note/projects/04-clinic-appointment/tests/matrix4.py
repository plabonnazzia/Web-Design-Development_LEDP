import os, re, json, datetime, requests, sys

BASE = "http://127.0.0.1:8899"
# Admin credentials come from the environment, never from this file.
#   WP_USER=admin WP_PASS=... python3 matrix4.py
# Admin-section tests are skipped when WP_PASS is unset.
WP_USER = os.environ.get("WP_USER", "admin")
WP_PASS = os.environ.get("WP_PASS", "")

if not WP_PASS:
    raise SystemExit(
        "WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 " + __file__
    )
S = requests.Session()
S.headers.update({"User-Agent": "sheba-matrix/1.0"})
results = []
print("reset:", requests.get(BASE + "/_reset4.php").text)
IDS = requests.get(BASE + "/_ids4.php").json()
D1 = str(IDS["Dr. Farhana Rahman"])   # Sun-Thu+Sat 09:00-13:00, 15 min
D2 = str(IDS["Dr. Imtiaz Hossain"])   # Sun/Tue/Thu 10:00-14:00, 20 min
print("doctor ids:", D1, D2)

def rec(name, ok, detail=""):
    results.append((name, "PASS" if ok else "FAIL", detail))
    print(("PASS" if ok else "FAIL"), "|", name, "|", detail)

def nonce():
    r = S.get(BASE + "/appointments/")
    m = re.search(r'name="sheba_booking_nonce" value="([^"]+)"', r.text)
    assert m, "no nonce found on /appointments/"
    return m.group(1)

def weekday_date(target_wd, min_days=1):
    d = datetime.date.today()
    for i in range(min_days, 60):
        cand = d + datetime.timedelta(days=i)
        if cand.weekday() == target_wd:
            return cand
    raise RuntimeError("no date")

def post_booking(**over):
    data = {
        "action": "sheba_booking",
        "sheba_booking_nonce": nonce(),
        "doctor_id": D1,
        "appointment_date": "",
        "appointment_time": "",
        "patient_name": "Demo Patient",
        "phone": "01712345678",
        "email": "demo@example.com",
        "reason": "Demo reason for a fictional visit.",
        "sheba_website": "",
    }
    data.update({k: str(v) for k, v in over.items()})
    r = S.post(BASE + "/wp-admin/admin-post.php", data=data,
               headers={"Referer": BASE + "/appointments/"}, allow_redirects=False)
    return r

def q(r):
    loc = r.headers.get("Location", "")
    return loc, dict(re.findall(r'([a-z_]+)=([^&#]*)', loc))

# ---------- A. slot generation ----------
r = S.get(BASE + "/wp-admin/admin-ajax.php?action=sheba_slots&doctor=" + D1 + "&date=" + str(weekday_date(0)))  # Monday
j = r.json()
rec("A1 doctor A Monday slots = 16", len(j["slots"]) == 16, f"{len(j['slots'])} slots")
r = S.get(BASE + "/wp-admin/admin-ajax.php?action=sheba_slots&doctor=" + D2 + "&date=" + str(weekday_date(1)))  # Tue (doctor 35 sits Sun/Tue/Thu)
j35 = r.json()
rec("A2 doctor B Tuesday slots = 12 (20 min step)", len(j35["slots"]) == 12, f"{len(j35['slots'])} slots")
fri = weekday_date(4)
jf = S.get(BASE + "/wp-admin/admin-ajax.php?action=sheba_slots&doctor=" + D1 + "&date=" + str(fri)).json()
rec("A3 Friday -> no slots (clinic closed)", jf["slots"] == [], jf.get("message", "")[:50])
jb = S.get(BASE + "/wp-admin/admin-ajax.php?action=sheba_slots&doctor=999&date=" + str(weekday_date(0))).json()
rec("A4 unknown doctor -> no slots", jb["slots"] == [], "ok")

# ---------- B. booking happy path ----------
target = weekday_date(0)
loc, params = q(post_booking(appointment_date=target, appointment_time="09:00"))
ref = params.get("sheba_ref", "")
rec("B1 valid booking -> status=sent + ref", params.get("sheba_status") == "sent" and re.match(r"^SHB-[A-Z2-9]{6}$", ref or ""), f"ref={ref}")

# ---------- C. double book same slot ----------
loc, params = q(post_booking(appointment_date=target, appointment_time="09:00", patient_name="Demo Second", phone="01812345678"))
rec("C1 same slot again -> slot_taken", params.get("sheba_errors") == "slot_taken", loc[:90])

# ---------- C2. true concurrent race ----------
tgt2 = weekday_date(0)
d1 = {"action":"sheba_booking","sheba_booking_nonce":nonce(),"doctor_id":D1,"appointment_date":str(tgt2),
      "appointment_time":"09:15","patient_name":"Race One","phone":"01711111111","email":"","reason":"","sheba_website":""}
d2 = dict(d1); d2["patient_name"] = "Race Two"; d2["phone"] = "01722222222"
import threading
out = {}
def fire(tag, data):
    s = requests.Session()
    r = s.post(BASE + "/wp-admin/admin-post.php", data=data, headers={"Referer": BASE + "/appointments/"}, allow_redirects=False)
    out[tag] = r.headers.get("Location", "")
t1 = threading.Thread(target=fire, args=("a", d1)); t2 = threading.Thread(target=fire, args=("b", d2))
t1.start(); t2.start(); t1.join(); t2.join()
oks = [v for v in out.values() if "sheba_status=sent" in v]
taken = [v for v in out.values() if "slot_taken" in v]
rec("C2 concurrent same-slot race: exactly one wins", len(oks) == 1 and len(taken) == 1, json.dumps({k: v[:60] for k, v in out.items()}))

# ---------- D/E/F/G/H/I/J validation ----------
cases = [
 ("D1 junk phone -> fields", dict(appointment_date=weekday_date(0), appointment_time="10:00", phone="abc"), "fields"),
 ("E1 missing name -> fields", dict(appointment_date=weekday_date(0), appointment_time="10:00", patient_name=""), "fields"),
 ("F1 bad email -> fields", dict(appointment_date=weekday_date(0), appointment_time="10:00", email="not-an-email"), "fields"),
 ("I1 Friday date -> fields", dict(appointment_date=weekday_date(4, 2), appointment_time="09:00"), "fields"),
 ("J1 46 days ahead -> fields", dict(appointment_date=datetime.date.today() + datetime.timedelta(days=46), appointment_time="09:00"), "fields"),
]
for name, over, want in cases:
    loc, params = q(post_booking(**over))
    rec(name, params.get("sheba_errors") == want, loc.split("?")[-1][:70])

# honeypot
loc, params = q(post_booking(appointment_date=weekday_date(0), appointment_time="10:00", sheba_website="http://spam.example"))
rec("G1 honeypot -> fake success, no ref", params.get("sheba_status") == "sent" and "sheba_ref" not in params, loc.split("?")[-1][:70])

# forged nonce
loc, params = q(post_booking(appointment_date=weekday_date(0), appointment_time="10:00", sheba_booking_nonce="deadbeef00"))
rec("H1 forged nonce -> nonce error, nothing stored", params.get("sheba_errors") == "nonce", loc.split("?")[-1][:70])

# ---------- K/L lookup ----------
r = S.get(BASE + "/appointments/", params={"sheba_lookup_ref": ref, "sheba_lookup_phone": "01712345678"})
rec("K1 lookup ref+phone finds ticket", ref in r.text and "ticket__ref" in r.text, f"{ref}")
r2 = S.get(BASE + "/appointments/", params={"sheba_lookup_ref": ref, "sheba_lookup_phone": "01999999999"})
rec("L1 wrong phone -> not found", "No appointment matches" in r2.text, "notfound shown")

# ---------- M. admin ----------
A = requests.Session()
lr = A.get(BASE + "/wp-login.php")
A.post(BASE + "/wp-login.php", data={"log":WP_USER,"pwd":WP_PASS,"wp-submit":"Log In","testcookie":"1","redirect_to":BASE+"/wp-admin/"}, allow_redirects=True)
admin_ok = "wpadminbar" in A.get(BASE + "/wp-admin/").text or "Dashboard" in A.get(BASE + "/wp-admin/").text
rec("M0 admin login", admin_ok, "")

def db_row(reference):
    r = A.get(BASE + "/_row4.php", params={"ref": reference})
    return r.json()

# find the id of ref
row = db_row(ref)
rid = row.get("id") if isinstance(row, dict) else 0
page = A.get(BASE + "/wp-admin/edit.php", params={"post_type":"sheba_doctor","page":"sheba-appointments"}).text
rec("M1 appointments screen loads with the row", ref in page, f"row id={rid}")

def admin_action(action, rid, nonce_value=None):
    esc = r'(?:&#0?38;|&amp;|&)'
    n = nonce_value or re.search(r'sheba_action=' + action + esc + r'id=' + str(rid) + esc + r'_wpnonce=([a-z0-9]+)', page)
    n = n if isinstance(n, str) else (n.group(1) if n else "")
    return A.get(BASE + "/wp-admin/edit.php", params={
        "post_type":"sheba_doctor","page":"sheba-appointments",
        "sheba_action": action, "id": rid, "_wpnonce": n}, allow_redirects=False)

r = admin_action("confirm", rid)
st = db_row(ref)["status"]
rec("M2 pending -> confirmed", st == "confirmed", f"status={st} code={r.status_code}")
r = admin_action("complete", rid)
rec("M3 confirmed -> completed", db_row(ref)["status"] == "completed", db_row(ref)["status"])

# bad nonce on an admin action
r = admin_action("cancel", rid, nonce_value="deadbeef00")
rec("N1 forged admin nonce -> 403", r.status_code == 403, f"code={r.status_code}")

# ---------- O. cancel frees the slot ----------
loc, params = q(post_booking(appointment_date=target, appointment_time="09:00", patient_name="Demo Third", phone="01555555555"))
rec("O1 slot 09:00 still held by completed appt", params.get("sheba_errors") == "slot_taken", "held")
r = admin_action("cancel", rid)
rec("O2 cancel sets status + clears slot_key", db_row(ref)["status"] == "cancelled" and db_row(ref)["slot_key"] in (None, ""), f"status={db_row(ref)['status']} slot_key={db_row(ref)['slot_key']}")
loc, params = q(post_booking(appointment_date=target, appointment_time="09:00", patient_name="Demo Fourth", phone="01666666666"))
rec("O3 slot bookable again after cancel", params.get("sheba_status") == "sent", params.get("sheba_ref", ""))

# ---------- P. theme markup ----------
home = S.get(BASE + "/").text
checks = {
 "P1 topbar": 'class="topbar"' in home,
 "P2 dept chips = 6": home.count('dept-list__item') == 6,
 "P3 doctor cards = 6": home.count('class="doctor-card"') == 6,
 "P4 booking form present": "data-booking-form" in home,
 "P5 lookup present": 'class="lookup"' in home,
 "P6 footer 3 cols": home.count("site-footer__col") == 3,
}
for k, v in checks.items():
    rec(k, v, "")
arc = S.get(BASE + "/doctors/").text
rec("P7 /doctors/ lists 8 doctors", arc.count('class="doctor-card"') == 8, f"{arc.count('class=\"doctor-card\"')} cards")
doc = S.get(BASE + "/doctors/dr-farhana-rahman/").text
rec("P8 doctor single has facts + booking link", "facts__row" in doc and "Book with this doctor" in doc, "")
dept = S.get(BASE + "/department/cardiology/").text
rec("P9 department archive shows 2 cardiologists", dept.count('class="doctor-card"') == 2, f"{dept.count('class=\"doctor-card\"')} cards")
nf = S.get(BASE + "/no-such-page-4/")
rec("P10 404 keeps status 404", nf.status_code == 404, f"code={nf.status_code}")
s404 = S.get(BASE + "/?s=fever").text
rec("P11 search page renders", "fever" in s404.lower(), "")

print()
fails = [r for r in results if r[1] == "FAIL"]
print(f"TOTAL {len(results)} | PASS {len(results)-len(fails)} | FAIL {len(fails)}")
json.dump(results, open("/tmp/wptest/tests/matrix4.json", "w"), indent=1)
