import os, re, json, datetime, requests
BASE="http://127.0.0.1:8899"
# Admin credentials come from the environment, never from this file.
#   WP_USER=admin WP_PASS=... python3 matrix4.py
# Admin-section tests are skipped when WP_PASS is unset.
WP_USER = os.environ.get("WP_USER", "admin")
WP_PASS = os.environ.get("WP_PASS", "")

if not WP_PASS:
    raise SystemExit(
        "WP_PASS is not set. Run with: WP_USER=admin WP_PASS='…' python3 " + __file__
    )
S=requests.Session()
res=[]
def rec(n,ok,d=""):
    res.append((n,"PASS" if ok else "FAIL",d)); print(("PASS" if ok else "FAIL"),"|",n,"|",d)

IDS = requests.get(BASE + "/_ids4.php").json()
D1 = str(IDS["Dr. Farhana Rahman"])

def wd(target,min_days=1):
    d=datetime.date.today()
    for i in range(min_days,60):
        c=d+datetime.timedelta(days=i)
        if c.weekday()==target: return c

def nonce():
    return re.search(r'name="sheba_booking_nonce" value="([^"]+)"', S.get(BASE+"/appointments/").text).group(1)

def book(**o):
    data={"action":"sheba_booking","sheba_booking_nonce":nonce(),"doctor_id":D1,
          "appointment_date":str(wd(0)),"appointment_time":"10:00","patient_name":"Demo B",
          "phone":"01712345678","email":"","reason":"","sheba_website":""}
    data.update({k:str(v) for k,v in o.items()})
    r=S.post(BASE+"/wp-admin/admin-post.php",data=data,headers={"Referer":BASE+"/appointments/"},allow_redirects=False)
    loc=r.headers.get("Location","")
    return loc, dict(re.findall(r'([a-z_]+)=([^&#]*)',loc))

print("reset:",requests.get(BASE+"/_reset4.php").text)
loc,p=book(appointment_time="10:00")
ref=p.get("sheba_ref","")
rec("E1 book 10:00", p.get("sheba_status")=="sent", ref)

j=S.get(BASE+"/wp-admin/admin-ajax.php?action=sheba_slots&doctor=" + D1 + "&date="+str(wd(0))).json()
taken=[s for s in j["slots"] if s["taken"]]
rec("E2 AJAX feed marks booked slot taken", any(s["time"]=="10:00" for s in taken), f"{len(taken)} taken, {len(j['slots'])} total")

# AJAX guards
r=S.get(BASE+"/wp-admin/admin-ajax.php?action=sheba_slots&doctor=" + D1 + "&date=not-a-date")
rec("E3 AJAX bad date -> 400", r.status_code==400, f"{r.status_code} {r.text[:40]}")
r=S.get(BASE+"/wp-admin/admin-ajax.php?action=sheba_slots&doctor=" + D1 + "&date=2030-01-01")
rec("E4 AJAX beyond window -> message, no slots", r.status_code==200 and r.json()["slots"]==[], r.json()["message"][:50])

# admin
A=requests.Session()
A.post(BASE+"/wp-login.php",data={"log":WP_USER,"pwd":WP_PASS,"wp-submit":"Log In","testcookie":"1","redirect_to":BASE+"/wp-admin/"},allow_redirects=True)
def page(params=None):
    p={"post_type":"sheba_doctor","page":"sheba-appointments"}; p.update(params or {})
    return A.get(BASE+"/wp-admin/edit.php",params=p)
def act(action,rid,p):
    esc=r'(?:&#0?38;|&amp;|&)'
    m=re.search(r'sheba_action='+action+esc+r'id='+str(rid)+esc+r'_wpnonce=([a-z0-9]+)',p.text)
    n=m.group(1) if m else ""
    return A.get(BASE+"/wp-admin/edit.php",params={"post_type":"sheba_doctor","page":"sheba-appointments","sheba_action":action,"id":rid,"_wpnonce":n},allow_redirects=False)

row=A.get(BASE+"/_row4.php",params={"ref":ref}).json()
rid=row["id"]
p=page()
rec("E5 filter ?sheba_status=pending shows row", ref in p.text, "")
p2=page({"sheba_status":"completed"})
rec("E6 filter completed hides pending row", ref not in p2.text, "")
p3=page({"sheba_date":str(wd(0))})
rec("E7 date filter shows row", ref in p3.text, "")
p4=page({"sheba_date":"2020-01-01"})
rec("E8 date filter excludes it", ref not in p4.text, "")

r=act("no_show",rid,p)
st=A.get(BASE+"/_row4.php",params={"ref":ref}).json()
rec("E9 no_show frees the slot too", st["status"]=="no_show" and not st["slot_key"], f"status={st['status']} slot_key={st['slot_key']}")
loc,pp=book(appointment_time="10:00")
rec("E10 freed slot bookable again", pp.get("sheba_status")=="sent", pp.get("sheba_ref",""))

row2=A.get(BASE+"/_row4.php",params={"ref":ref}).json()
p=page()
r=act("delete",rid,p)
import time; time.sleep(0.4)
gone=A.get(BASE+"/_row4.php",params={"ref":ref}).json()
rec("E11 delete action removes the row", not gone or gone.get("id") is None, str(gone)[:60])

# unauthenticated admin page
r=requests.get(BASE+"/wp-admin/edit.php",params={"post_type":"sheba_doctor","page":"sheba-appointments"},allow_redirects=False)
rec("E12 appointments screen while logged out -> redirect", r.status_code in (301,302), f"{r.status_code} -> {r.headers.get('Location','')[:60]}")

json.dump(res,open("/tmp/wptest/tests/matrix4b.json","w"),indent=1)
print("TOTAL",len(res),"FAIL",len([r for r in res if r[1]=='FAIL']))
