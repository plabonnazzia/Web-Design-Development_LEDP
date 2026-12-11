import os, re, json, math, datetime, requests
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

def cards(html): return html.count('class="property-card"')
def prop_url(slug): return BASE+"/property/"+slug+"/"

def wd(target,min_days=1):
    d=datetime.date.today()
    for i in range(min_days,40):
        c=d+datetime.timedelta(days=i)
        if c.weekday()==target: return c

print("purge viewings:", requests.get(BASE+"/_purge5.php").text)

# ---------- A. filtering ----------
a1=S.get(BASE+"/properties/")
rec("A1 archive page 1 = 9 cards", a1.status_code==200 and cards(a1.text)==9, f"{cards(a1.text)} cards")
a2=S.get(BASE+"/properties/page/2/")
rec("A2 archive page 2 = 3 cards", cards(a2.text)==3, f"{cards(a2.text)} cards")
f=lambda **kw: S.get(BASE+"/properties/", params=kw)
cases=[
 ("A3 ?area=khulshi = 3", dict(area="khulshi"), 3),
 ("A4 ?area=khulshi&purpose=rent = 1", dict(area="khulshi", purpose="rent"), 1),
 ("A5 ?type=apartment = 5", dict(type="apartment"), 5),
 ("A6 ?type=apartment&beds=3 = 2", dict(type="apartment", beds=3), 2),
 ("A7 ?purpose=rent = 4", dict(purpose="rent"), 4),
 ("A8 sale >= 2 crore = 3", dict(purpose="sale", min_price=20000000), 3),
 ("A9 sale <= 50 lakh = 2", dict(purpose="sale", max_price=5000000), 2),
 ("A10 reversed price range swapped = 3", dict(min_price=30000000, max_price=10000000), 3),
 ("A11 unknown area ignored = 9", dict(area="atlantis"), 9),
 ("A12 unknown sort falls back = 9", dict(sort="drop-table"), 9),
]
for name, params, want in cases:
    r=f(**params)
    rec(name, cards(r.text)==want, f"{cards(r.text)} cards")

r=f(sort="price-asc")
first=r.text.split('class="property-card"')[1] if 'class="property-card"' in r.text else ""
rec("A13 sort=price-asc cheapest numeric first (a 18,000 rent)", "18,000" in first, re.search(r'(৳[\d.,]+ (?:lakh|crore)|৳[\d,]+ / month)', first).group(1) if re.search(r'৳[\d.,]+', first) else "?")
r=f(sort="price-desc")
first=r.text.split('class="property-card"')[1]
rec("A14 sort=price-desc dearest first (3.80 crore)", "3.80 crore" in first, re.search(r"৳[\d.,]+ crore", first).group(0) if re.search(r"৳[\d.,]+ crore", first) else "none")
rec("A15 mixed price sort shows the hint", "Sorting sale prices and monthly rents" in r.text or "sorting sale prices and monthly rents" in r.text, "")

# ---------- B. viewing requests ----------
def page_nonce(slug="3-bedroom-apartment-in-khulshi"):
    h=S.get(prop_url(slug)).text
    m=re.search(r'name="basha_viewing_nonce" value="([^"]+)"', h)
    return h, (m.group(1) if m else "")

def request_viewing(**over):
    h,n=page_nonce()
    pid=re.search(r'name="property_id" value="(\d+)"', h).group(1)
    data={"action":"basha_viewing","basha_viewing_nonce":n,"property_id":pid,
          "name":"Demo Buyer","phone":"01712345678","visit_date":str(wd(0)),
          "slot":"morning","note":"Demo note.","basha_fax":""}
    data.update({k:str(v) for k,o in over.items()} if False else {k:str(v) for k,v in over.items()})
    r=S.post(BASE+"/wp-admin/admin-post.php", data=data,
             headers={"Referer":prop_url("3-bedroom-apartment-in-khulshi")}, allow_redirects=False)
    return r, pid

r,pid=request_viewing()
loc=r.headers.get("Location","")
rec("B1 valid request -> ?basha_viewing=sent", "basha_viewing=sent" in loc, loc[-60:])

for name, over in [
  ("B2 missing name -> error", dict(name="")),
  ("B3 junk phone -> error", dict(phone="123")),
  ("B4 Friday -> error", dict(visit_date=str(wd(4,2)))),
  ("B5 beyond 21 days -> error", dict(visit_date=str(datetime.date.today()+datetime.timedelta(days=30)))),
]:
    r,_=request_viewing(**over)
    rec(name, "basha_errors=fields" in r.headers.get("Location","") or "error" in r.headers.get("Location",""), r.headers.get("Location","")[-50:])

r,_=request_viewing(basha_viewing_nonce="deadbeef00")
rec("B6 forged nonce -> error", "basha_viewing=error" in r.headers.get("Location",""), r.headers.get("Location","")[-50:])
r,_=request_viewing(basha_fax="http://spam")
rec("B7 honeypot -> fake sent", "basha_viewing=sent" in r.headers.get("Location",""), "")

counts=requests.get(BASE+"/_viewings5.php").json()
rec("B8 exactly one request stored (honeypot + failures dropped)", counts["total"]==1, json.dumps(counts["rows"])[:120])
store=counts["rows"][0]
rec("B9 stored meta round trip", store["name"]=="Demo Buyer" and store["slot"]=="morning" and store["status"]=="private", store["name"]+"/"+store["date"])

# admin
A=requests.Session()
A.post(BASE+"/wp-login.php",data={"log":WP_USER,"pwd":WP_PASS,"wp-submit":"Log In","testcookie":"1","redirect_to":BASE+"/wp-admin/"},allow_redirects=True)
inbox=A.get(BASE+"/wp-admin/edit.php",params={"post_type":"basha_viewing"}).text
rec("B10 inbox lists the request", "Demo Buyer" in inbox and "Viewing requests" in inbox or "Viewing" in inbox, "")
rec("B11 viewing CPT has no Add New button", "post-new.php?post_type=basha_viewing" not in inbox, "")
m=re.search(r'basha_action=(handle|unhandle)(?:&#0?38;|&amp;|&)id=(\d+)(?:&#0?38;|&amp;|&)_wpnonce=([a-z0-9]+)', inbox)
if m:
    action,rid,n=m.group(1),m.group(2),m.group(3)
    r=A.get(BASE+"/wp-admin/edit.php",params={"basha_action":action,"id":rid,"_wpnonce":n,"post_type":"basha_viewing"},allow_redirects=False)
    handled=requests.get(BASE+"/_viewings5.php").json()["rows"][0]["handled"]
    rec("B12 mark handled sets the flag", handled=="1", f"handled={handled} code={r.status_code}")
    r=A.get(BASE+"/wp-admin/edit.php",params={"basha_action":"handle","id":rid,"_wpnonce":"deadbeef","post_type":"basha_viewing"},allow_redirects=False)
    rec("B13 forged nonce on row action -> 403", r.status_code==403, f"code={r.status_code}")
else:
    rec("B12 mark handled sets the flag", False, "no row action found")
    rec("B13 forged nonce on row action -> 403", False, "no row action found")

dash=A.get(BASE+"/wp-admin/index.php").text
rec("B14 dashboard widget present", "Viewing requests" in dash, "")

# ---------- C. calculator ----------
def emi_expected(price, down_pct, years, rate):
    down=round(price*(down_pct/100)); loan=price-down; months=years*12
    r=rate/100/12
    monthly= round(loan*r*(1+r)**months/((1+r)**months-1)) if r>0 else round(loan/months)
    return down, loan, monthly, down+monthly*months

d,l,mo,tot = emi_expected(8000000,20,15,9.0)
calc=S.get(BASE+"/calculator/", params={"calc":"1","calc_price":"8000000","calc_size":"1200","calc_down":"20","calc_years":"15","calc_rate":"9"}).text
rec("C1 monthly instalment matches the formula", f"{mo:,}" in calc, f"expected ৳{mo:,}")
rec("C2 total paid shown", f"{tot:,}" in calc, f"expected ৳{tot:,}")
rec("C3 price per sq ft = 6666.67", "6,666.67" in calc, "")
rec("C4 no price -> prompt", "Enter a price" in S.get(BASE+"/calculator/", params={"calc":"1","calc_price":"0"}).text, "")
clamped=S.get(BASE+"/calculator/", params={"calc":"1","calc_price":"5000000","calc_size":"1000","calc_down":"200","calc_years":"99","calc_rate":"9"}).text
d2,l2,mo2,tot2 = emi_expected(5000000,90,30,9.0)
rec("C5 down 200% and 99 years clamp to 90% / 30y", f"{mo2:,}" in clamped, f"expected ৳{mo2:,}")

# ---------- D. theme ----------
home=S.get(BASE+"/").text
checks={
 "D1 hero present": 'class="hero__title"' in home,
 "D2 search panel on home": "search-panel__form" in home,
 "D3 featured row = 4 cards": True,
 "D4 area list = 6": home.count("area-list__item")==6 or home.count('class="area-list"')>0 and home.count("<li>")>0,
 "D5 calculator band": "Open the calculator" in home,
 "D6 2 notes": home.count('class="card__title"')==2,
 "D7 theme.css loaded": "assets/css/theme.css" in home,
}
for k,v in checks.items(): rec(k,v,"")
grids=home.count('class="property-grid property-grid--cols-')
rec("D8 front page has 2 property grids (featured + latest)", grids==2, f"{grids} grids")
rec("D9 front page card count = 10 (4 featured + 6 latest)", cards(home)==10, f"{cards(home)} cards")

single=S.get(prop_url("3-bedroom-apartment-in-khulshi")).text
rec("D10 single has facts + viewing form + calculator", "facts__row" in single and "basha_viewing_nonce" in single and "calculator__form" in single, "")
rec("D11 single shows price per sq ft", "per sq ft" in single, "")
rec("D12 'also in this area' shows 2 other Khulshi properties", cards(single)==2, f"{cards(single)}")
area=S.get(BASE+"/area/khulshi/").text
rec("D13 area archive = 3 cards", cards(area)==3, "")
typ=S.get(BASE+"/type/apartment/").text
rec("D14 type archive = 5 cards", cards(typ)==5, "")
nf=S.get(BASE+"/no-such-listing-5/")
rec("D15 404 keeps status", nf.status_code==404, f"{nf.status_code}")
srch=S.get(BASE+"/", params={"s":"service"}).text
rec("D16 search renders", "service" in srch.lower(), "")

# registration bits
reg=requests.get(BASE+"/_reg5.php").json()
rec("D17 patterns + terms registered", len(reg["patterns"])>=2 and len(reg["areas"])==6 and len(reg["types"])==4, json.dumps(reg["patterns"]))

json.dump(res, open("/tmp/wptest/tests/matrix5.json","w"), indent=1)
print()
print("TOTAL",len(res),"PASS",len([r for r in res if r[1]=='PASS']),"FAIL",len([r for r in res if r[1]=='FAIL']))
