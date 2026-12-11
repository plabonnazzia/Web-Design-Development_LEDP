#!/bin/sh
# Entry point for the `cli` service: installs WordPress if it is not installed
# yet, then links the seven themes and seven plugins from the mounted repo.
#
# Usage:  docker compose run --rm cli setup
#         docker compose run --rm cli seed 07     # activate + import demo content
set -eu

WP_URL="${WP_URL:-http://localhost:8080}"
WP_TITLE="${WP_TITLE:-Web Design Course}"
WP_ADMIN_USER="${WP_ADMIN_USER:-admin}"
WP_ADMIN_PASS="${WP_ADMIN_PASS:-demo1234}"
WP_ADMIN_EMAIL="${WP_ADMIN_EMAIL:-admin@example.test}"

wait_for_wp() {
	i=0
	until wp core is-installed --allow-root >/dev/null 2>&1 || [ "$i" -ge 40 ]; do
		i=$((i + 1))
		sleep 2
		# The first run has no database tables at all, so is-installed fails; try
		# an install instead and let it report if the database is not ready.
		wp core install --url="$WP_URL" --title="$WP_TITLE" --admin_user="$WP_ADMIN_USER" \
			--admin_password="$WP_ADMIN_PASS" --admin_email="$WP_ADMIN_EMAIL" --skip-email --allow-root >/dev/null 2>&1 || true
	done
	wp core is-installed --allow-root
}

link_assets() {
	for dir in /course/projects/*/theme/*/ ; do
		slug=$(basename "$dir")
		ln -sfn "$dir" "/var/www/html/wp-content/themes/$slug"
		echo "theme  $slug"
	done
	for dir in /course/projects/*/plugin/*/ ; do
		slug=$(basename "$dir")
		ln -sfn "$dir" "/var/www/html/wp-content/plugins/$slug"
		echo "plugin $slug"
	done
}

case "${1:-setup}" in
	setup)
		wait_for_wp
		link_assets
		wp rewrite structure '/%postname%/' --hard --allow-root
		wp option update timezone_string Asia/Dhaka --allow-root
		wp plugin list --allow-root --fields=name,status
		echo
		echo "Ready: $WP_URL/wp-admin  ($WP_ADMIN_USER / $WP_ADMIN_PASS)"
		;;
	seed)
		# seed 07 -> activate project 07's plugin and theme, import its demo content
		project="${2:?usage: seed NN}"
		dir=$(ls -d /course/projects/"$project"-* 2>/dev/null | head -1)
		[ -n "$dir" ] || { echo "no project $project"; exit 1; }
		plugin=$(basename "$(ls -d "$dir"/plugin/*/)")
		theme=$(basename "$(ls -d "$dir"/theme/*/)")
		wxr=$(ls "$dir"/demo-content/*.xml | head -1)
		wp plugin activate "$plugin" --allow-root
		wp theme activate "$theme" --allow-root
		wp import "$wxr" --authors=create --allow-root
		page=$(wp post list --post_type=page --name=home --field=ID --allow-root | head -1)
		if [ -n "$page" ]; then
			wp option update show_on_front page --allow-root
			wp option update page_on_front "$page" --allow-root
		fi
		wp rewrite flush --hard --allow-root
		echo "seeded $project ($plugin + $theme)"
		;;
	*)
		exec "$@"
		;;
esac
