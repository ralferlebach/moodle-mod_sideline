#!/bin/bash
# A fresh Moodle with this plugin and the seeded course for the browser suites (#25, #39): the same steps on the Linux
# runner (playwright.yml), on the Windows runner in Git Bash (a11y-nvda.yml) and locally (tools/ci-local/nvda-dryrun.sh).
#
# Usage: bash plugin/tools/ci/browser_site.sh <Moodle branch> <web directory: moodle or moodle/public>
# Run it next to the checkout "plugin"; it creates "moodle", "moodledata" and "site.env" there.
#   DBHOST, DBPORT, DBNAME, DBUSER, DBPASS  an empty PostgreSQL database (default: moodle on 127.0.0.1:5432)
#   WWWROOT                                 default http://127.0.0.1:8000, reachable from this machine only
#   MOODLE_REPO                             default https://github.com/moodle/moodle.git
# site.env: the seed's values, the Moodle commit and release, one NAME=value per line. Synthetic accounts only.
set -euo pipefail
branch=$1; web=$2
root=$PWD
# PHP on Windows needs a Windows path (C:/...), Git Bash has /c/....
command -v cygpath > /dev/null 2>&1 && root=$(cygpath -m "$root")

git clone --quiet --depth 1 --branch "$branch" "${MOODLE_REPO:-https://github.com/moodle/moodle.git}" moodle
[[ -f $web/version.php ]] || { echo "FAIL $branch has no web root $web"; exit 1; }
mkdir -p "$web/mod/sideline"
(cd plugin && tar --exclude=.git --exclude=node_modules -cf - .) | tar -xf - -C "$web/mod/sideline"
(cd moodle && composer install --no-dev --no-interaction --quiet)
mkdir -p moodledata
# admin/cli stays in the Moodle root in every layout, also when the web root is public/.
php moodle/admin/cli/install.php --non-interactive --agree-license \
    --dbtype=pgsql --dbhost="${DBHOST:-127.0.0.1}" --dbport="${DBPORT:-5432}" --dbname="${DBNAME:-moodle}" \
    --dbuser="${DBUSER:-moodle}" --dbpass="${DBPASS:-moodle}" \
    --wwwroot="${WWWROOT:-http://127.0.0.1:8000}" --dataroot="$root/moodledata" \
    --fullname="Sideline browser" --shortname="browser" --adminpass="Admin!23" --adminemail=ci@example.invalid
php "$web/mod/sideline/tests/playwright/seed.php" | tr -d '\r' \
    | sed -n "s/^export \(SL_[A-Z0-9_]*\)='\(.*\)'$/\1=\2/p" > site.env
[[ $(grep -c '^SL_' site.env) -ge 15 ]] || { echo "FAIL the seed printed no usable values"; cat site.env; exit 1; }
{
    echo "SITE_WEB=$web"
    echo "SITE_MOODLE_BRANCH=$branch"
    echo "SITE_MOODLE_SHA=$(git -C moodle rev-parse HEAD)"
    echo "SITE_MOODLE_RELEASE=$(sed -n "s/^\$release *= *'\([^']*\)'.*/\1/p" "$web/version.php")"
    echo "SITE_PLUGIN_SHA=$(git -C plugin rev-parse HEAD 2>/dev/null || echo unknown)"
    echo "SITE_PLUGIN_VERSION=$(sed -n "s/^\$plugin->version *= *\([0-9]*\).*/\1/p" plugin/version.php)"
    echo "SITE_PHP=$(php -r 'echo PHP_VERSION;')"
} >> site.env
grep '^SITE_' site.env
