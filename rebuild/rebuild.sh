#!/usr/bin/env bash
# Builds the whole website on this computer from this repository alone.
# Needs: Docker (docker.com). Run:  bash rebuild/rebuild.sh
# Start again from nothing:         bash rebuild/rebuild.sh --fresh
set -euo pipefail
cd "$(dirname "$0")"
THEME=179a477a-813d-4255-8c88-1838549fff48
export PORT="${PORT:-8095}"
SITE="http://localhost:$PORT"
docker info >/dev/null 2>&1 || { echo "Docker is not running. Open Docker Desktop, wait until it says running, then try again."; exit 1; }
[ "${1:-}" = "--fresh" ] && docker compose --profile tools down -v
# Passwords for this test copy only. Kept in rebuild/.env, which is never committed.
[ -f .env ] || printf 'DB_PASSWORD=%s\nADMIN_PASSWORD=%s\n' "$(openssl rand -hex 16)" "$(openssl rand -hex 10)" > .env
set -a; . ./.env; set +a
wp() { docker compose --profile tools --progress quiet run --rm -T cli wp "$@"; }

echo "1/6  Starting the database and web server"
docker compose up -d --wait db web
for _ in $(seq 60); do docker compose exec -T web test -f wp-config.php && break; sleep 1; done
docker compose exec -T web chown -R www-data:www-data /var/www/html/wp-content

echo "2/6  Installing WordPress"
wp core is-installed 2>/dev/null || wp core install --url="$SITE" --title="ABFlicks" --admin_user=owner --admin_password="$ADMIN_PASSWORD" --admin_email=owner@example.com --skip-email

echo "3/6  Copying the theme and plugins"
docker compose --profile tools run --rm -T --entrypoint sh cli -c "
  cp -R /repo/website/plugins/. wp-content/plugins/ &&
  mkdir -p wp-content/themes && cp -R /repo/website/theme/. wp-content/themes/"

echo "4/6  Settings, theme and plugins"
wp option update timezone_string Asia/Kolkata
wp option update blog_public 0
wp rewrite structure '/%year%/%monthnum%/%day%/%postname%/' >/dev/null
wp theme activate "$THEME"
# The demo hall needs the booking plugin first. The critic bridge is off on the live site too.
wp plugin activate tfbz-film-universe tfbz-catalog-foundation tfbz-reporting-records tfbz-central-catalog
rest=$(ls ../website/plugins | grep -vE '^(tfbz-critic-bridge|abflicks-home|README.md)$')
# shellcheck disable=SC2086
wp plugin activate $rest abflicks-home | grep -v "already active" || echo "   ! Some plugins did not start; see docs/13-DEBUGGING.md"

echo "5/6  Filling the site with the saved films, people, reviews, stories and pages"
wp eval-file /repo/rebuild/import-site.php /repo/website "$SITE"

echo "6/6  Finishing"
wp rewrite flush >/dev/null
wp cache flush >/dev/null
echo
echo "Ready:  $SITE"
echo "Admin:  $SITE/wp-admin   name: owner   password: in rebuild/.env"
echo "Check:  bash rebuild/check.sh"
