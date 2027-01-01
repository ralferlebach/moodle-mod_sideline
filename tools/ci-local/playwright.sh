#!/bin/bash
# The workflow .github/workflows/playwright.yml locally (docs/environment-setup.md, section 4), with the same scripts:
# a fresh Moodle with the plugin and a seeded course (tools/ci/browser_site.sh), served on 127.0.0.1:8000
# (tools/ci/browser_run.sh), the browser journeys, and the evaluation (tools/ci/browser_check.js).
#
# Usage: tools/ci-local/playwright.sh <MOODLE_BRANCH> [repeat-group]
#        tools/ci-local/playwright.sh push            the cells of a push to main, one after another
#   repeat-group:  afterwards the group journey this many times in a row on one course (default 0).
#   SRC=<dir>      code base (default: this working copy; for the release check a checkout.sh tree).
#   MOODLE_REPO=github  clone the branch head from GitHub instead of the local tree.
# Results: $CI_WORK/pw-<branch>/; exit code 1 if any run failed.
set -u
SRC=${SRC:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}
CI_WORK=${CI_WORK:-/home/claude/ci}
if [[ $1 == push ]]; then cells=$(bash "$SRC/tools/ci/playwright_matrix.sh" push)
else cells=$(bash "$SRC/tools/ci/playwright_matrix.sh" workflow_dispatch "$1"); fi || exit 1
REPEAT=${2:-0}
rc=0
while read -r branch php web; do
    short=${branch//[!0-9]/}
    W=$CI_WORK/pw-$short
    repo=https://github.com/moodle/moodle.git
    local_tree=/home/claude/moodle$([[ $short == 503 ]] || echo "$short")
    [[ ${MOODLE_REPO:-} != github && -d $local_tree/.git ]] && repo=file://$local_tree
    bin=/tmp/claude-0/phpbin-$php
    mkdir -p "$bin" && ln -sfn "/usr/bin/php$php" "$bin/php"
    rm -rf "$W" && mkdir -p "$W/plugin" && cd "$W" || exit 1
    (cd "$SRC" && tar --exclude=node_modules --exclude=test-results --exclude=playwright-report -cf - .) | tar -xf - -C plugin
    PGPASSWORD=moodle psql -h 127.0.0.1 -U moodle -d postgres -qc "DROP DATABASE IF EXISTS pw_$short" \
        -c "CREATE DATABASE pw_$short ENCODING 'UTF8'" 2> /dev/null || exit 1
    PATH=$bin:$PATH DBNAME=pw_$short MOODLE_REPO=$repo bash plugin/tools/ci/browser_site.sh "$branch" "$web" > site.log 2>&1 \
        || { tail -20 site.log; rc=1; continue; }
    (cd plugin/tests/playwright && npm ci --silent > /dev/null 2>&1) || { echo "npm ci failed"; exit 1; }
    PATH=$bin:$PATH CI=1 bash plugin/tools/ci/browser_run.sh plugin/tests/playwright npx playwright test > run.log 2>&1
    run=$?
    (set -a; . <(sed "s/=\(.*\)/='\1'/" site.env); set +a
        node plugin/tools/ci/browser_check.js plugin/tests/playwright/results.json \
            sideline.spec.js=6 a11y.spec.js=4 screenreader.spec.js=5) > check.log 2>&1
    check=$?
    echo "$branch PHP $php: playwright rc=$run, check rc=$check, $(head -1 check.log)"
    [[ $run -eq 0 && $check -eq 0 ]] || rc=1
    if [[ $REPEAT -gt 0 ]]; then
        PATH=$bin:$PATH CI=1 bash plugin/tools/ci/browser_run.sh plugin/tests/playwright \
            npx playwright test -g "group member" --repeat-each="$REPEAT" > group-repeat.log 2>&1 || rc=1
        echo "$branch group journey x$REPEAT: $(grep -E '^ +[0-9]+ (passed|failed)' group-repeat.log | tr -s ' ' | tr '\n' ' ')"
    fi
done < <(printf '%s' "$cells" | python3 -c 'import json, sys
for c in json.load(sys.stdin)["include"]:
    print(c["moodle"], c["php"], c["web"])')
exit $rc
