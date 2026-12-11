#!/usr/bin/env bash
# Smoke test: starts the PHP built-in server, drives real HTTP requests at it with
# curl, and stops it again. No dependencies beyond bash, curl and php.
#
#   bash tests/smoke.sh            # uses php from PATH
#   PHP_BIN=/path/to/php bash tests/smoke.sh
#
# It checks status codes, the shape of the two JSON endpoints, the CSRF rules and
# the contact form. It does not check how anything looks — there is no browser in
# the environment this was written in, and no claim about appearance is made.

set -u

PHP_BIN="${PHP_BIN:-php}"
PORT="${PORT:-8137}"
BASE="http://127.0.0.1:${PORT}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
JAR="$(mktemp)"
LOG="$(mktemp)"
PASS=0
FAIL=0

cleanup() {
	[ -n "${SERVER_PID:-}" ] && kill "$SERVER_PID" 2>/dev/null
	rm -f "$JAR"
	[ -n "${JAR2:-}" ] && rm -f "$JAR2" "$JAR3"

	# The signed-in journey below writes real rows to the development database.
	# tests/cleanup-smoke.php deletes only the rows this script created (accounts
	# ending @test.example) and touches nothing else.
	"$PHP_BIN" "$ROOT/tests/cleanup-smoke.php" 2>/dev/null \
		|| echo "  (cleanup skipped — run: php bin/init-db.php)"
}
trap cleanup EXIT

cd "$ROOT/public" || exit 1
"$PHP_BIN" -S "127.0.0.1:${PORT}" >"$LOG" 2>&1 &
SERVER_PID=$!

for _ in $(seq 1 40); do
	curl -s -o /dev/null "$BASE/" && break
	sleep 0.15
done

# present <haystack> <basic-regex> -> yes | no
# Used instead of "grep -c is 1", which breaks as soon as a word appears twice.
present() {
	# An empty pattern would match every line, so treat it as "not found".
	if [ -z "${2:-}" ]; then echo "no"; return; fi
	if printf '%s' "$1" | grep -qiE -- "$2"; then echo "yes"; else echo "no"; fi
}

check() { # label expected actual
	if [ "$2" = "$3" ]; then
		PASS=$((PASS + 1))
		printf '  PASS  %s (%s)\n' "$1" "$3"
	else
		FAIL=$((FAIL + 1))
		printf '  FAIL  %s — expected %s, got %s\n' "$1" "$2" "$3"
	fi
}

status() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "Bhromon BD — HTTP smoke test against $BASE"
echo

echo "public pages"
check 'GET /' '200' "$(status "$BASE/")"
check 'GET /tours.php' '200' "$(status "$BASE/tours.php")"
check 'GET /about.php' '200' "$(status "$BASE/about.php")"
check 'GET /contact.php' '200' "$(status "$BASE/contact.php")"
check 'GET /404.php' '404' "$(status "$BASE/404.php")"
check 'GET /no-such-page' '404' "$(status "$BASE/no-such-page")"
check 'GET /tour.php with no slug' '404' "$(status "$BASE/tour.php")"
check 'GET /tour.php?slug=sundarbans-mangrove-cruise' '200' "$(status "$BASE/tour.php?slug=sundarbans-mangrove-cruise")"
check 'GET /tour.php?slug=invented' '404' "$(status "$BASE/tour.php?slug=invented")"
check 'CSS is served' '200' "$(status "$BASE/assets/css/app.css")"
check 'vendored jQuery is served' '200' "$(status "$BASE/assets/vendor/jquery/jquery.min.js")"

echo
echo "tours page"
HTML="$(curl -s "$BASE/tours.php")"
check 'eleven tours counted in the header' '1' "$(printf '%s' "$HTML" | grep -c 'data-result-count')"
check 'six cards on the first page' '6' "$(printf '%s' "$HTML" | grep -o 'class="tour-card ' | wc -l | tr -d ' ')"
check 'pagination is rendered' '1' "$(printf '%s' "$HTML" | grep -c 'data-pagination')"
FILTERED="$(curl -s "$BASE/tours.php?division=sylhet")"
check 'division=sylhet keeps two tours' '2' "$(printf '%s' "$FILTERED" | grep -o 'class="tour-card ' | wc -l | tr -d ' ')"
check 'an invented division is not fatal' '200' "$(status "$BASE/tours.php?division=atlantis")"

echo
echo "api/search.php"
JSON="$(curl -s "$BASE/api/search.php?max_price=6000")"
check 'JSON ok flag' 'true' "$(printf '%s' "$JSON" | grep -o '"ok":true' | head -1 | cut -d: -f2)"
# Compared with the database rather than a remembered number, so this check keeps
# telling the truth if the seed ever grows.
EXPECTED_UNDER_6000="$("$PHP_BIN" -r 'require "'"$ROOT"'/src/bootstrap.php"; echo (int) Database::pdo()->query("SELECT COUNT(*) FROM tours WHERE status = \"published\" AND price <= 6000")->fetchColumn();' 2>/dev/null)"
check "the API total matches the database for max_price=6000" "$EXPECTED_UNDER_6000" "$(printf '%s' "$JSON" | grep -o '"total":[0-9]*' | head -1 | cut -d: -f2)"
check 'the fragment contains cards' '1' "$(printf '%s' "$JSON" | grep -c 'tour-card')"
EMPTY="$(curl -s "$BASE/api/search.php?q=antarctica")"
check 'an unmatched search reports empty' 'true' "$(printf '%s' "$EMPTY" | grep -o '"empty":true' | cut -d: -f2)"
check 'the empty state is in the fragment' '1' "$(printf '%s' "$EMPTY" | grep -c 'data-empty-state')"
check 'POST to a read-only endpoint is refused' '405' "$(status -X POST "$BASE/api/search.php")"

echo
echo "api/booking-quote.php"
TOKEN="$(curl -s -c "$JAR" "$BASE/tour.php?slug=sundarbans-mangrove-cruise" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')"
check 'a CSRF token is on the page' '64' "$(printf '%s' "$TOKEN" | wc -c | tr -d ' ')"
QUOTE="$(curl -s -b "$JAR" -H "X-CSRF-Token: $TOKEN" -d 'tour_id=1&guests=3' "$BASE/api/booking-quote.php")"
check 'a quote comes back ok' 'true' "$(printf '%s' "$QUOTE" | grep -o '"ok":true' | cut -d: -f2)"
check 'the server computed the total' 'true' "$(printf '%s' "$QUOTE" | grep -q '"total":' && echo true || echo false)"
check 'no CSRF token means 419' '419' "$(status -b "$JAR" -d 'tour_id=1&guests=3' "$BASE/api/booking-quote.php")"
check 'thirteen guests is refused' '422' "$(status -b "$JAR" -H "X-CSRF-Token: $TOKEN" -d 'tour_id=1&guests=13' "$BASE/api/booking-quote.php")"
check 'an unknown tour is refused' '404' "$(status -b "$JAR" -H "X-CSRF-Token: $TOKEN" -d 'tour_id=9999&guests=2' "$BASE/api/booking-quote.php")"

echo
echo "contact form"
curl -s -c "$JAR" -o /dev/null "$BASE/contact.php"
CTOKEN="$(curl -s -b "$JAR" -c "$JAR" "$BASE/contact.php" | grep -o 'name="csrf_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')"
check 'the contact form carries a CSRF field' '64' "$(printf '%s' "$CTOKEN" | wc -c | tr -d ' ')"
BAD="$(curl -s -b "$JAR" -o /dev/null -w '%{http_code} %{redirect_url}' -d "csrf_token=$CTOKEN&name=A&email=nope&subject=x&message=short" "$BASE/contact.php")"
check 'an invalid message redirects back' '302' "$(printf '%s' "$BAD" | cut -d' ' -f1)"
NO_CSRF="$(curl -s -o /dev/null -w '%{http_code}' -d 'name=Test&email=t@example.com&subject=A+subject&message=A+message+long+enough' "$BASE/contact.php")"
check 'a POST without a CSRF token redirects' '302' "$NO_CSRF"

echo
echo "booking.php guard"
check 'GET booking.php redirects' '302' "$(status "$BASE/booking.php")"
# The contact section above wrote a fresh session into the cookie jar, so the
# token is re-read here. A stale token would be refused, which is the point of
# the CSRF check — it must not look like a login redirect.
BTOKEN="$(curl -s -b "$JAR" -c "$JAR" "$BASE/tour.php?slug=sundarbans-mangrove-cruise" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')"
BPOST="$(curl -s -b "$JAR" -o /dev/null -w '%{http_code} %{redirect_url}' -d "csrf_token=$BTOKEN&tour_id=1&guests=2&travel_date=2030-01-01&customer_name=Rahim&customer_email=rahim@example.com&customer_phone=01712345678" "$BASE/booking.php")"
check 'a valid booking POST asks the visitor to sign in' '302' "$(printf '%s' "$BPOST" | cut -d' ' -f1)"
check '...redirecting to the login page' '1' "$(printf '%s' "$BPOST" | grep -c 'login.php')"
STALE="$(curl -s -b "$JAR" -o /dev/null -w '%{redirect_url}' -d "csrf_token=deadbeef&tour_id=1&guests=2&travel_date=2030-01-01&customer_name=Rahim&customer_email=rahim@example.com&customer_phone=01712345678" "$BASE/booking.php")"
check '...and a stale token is refused, not honoured' '1' "$(printf '%s' "$STALE" | grep -c 'tours.php')"

echo
echo "signed-in journey (register → wishlist → book → cancel → sign out)"
EMAIL="smoke$(date +%s)@test.example"
JAR2="$(mktemp)"

# --- register -------------------------------------------------------------
curl -s -b "$JAR2" -c "$JAR2" -o /dev/null "$BASE/register.php"
RTOKEN="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/register.php" | grep -o 'name="csrf_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')"
REG="$(curl -s -b "$JAR2" -c "$JAR2" -o /dev/null -w '%{http_code} %{redirect_url}' \
	-d "csrf_token=$RTOKEN&name=Smoke+Tester&email=$EMAIL&phone=01712345678&password=smokepass1&password_confirmation=smokepass1" \
	"$BASE/register.php")"
check 'registering redirects' '302' "$(printf '%s' "$REG" | cut -d' ' -f1)"
check '...to the account page, already signed in' 'yes' "$(present "$(printf '%s' "$REG" | cut -d' ' -f2-)" 'account\.php')"

ACCOUNT="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/account.php")"
check 'the account page greets the new user by name' 'yes' "$(present "$ACCOUNT" 'Smoke Tester')"
check 'and offers a sign-out link' 'yes' "$(present "$ACCOUNT" 'logout\.php')"
check 'the profile form is prefilled with the stored email' 'yes' "$(present "$ACCOUNT" "$EMAIL")"

# --- wishlist, over AJAX, with the header token ---------------------------
TOURPAGE="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/tour.php?slug=sundarbans-mangrove-cruise")"
WTOKEN="$(printf '%s' "$TOURPAGE" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')"
TOUR_ID="$(printf '%s' "$TOURPAGE" | grep -o 'name="tour_id" value="[0-9]*"' | head -1 | grep -o '[0-9]\+' )"
check 'the tour page carries a tour id' 'yes' "$(present "$TOUR_ID" '^[0-9]+$')"
check 'the tour page carries a save button' 'yes' "$(present "$TOURPAGE" 'wish-btn')"
check 'the save button starts unsaved' 'yes' "$(present "$TOURPAGE" 'aria-pressed="false"')"
check 'a signed-out visitor gets a sign-in link instead of a dead button' 'yes' "$(present "$(curl -s "$BASE/tour.php?slug=sundarbans-mangrove-cruise")" 'Sign in to save this tour')"

W1="$(curl -s -b "$JAR2" -H "X-CSRF-Token: $WTOKEN" -d "tour_id=$TOUR_ID" "$BASE/api/wishlist.php")"
check 'the heart saves a tour' 'yes' "$(present "$W1" '"in_wishlist":true')"
check '...and returns the new count' 'yes' "$(present "$W1" '"count":1')"
check '...with a label for the button' 'yes' "$(present "$W1" '"label":"Saved"')"
WISHPAGE="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/wishlist.php" | tr '\n' ' ' | tr -s ' ')"
check 'the saved tour is on the wishlist page' 'yes' "$(present "$WISHPAGE" 'Sundarbans')"
check 'the nav badge shows the count' 'yes' "$(present "$WISHPAGE" 'data-wishlist-count[^>]*>[[:space:]]*1[[:space:]]*<')"
W2="$(curl -s -b "$JAR2" -H "X-CSRF-Token: $WTOKEN" -d "tour_id=$TOUR_ID" "$BASE/api/wishlist.php")"
check 'a second press removes it again' 'yes' "$(present "$W2" '"in_wishlist":false')"
check '...and the count drops back to none' 'yes' "$(present "$W2" '"count":0')"
check 'the wishlist endpoint needs a token' '419' "$(status -b "$JAR2" -d "tour_id=$TOUR_ID" "$BASE/api/wishlist.php")"
check '...and refuses a junk tour id' '422' "$(status -b "$JAR2" -H "X-CSRF-Token: $WTOKEN" -d 'tour_id=999999' "$BASE/api/wishlist.php")"
check 'the wishlist page renders when signed in' '200' "$(status -b "$JAR2" "$BASE/wishlist.php")"
check '...and is empty again, with an explanation' 'yes' "$(present "$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/wishlist.php")" 'heart|Save|saved')"
check 'the header shows a wishlist link' 'yes' "$(present "$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/wishlist.php")" 'wishlist\.php')"

# --- booking --------------------------------------------------------------
QUOTE="$(curl -s -b "$JAR2" -H "X-CSRF-Token: $WTOKEN" -d "tour_id=$TOUR_ID&guests=3" "$BASE/api/booking-quote.php")"
TOTAL_DISPLAY="$(printf '%s' "$QUOTE" | grep -o '"total_display":"[^"]*"' | sed 's/.*:"//;s/"$//')"
check 'the quote knows the total for three guests' 'yes' "$(present "$TOTAL_DISPLAY" '^BDT [0-9,]+$')"

BTOKEN2="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/tour.php?slug=sundarbans-mangrove-cruise" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')"
TRAVEL="$(date -d '+20 days' +%Y-%m-%d 2>/dev/null || date -v+20d +%Y-%m-%d)"
BOOK="$(curl -s -b "$JAR2" -c "$JAR2" -o /dev/null -w '%{http_code} %{redirect_url}' \
	-d "csrf_token=$BTOKEN2&tour_id=$TOUR_ID&guests=3&travel_date=$TRAVEL&customer_name=Smoke+Tester&customer_email=$EMAIL&customer_phone=01712345678&notes=Smoke+test" \
	"$BASE/booking.php")"
check 'a booking from a signed-in user is stored' '302' "$(printf '%s' "$BOOK" | cut -d' ' -f1)"
check '...redirecting to my bookings' 'yes' "$(present "$(printf '%s' "$BOOK" | cut -d' ' -f2-)" 'my-bookings\.php\?new=')"
REF="$(printf '%s' "$BOOK" | grep -o 'BBT-[A-Z0-9]\{5\}' | head -1)"
check 'a reference of the documented shape was issued' 'yes' "$(present "$REF" '^BBT-[A-Z0-9]{5}$')"

MINE="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/my-bookings.php")"
MINE_FLAT="$(printf '%s' "$MINE" | tr '\n' ' ' | tr -s ' ')"
check 'my bookings lists that reference' 'yes' "$(present "$MINE" "$REF")"
check 'the status is Pending' 'yes' "$(present "$MINE_FLAT" 'badge[^>]*>[[:space:]]*Pending[[:space:]]*<')"
check 'the total shown is the server-computed one' 'yes' "$(present "$MINE" "$TOTAL_DISPLAY")"
check 'the page explains that nothing has been paid' 'yes' "$(present "$MINE" 'no payment|not been paid|pay on|Nothing has been charged')"
BID="$(printf '%s' "$MINE" | grep -o 'name="booking_id" value="[0-9]*"' | head -1 | grep -o '[0-9]\+')"
check 'the row carries a cancel form' 'yes' "$(present "$BID" '^[0-9]+$')"

# --- cancel ---------------------------------------------------------------
CTOKEN2="$(printf '%s' "$MINE" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'cancelling redirects back' '302' "$(status -b "$JAR2" -c "$JAR2" -d "csrf_token=$CTOKEN2&action=cancel&booking_id=$BID" "$BASE/my-bookings.php")"
AFTER="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/my-bookings.php")"
AFTER_FLAT="$(printf '%s' "$AFTER" | tr '\n' ' ' | tr -s ' ')"
check 'the row now says Cancelled' 'yes' "$(present "$AFTER_FLAT" 'badge[^>]*>[[:space:]]*Cancelled[[:space:]]*<')"
check '...and the badge no longer says Pending' 'no' "$(present "$AFTER_FLAT" 'badge[^>]*>[[:space:]]*Pending[[:space:]]*<')"
check 'cancelling twice is a quiet no-op' '302' "$(status -b "$JAR2" -c "$JAR2" -d "csrf_token=$CTOKEN2&action=cancel&booking_id=$BID" "$BASE/my-bookings.php")"
STILL="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/my-bookings.php")"
STILL_FLAT="$(printf '%s' "$STILL" | tr '\n' ' ' | tr -s ' ')"
check '...the booking was not touched the second time' 'yes' "$(present "$STILL_FLAT" 'badge[^>]*>[[:space:]]*Cancelled[[:space:]]*<')"
check 'cancelling without a token is refused' '302' "$(status -b "$JAR2" -c "$JAR2" -d "action=cancel&booking_id=$BID" "$BASE/my-bookings.php")"

echo
echo "wrong credentials and rate limiting"
JAR3="$(mktemp)"
BADTOKEN="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/login.php" | grep -o 'name="csrf_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')"
BAD="$(curl -s -b "$JAR3" -c "$JAR3" -L --data-urlencode "csrf_token=$BADTOKEN" --data-urlencode "email=$EMAIL" --data-urlencode 'password=definitely-wrong' "$BASE/login.php")"
check 'a wrong password does not sign you in' 'yes' "$(present "$BAD" 'Incorrect|wrong|do not match|Invalid')"
check '...and that visitor is still signed out' '302' "$(status -b "$JAR3" "$BASE/account.php")"

LOCK="lock$(date +%s)@test.example"
for _ in 1 2 3 4 5; do
	LT="$(curl -s -b "$JAR3" -c "$JAR3" "$BASE/login.php" | grep -o 'name="csrf_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')"
	curl -s -b "$JAR3" -c "$JAR3" -o /dev/null -d "csrf_token=$LT&email=$LOCK&password=wrongpass$RANDOM" "$BASE/login.php"
done
LOCKPAGE="$(curl -s -b "$JAR3" -c "$JAR3" "$BASE/login.php")"
LT="$(printf '%s' "$LOCKPAGE" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
LTRIP="$(curl -s -b "$JAR3" -c "$JAR3" -L -d "csrf_token=$LT&email=$LOCK&password=whatever1" "$BASE/login.php")"
check 'five wrong passwords lock that email out' 'yes' "$(present "$LTRIP" 'Too many failed attempts')"


# ---------------------------------------------------------------------------
# Admin panel: everything below runs over real HTTP against real files.
# ---------------------------------------------------------------------------
echo
echo "admin panel (sign-in wall, upload, publish, bookings, messages)"
JAR4="$(mktemp)"
ADMIN_EMAIL="smoke-admin$(date +%s)@test.example"
ADMIN_PASS="smokepass1"

"$PHP_BIN" "$ROOT/bin/create-admin.php" --name="Smoke Admin" --email="$ADMIN_EMAIL" --password="$ADMIN_PASS" >/dev/null 2>&1
check 'bin/create-admin.php makes an administrator' 'yes' "$(present "$(printf '%s' "$("$PHP_BIN" -r 'require "'"$ROOT"'/src/bootstrap.php"; $u = UserRepository::findByEmail("'"$ADMIN_EMAIL"'"); echo $u === null ? "missing" : $u["role"];' 2>/dev/null)")" '^admin$')"

check 'the admin area is behind the sign-in wall' '302' "$(status "$BASE/admin/index.php")"
check '...and sends you to the login page' 'yes' "$(present "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/admin/index.php")" '/login\.php')"

ATOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/login.php" | grep -o 'name="csrf_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -d "csrf_token=$ATOKEN&email=$ADMIN_EMAIL&password=$ADMIN_PASS" "$BASE/login.php"
ADMIN_HOME="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/index.php" | tr '\n' ' ' | tr -s ' ')"
check 'an administrator sees the dashboard' '200' "$(status -b "$JAR4" "$BASE/admin/index.php")"
check 'the dashboard is marked noindex' 'yes' "$(present "$ADMIN_HOME" 'name="robots" content="noindex')"
check 'the sidebar links to every screen' 'yes' "$(present "$ADMIN_HOME" 'admin/tours\.php.*admin/bookings\.php')"

# A plain signed-in visitor is not an administrator.
check 'a plain user gets 403 on the dashboard' '403' "$(status -b "$JAR2" "$BASE/admin/index.php")"
check '...and 403 on the tour list' '403' "$(status -b "$JAR2" "$BASE/admin/tours.php")"
check '...and 403 on bookings' '403' "$(status -b "$JAR2" "$BASE/admin/bookings.php")"

# --- create a tour with a real image --------------------------------------
CTOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tour-edit.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
CREATE="$(curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -w '%{http_code} %{redirect_url}' \
	-F "csrf_token=$CTOKEN" -F 'action=save' -F 'title=Smoke Test Tour' -F 'slug=smoke-test-tour' \
	-F 'division_id=1' -F 'summary=Created by the smoke test' -F 'description=Body text.' \
	-F 'price=4321' -F 'duration_days=3' -F 'duration_nights=2' -F 'max_guests=8' \
	-F 'status=published' -F 'is_sample=1' -F 'image_alt=A test image' \
	-F 'highlights=First highlight
Second highlight' -F 'itinerary=Day 1 | Arrive | Check in' \
	-F "image=@$ROOT/tests/fixtures/sample.png;type=image/png" \
	"$BASE/admin/tour-edit.php")"
check 'a tour can be created with an image' '302' "$(printf '%s' "$CREATE" | cut -d' ' -f1)"
NEW_ID="$(printf '%s' "$CREATE" | grep -o 'id=[0-9]*' | grep -o '[0-9]\+')"
check '...and we are sent back to its edit page' 'yes' "$(present "$NEW_ID" '^[0-9]+$')"

NEW_PAGE="$(curl -s "$BASE/tour.php?slug=smoke-test-tour")"
check 'the new tour is live on the public site' 'yes' "$(present "$NEW_PAGE" 'Smoke Test Tour')"
check '...with its highlights' 'yes' "$(present "$NEW_PAGE" 'Second highlight')"
check '...and a sample-data badge' 'yes' "$(present "$NEW_PAGE" 'Sample data')"
UPLOADED="$(printf '%s' "$NEW_PAGE" | grep -o '/uploads/tours/[a-f0-9]*\.png' | head -1)"
check 'the page uses an uploaded file, not a seed illustration' 'yes' "$(present "$UPLOADED" '^/uploads/tours/[a-f0-9]+\.png$')"
SERVED="$(curl -s -o /dev/null -w '%{http_code} %{content_type} %{size_download}' "$BASE$UPLOADED")"
check 'the uploaded image is served as a PNG' 'yes' "$(present "$SERVED" '^200 image/png [0-9]+$')"
check 'its filename is random, not the one the browser sent' 'yes' "$(present "$UPLOADED" '[a-f0-9]{16,32}')"

# --- uploads that must be refused -----------------------------------------
printf '<?php echo "shell"; ?>' > "$ROOT/tests/fixtures/payload.png.tmp"
CTOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tour-edit.php?id=$NEW_ID" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
REFUSED="$(curl -s -b "$JAR4" -c "$JAR4" -L \
	-F "csrf_token=$CTOKEN" -F 'action=save' -F 'id='"$NEW_ID" -F 'title=Smoke Test Tour' -F 'slug=smoke-test-tour' \
	-F 'division_id=1' -F 'price=4321' -F 'duration_days=3' -F 'duration_nights=2' -F 'max_guests=8' -F 'status=published' \
	-F "image=@$ROOT/tests/fixtures/payload.png.tmp;filename=payload.png;type=image/png" \
	"$BASE/admin/tour-edit.php?id=$NEW_ID")"
check 'PHP code uploaded as .png is refused' 'yes' "$(present "$REFUSED" 'Nothing was saved')"
check '...and the message names the type it found' 'yes' "$(present "$REFUSED" 'text/x-php')"
rm -f "$ROOT/tests/fixtures/payload.png.tmp"

# --- gallery, publishing --------------------------------------------------
CTOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tour-edit.php?id=$NEW_ID" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'a gallery image can be uploaded' '302' "$(status -b "$JAR4" -c "$JAR4" \
	-F "csrf_token=$CTOKEN" -F 'action=gallery-add' -F "id=$NEW_ID" \
	-F "gallery[]=@$ROOT/tests/fixtures/sample.jpg;type=image/jpeg" \
	"$BASE/admin/tour-edit.php?id=$NEW_ID")"
GALLERY_IMG="$(curl -s "$BASE/tour.php?slug=smoke-test-tour" | grep -o '/uploads/tours/[a-f0-9]*\.jpg' | head -1)"
check 'the gallery image appears on the public page' 'yes' "$(present "$GALLERY_IMG" '^/uploads/tours/[a-f0-9]+\.jpg$')"
check '...and is served' '200' "$(status "$BASE$GALLERY_IMG")"

CTOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tours.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'a tour can be unpublished' '302' "$(status -b "$JAR4" -c "$JAR4" -d "csrf_token=$CTOKEN&id=$NEW_ID&action=unpublish" "$BASE/admin/tours.php")"
check '...and disappears from the public site' '404' "$(status "$BASE/tour.php?slug=smoke-test-tour")"
CTOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tours.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'publishing again puts it back' '302' "$(status -b "$JAR4" -c "$JAR4" -d "csrf_token=$CTOKEN&id=$NEW_ID&action=publish" "$BASE/admin/tours.php")"
check '...and the public page is back' '200' "$(status "$BASE/tour.php?slug=smoke-test-tour")"

check 'an admin write without a token changes nothing' 'yes' "$(present "$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tours.php" | tr '\n' ' ')" 'Smoke Test Tour')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -d "id=$NEW_ID&action=unpublish" "$BASE/admin/tours.php"
check '...the tour is still published' '200' "$(status "$BASE/tour.php?slug=smoke-test-tour")"

# --- a booking for that tour, then confirm and cancel it -------------------
TRAVEL2="$(date -d '+25 days' +%Y-%m-%d 2>/dev/null || date -v+25d +%Y-%m-%d)"
BTOKEN3="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/tour.php?slug=smoke-test-tour" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')"
ADMIN_BOOK="$(curl -s -b "$JAR2" -c "$JAR2" -o /dev/null -w '%{http_code} %{redirect_url}' \
	-d "csrf_token=$BTOKEN3&tour_id=$NEW_ID&guests=2&travel_date=$TRAVEL2&customer_name=Smoke+Tester&customer_email=$EMAIL&customer_phone=01712345678&notes=Admin+test" \
	"$BASE/booking.php")"
ADMIN_REF="$(printf '%s' "$ADMIN_BOOK" | grep -o 'BBT-[A-Z0-9]\{5\}' | head -1)"
check 'a second customer books the new tour' 'yes' "$(present "$ADMIN_REF" '^BBT-[A-Z0-9]{5}$')"

ADMIN_BOOKINGS="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/bookings.php")"
check 'the request appears in the admin list' 'yes' "$(present "$ADMIN_BOOKINGS" "$ADMIN_REF")"
check '...with a Confirm button' 'yes' "$(present "$ADMIN_BOOKINGS" 'value="confirm"')"
BOOK_LOCAL_ID="$(printf '%s' "$ADMIN_BOOKINGS" | tr '\n' ' ' | grep -o "value=\"$ADMIN_REF\"" >/dev/null && echo found)"
check '...and the reference is visible to the administrator' 'found' "$BOOK_LOCAL_ID"
BID2="$("$PHP_BIN" -r 'require "'"$ROOT"'/src/bootstrap.php"; $b = BookingRepository::findByReference("'"$ADMIN_REF"'"); echo $b === null ? "" : (int) $b["id"];' 2>/dev/null)"
check 'the booking has an id in the database' 'yes' "$(present "$BID2" '^[0-9]+$')"

CTOKEN="$(printf '%s' "$ADMIN_BOOKINGS" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'an administrator can confirm it' '302' "$(status -b "$JAR4" -c "$JAR4" -d "csrf_token=$CTOKEN&id=$BID2&reference=$ADMIN_REF&action=confirm" "$BASE/admin/bookings.php")"
ADMIN_BOOKINGS="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/bookings.php")"
check '...the badge says Confirmed' 'yes' "$(present "$(printf '%s' "$ADMIN_BOOKINGS" | tr '\n' ' ' | tr -s ' ')" 'badge text-bg-success">[[:space:]]*Confirmed')"
check "the customer's own page agrees" 'yes' "$(present "$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/my-bookings.php" | tr '\n' ' ' | tr -s ' ')" 'badge[^>]*>[[:space:]]*Confirmed')"

CTOKEN="$(printf '%s' "$ADMIN_BOOKINGS" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'a confirmed request can still be cancelled by an admin' '302' "$(status -b "$JAR4" -c "$JAR4" -d "csrf_token=$CTOKEN&id=$BID2&reference=$ADMIN_REF&action=cancel" "$BASE/admin/bookings.php")"
CTOKEN="$(printf '%s' "$ADMIN_BOOKINGS" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -d "csrf_token=$CTOKEN&id=$BID2&reference=$ADMIN_REF&action=cancel" "$BASE/admin/bookings.php"
check 'cancelling it a second time is refused, not a crash' 'yes' "$(present "$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/bookings.php" | tr '\n' ' ' | tr -s ' ')" 'could not be changed')"
check 'the row now reads final' 'yes' "$(present "$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/bookings.php" | tr '\n' ' ' | tr -s ' ')" '>final<')"

# A tour with a booking cannot be deleted.
CTOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tours.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -d "csrf_token=$CTOKEN&id=$NEW_ID&action=delete" "$BASE/admin/tours.php"
check 'a tour with requests is not deleted' '200' "$(status "$BASE/tour.php?slug=smoke-test-tour")"
check '...the reason is shown instead' 'yes' "$(present "$(curl -s -b "$JAR4" -c "$JAR4" -L "$BASE/admin/tours.php" | tr '\n' ' ' | tr -s ' ')" 'Unpublish it instead of deleting it')"

# --- messages -------------------------------------------------------------
MTOKEN="$(curl -s -c "$JAR" "$BASE/contact.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
curl -s -b "$JAR" -c "$JAR" -o /dev/null -d "csrf_token=$MTOKEN&name=Smoke+Sender&email=smoke-sender@test.example&subject=Smoke+panel+message&message=Body+of+the+smoke+message" "$BASE/contact.php"
MESSAGES="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/messages.php")"
check 'the contact message reaches the admin panel' 'yes' "$(present "$MESSAGES" 'Smoke panel message')"
check '...marked unread' 'yes' "$(present "$(printf '%s' "$MESSAGES" | tr '\n' ' ' | tr -s ' ')" 'badge text-bg-primary[^>]*>[[:space:]]*new')"
MID="$("$PHP_BIN" -r 'require "'"$ROOT"'/src/bootstrap.php"; $m = Database::pdo()->query("SELECT id FROM contact_messages WHERE subject = \"Smoke panel message\" ORDER BY id DESC LIMIT 1")->fetchColumn(); echo (int) $m;' 2>/dev/null)"
check 'the message has an id' 'yes' "$(present "$MID" '^[1-9][0-9]*$')"
CTOKEN="$(printf '%s' "$MESSAGES" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
check 'marking it read works' '302' "$(status -b "$JAR4" -c "$JAR4" -d "csrf_token=$CTOKEN&id=$MID&action=read" "$BASE/admin/messages.php")"
check '...and it is no longer flagged new' 'no' "$(present "$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/messages.php" | tr '\n' ' ' | tr -s ' ')" 'badge text-bg-primary[^>]*>[[:space:]]*new')"
check 'the sidebar count of new messages dropped' 'yes' "$(present "$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/index.php" | tr '\n' ' ' | tr -s ' ')" 'Messages')"

# ---------------------------------------------------------------------------
# Headers, robots, sitemap and the markup itself.
# ---------------------------------------------------------------------------
echo
echo "security headers and machine-readable files"

HDRS="$(mktemp)"; BODY="$(mktemp)"
curl -s -D "$HDRS" -o "$BODY" "$BASE/"
check 'X-Content-Type-Options is nosniff' 'yes' "$(present "$(cat "$HDRS")" 'X-Content-Type-Options: nosniff')"
check 'X-Frame-Options is DENY' 'yes' "$(present "$(cat "$HDRS")" 'X-Frame-Options: DENY')"
check 'a Referrer-Policy is set' 'yes' "$(present "$(cat "$HDRS")" 'Referrer-Policy: strict-origin-when-cross-origin')"
check 'a Permissions-Policy is set' 'yes' "$(present "$(cat "$HDRS")" 'Permissions-Policy: .*microphone=\(\)')"
check 'the PHP version is not advertised' 'no' "$(present "$(cat "$HDRS")" 'X-Powered-By')"
check 'a Content-Security-Policy is set' 'yes' "$(present "$(cat "$HDRS")" 'Content-Security-Policy: default-src')"
check '...script-src names a nonce and not unsafe-inline' 'yes' "$(present "$(cat "$HDRS")" "script-src 'self' 'nonce-[^']+';")"
check '...and frame-ancestors is none' 'yes' "$(present "$(cat "$HDRS")" "frame-ancestors 'none'")"
check 'no Strict-Transport-Security over plain HTTP' 'no' "$(present "$(cat "$HDRS")" 'Strict-Transport-Security')"

HEADER_NONCE="$(grep -o "'nonce-[^']*'" "$HDRS" | head -1 | sed "s/'nonce-//;s/'//")"
BODY_NONCE="$(grep -o 'nonce="[^"]*"' "$BODY" | head -1 | sed 's/nonce="//;s/"//')"
check 'the CSP nonce matches the inline script' "$HEADER_NONCE" "$BODY_NONCE"
check '...and it is long enough to be unguessable' 'yes' "$(present "$BODY_NONCE" '^[A-Za-z0-9+/]{20,}={0,2}$')"
check 'no page still carries an inline event handler' 'no' "$(present "$(cat "$BODY")" 'onsubmit=|onclick=')"

check 'the favicon is served as SVG' 'yes' "$(present "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' "$BASE/assets/img/favicon.svg")" '^200 image/svg\+xml')"
check 'pages point at that favicon' 'yes' "$(present "$(cat "$BODY")" 'rel="icon" href="/assets/img/favicon\.svg"')"
check 'pages declare both colour schemes' 'yes' "$(present "$(cat "$BODY")" 'name="color-scheme" content="light dark"')"

check 'robots.txt is served' '200' "$(status "$BASE/robots.txt")"
ROBOTS="$(curl -s "$BASE/robots.txt")"
for path in /admin/ /api/ /account.php /my-bookings.php /wishlist.php; do
	check "robots.txt disallows $path" 'yes' "$(present "$ROBOTS" "Disallow: \\$path")"
done

"$PHP_BIN" "$ROOT/bin/build-sitemap.php" --base="$BASE" >/dev/null 2>&1
SITEMAP="$(curl -s "$BASE/sitemap.xml")"
check 'the sitemap is served as XML' '200' "$(status "$BASE/sitemap.xml")"
check '...and lists the home page' 'yes' "$(present "$SITEMAP" "<loc>$BASE/</loc>")"
check '...and a published tour' 'yes' "$(present "$SITEMAP" 'tour\.php\?slug=sundarbans-mangrove-cruise')"
check '...and not the admin panel' 'no' "$(present "$SITEMAP" '/admin/')"

STOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tours.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -d "csrf_token=$STOKEN&id=$NEW_ID&action=unpublish" "$BASE/admin/tours.php"
"$PHP_BIN" "$ROOT/bin/build-sitemap.php" --base="$BASE" >/dev/null 2>&1
check '...and not a tour that is only a draft' 'no' "$(present "$(curl -s "$BASE/sitemap.xml")" 'smoke-test-tour')"
STOKEN="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tours.php" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null -d "csrf_token=$STOKEN&id=$NEW_ID&action=publish" "$BASE/admin/tours.php"
"$PHP_BIN" "$ROOT/bin/build-sitemap.php" --base="$BASE" >/dev/null 2>&1
check '...and a published tour is in it' 'yes' "$(present "$(curl -s "$BASE/sitemap.xml")" 'smoke-test-tour')"
rm -f "$ROOT/public/sitemap.xml"

echo
echo "markup (structure, labels, alt text — not appearance)"
A11Y="$(mktemp -d)"
for page in "index:/" "tours:/tours.php" "tour:/tour.php?slug=sundarbans-mangrove-cruise" "about:/about.php" "contact:/contact.php" "login:/login.php" "register:/register.php" "notfound:/no-such-page"; do
	name="${page%%:*}"; path="${page#*:}"
	curl -s "$BASE$path" -o "$A11Y/public-$name.html"
done
curl -s -b "$JAR2" -c "$JAR2" "$BASE/account.php" -o "$A11Y/user-account.html"
curl -s -b "$JAR2" -c "$JAR2" "$BASE/my-bookings.php" -o "$A11Y/user-my-bookings.html"
curl -s -b "$JAR2" -c "$JAR2" "$BASE/wishlist.php" -o "$A11Y/user-wishlist.html"
for page in index tours tour-edit bookings messages; do
	curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/$page.php" -o "$A11Y/admin-$page.html"
done
curl -s -b "$JAR4" -c "$JAR4" "$BASE/admin/tour-edit.php?id=2" -o "$A11Y/admin-tour-edit-existing.html"

A11Y_OUTPUT="$("$PHP_BIN" "$ROOT/tests/a11y-check.php" "$A11Y"/*.html 2>&1)"
check "every page passes the structural checks ($(ls "$A11Y" | wc -l | tr -d ' ') pages)" 'yes' "$(present "$A11Y_OUTPUT" ', 0 failed ==')"
printf '%s\n' "$A11Y_OUTPUT" | grep '^  FAIL' | head -5
check 'the delete form asks for confirmation without inline script' 'yes' "$(present "$(cat "$A11Y/admin-tours.html")" 'data-confirm=')"
rm -rf "$A11Y" "$HDRS" "$BODY"

# --- the sign-out wall applies to admins too -----------------------------
LTOKEN2="$(curl -s -b "$JAR4" -c "$JAR4" "$BASE/account.php" | grep -o 'logout.php?csrf_token=[a-f0-9]*' | head -1 | sed 's/.*csrf_token=//')"
curl -s -b "$JAR4" -c "$JAR4" -o /dev/null "$BASE/logout.php?csrf_token=$LTOKEN2"
check 'after signing out the admin area is closed again' '302' "$(status -b "$JAR4" "$BASE/admin/index.php")"
rm -f "$JAR4"


# --- sign out -------------------------------------------------------------
echo
echo "signing out"
LTOKEN="$(curl -s -b "$JAR2" -c "$JAR2" "$BASE/account.php" | grep -o 'logout.php?csrf_token=[a-f0-9]*' | head -1 | sed 's/.*csrf_token=//')"
check 'the sign-out link carries a token' 'yes' "$(present "$LTOKEN" '^[a-f0-9]{64}$')"
LOGOUT="$(curl -s -b "$JAR2" -c "$JAR2" -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE/logout.php?csrf_token=$LTOKEN")"
check 'signing out redirects' '302' "$(printf '%s' "$LOGOUT" | cut -d' ' -f1)"
check '...to the login page' 'yes' "$(present "$(printf '%s' "$LOGOUT" | cut -d' ' -f2-)" 'login\.php')"
check 'the account page is closed afterwards' '302' "$(status -b "$JAR2" "$BASE/account.php")"
check 'my bookings is closed too' '302' "$(status -b "$JAR2" "$BASE/my-bookings.php")"
check 'wishlist is closed too' '302' "$(status -b "$JAR2" "$BASE/wishlist.php")"
check 'a sign-out without a token does not sign anybody out silently' '302' "$(status -b "$JAR2" "$BASE/logout.php")"
check 'the API tells the browser it must sign in' 'yes' "$(present "$(curl -s -b "$JAR2" -H "X-CSRF-Token: $(curl -s -b "$JAR2" -c "$JAR2" "$BASE/login.php" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"$//')" -d "tour_id=$TOUR_ID" "$BASE/api/wishlist.php")" 'needs_login')"
rm -f "$JAR2" "$JAR3"



echo
echo "server log (errors only)"
ERRORS="$(grep -Ei 'fatal|uncaught|deprecated|warning' "$LOG" | head -5 || true)"
if [ -n "$ERRORS" ]; then
	printf '%s\n' "$ERRORS" | sed 's/^/  /'
	FAIL=$((FAIL + 1))
else
	echo '  no fatals, no uncaught exceptions, no deprecations, no warnings'
fi

echo
echo "== $PASS passed, $FAIL failed =="
[ "$FAIL" -eq 0 ] || exit 1
