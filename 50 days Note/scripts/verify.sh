#!/usr/bin/env bash
#
# Verify what can be verified without a browser.
#
#   bash scripts/verify.sh                 # everything that needs no WordPress
#   bash scripts/verify.sh --static        # same thing, explicit
#   bash scripts/verify.sh --require-tools # fail if php/npx/phpcs are missing
#   bash scripts/verify.sh --runtime       # run the project test matrices
#
# --runtime needs a WordPress site that already has the project's plugin and
# theme active and its demo content imported:
#
#   WP_BASE=http://127.0.0.1:8899 WP_USER=admin WP_PASS=... \
#     bash scripts/verify.sh --runtime --project 07
#
# Exit status: 0 when everything that ran passed, 1 otherwise. Checks that were
# skipped because a tool is missing are counted and printed, never silently
# ignored.

set -u

cd "$(dirname "$0")/.." || exit 1

PHP_BIN="${PHP_BIN:-php}"
PYTHON="${PYTHON:-python3}"
mode="static"
require_tools=0
only_project=""

for arg in "$@"; do
	case "$arg" in
		--static) mode="static" ;;
		--runtime) mode="runtime" ;;
		--require-tools) require_tools=1 ;;
		--project) ;;
		--project=*) only_project="${arg#*=}" ;;
		*) ;;
	esac
done

# --project 07 also arrives as two arguments.
prev=""
for arg in "$@"; do
	if [ "$prev" = "--project" ]; then only_project="$arg"; fi
	prev="$arg"
done

pass=0
fail=0
skip=0

ok() { pass=$((pass + 1)); printf '  \033[32mok\033[0m   %s\n' "$1"; }
no() { fail=$((fail + 1)); printf '  \033[31mFAIL\033[0m %s\n' "$1"; }
skipped() { skip=$((skip + 1)); printf '  \033[33mskip\033[0m %s\n' "$1"; }
head1() { printf '\n\033[1m%s\033[0m\n' "$1"; }

have() { command -v "$1" >/dev/null 2>&1; }

# --------------------------------------------------------------------------
run_static() {
	head1 "Day folders (50 days of exercises)"
	if out=$("$PYTHON" tools/build-pages.py --check 2>&1); then
		ok "$(echo "$out" | tail -1)"
	else
		no "tools/build-pages.py --check"
		echo "$out" | sed 's/^/       /'
	fi

	head1 "Blueprints (WordPress Playground)"
	if out=$("$PYTHON" tools/make-blueprints.py --check 2>&1); then
		ok "$(echo "$out" | tail -1)"
	else
		no "tools/make-blueprints.py --check"
		echo "$out" | sed 's/^/       /'
	fi

	if out=$("$PYTHON" tools/check-repo.py 2>&1); then
		# check-repo.py prints one line per project, WXR, .pot and config file.
		echo "$out" | sed 's/^/  /'
		ok "structure, WXR, .pot, text domains, JSON and YAML — $(echo "$out" | tail -1)"
	else
		echo "$out" | sed 's/^/  /'
		no "tools/check-repo.py reported problems"
	fi

	head1 "PHP syntax"
	if have "$PHP_BIN"; then
		count=0
		bad=0
		while IFS= read -r file; do
			count=$((count + 1))
			if ! "$PHP_BIN" -l "$file" >/dev/null 2>&1; then
				no "php -l $file"
				bad=$((bad + 1))
			fi
		done <<-EOF
			$(git ls-files -co --exclude-standard '*.php' 2>/dev/null || find projects -name '*.php')
		EOF
		if [ "$bad" -eq 0 ]; then ok "$count PHP files lint clean"; fi
	else
		skipped "php is not on PATH (set PHP_BIN=/path/to/php)"
		[ "$require_tools" -eq 1 ] && no "php is required but missing"
	fi

	head1 "Coding standard"
	if [ -x vendor/bin/phpcs ] && have "$PHP_BIN"; then
		if "$PHP_BIN" vendor/bin/phpcs --standard=phpcs.xml.dist -q --parallel=1 >/dev/null 2>&1; then
			ok "phpcs (WordPress-Extra) reports nothing"
		else
			no "phpcs found violations — run vendor/bin/phpcs --standard=phpcs.xml.dist"
		fi
	elif [ ! -x vendor/bin/phpcs ]; then
		skipped "phpcs not installed (composer install)"
		[ "$require_tools" -eq 1 ] && no "phpcs is required but missing"
	else
		skipped "phpcs is installed but php is not available to run it"
		[ "$require_tools" -eq 1 ] && no "php is required but missing"
	fi

	head1 "HTML validity"
	if [ -x node_modules/.bin/html-validate ]; then
		if node_modules/.bin/html-validate "day-*/**/*.html" >/tmp/verify-html.log 2>&1; then
			ok "$(ls day-*/*.html | wc -l | tr -d ' ') day pages validate"
		else
			no "html-validate reported problems:"
			tail -20 /tmp/verify-html.log | sed 's/^/       /'
		fi
	else
		skipped "html-validate not installed (npm install)"
		[ "$require_tools" -eq 1 ] && no "html-validate is required but missing"
	fi
}

# --------------------------------------------------------------------------
run_runtime() {
	head1 "Runtime matrices"
	if [ -z "${WP_PASS:-}" ]; then
		echo "  WP_PASS is not set."
		echo "  Point this at a WordPress install with the project's plugin and theme"
		echo "  active and its demo content imported, then run:"
		echo
		echo "    WP_BASE=http://127.0.0.1:8899 WP_USER=admin WP_PASS=... \\"
		echo "      bash scripts/verify.sh --runtime --project 07"
		echo
		echo "  docker compose up -d --build brings up WordPress + MySQL and prints"
		echo "  the next step. See docs/how-to-run.md."
		skip=$((skip + 1))
		return
	fi

	for matrix in projects/*/tests/matrix*.py; do
		project=$(echo "$matrix" | cut -d/ -f2)
		if [ -n "$only_project" ] && [ "${project%%-*}" != "$only_project" ]; then
			continue
		fi
		printf '  running %s ... ' "$matrix"
		if out=$(WP_USER="${WP_USER:-admin}" WP_PASS="$WP_PASS" "$PYTHON" "$matrix" 2>&1); then
			summary=$(echo "$out" | grep -Ei 'TOTAL|assertions passed' | tail -1)
			ok "${matrix#projects/} — ${summary:-passed}"
		else
			no "${matrix#projects/}"
			echo "$out" | grep -E '^FAIL|^  -' | head -12 | sed 's/^/       /'
		fi
	done
}

if [ "$mode" = "runtime" ]; then
	run_runtime
else
	run_static
fi

printf '\n\033[1m%d passed, %d failed, %d skipped\033[0m\n' "$pass" "$fail" "$skip"
[ "$fail" -eq 0 ] || exit 1
exit 0
