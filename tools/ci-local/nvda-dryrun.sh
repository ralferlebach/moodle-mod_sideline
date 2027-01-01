#!/bin/bash
# Try out the NVDA suite (tests/nvda, #25) on Linux: the same site scripts as a11y-nvda.yml, the real Google Chrome and
# Mozilla Firefox, and a stand-in for the screen reader (tests/nvda/dryrun.js). It shows that the key sequences, the
# selectors and the expectations fit the panel. It is NO evidence for NVDA: tools/ci/browser_check.js --nvda rejects it.
#
# Usage: tools/ci-local/nvda-dryrun.sh <Moodle branch> [chrome|firefox ...]   (default: both)
#   SRC=<dir>  code base (default: this working copy). Needs Node 24, Xvfb, PostgreSQL as in docs/environment-setup.md.
# Firefox must be at /snap/bin/firefox, where Playwright looks for the channel "moz-firefox" on Linux.
set -u
branch=$1; shift
[[ $# -gt 0 ]] || set -- chrome firefox
SRC=${SRC:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}
short=${branch//[!0-9]/}
W=${CI_WORK:-/home/claude/ci}/nvda-dryrun-$short
web=moodle; [[ $short -ge 501 ]] && web=moodle/public
export WWWROOT=http://127.0.0.1:8010 DBNAME=nvda_$short SL_NVDA_DRYRUN=1 PATH=${NODE24:-/opt/node24}/bin:$PATH
rc=0
rm -rf "$W" && mkdir -p "$W/plugin" && cd "$W" || exit 1
(cd "$SRC" && tar --exclude=node_modules -cf - .) | tar -xf - -C plugin
(cd plugin/tests/nvda && npm ci --no-audit --no-fund > "$W/npm.log" 2>&1) || { echo "npm ci failed"; exit 1; }
for browser in "$@"; do
    # A fresh site for every browser, as in the workflow.
    rm -rf moodle moodledata site.env
    export PGPASSWORD=moodle
    psql -h 127.0.0.1 -U moodle -d postgres -qc "DROP DATABASE IF EXISTS $DBNAME" -c "CREATE DATABASE $DBNAME ENCODING 'UTF8'" 2> /dev/null
    bash plugin/tools/ci/browser_site.sh "$branch" "$web" > "site-$browser.log" 2>&1 || { tail -20 "site-$browser.log"; exit 1; }
    xvfb-run -a bash plugin/tools/ci/browser_run.sh plugin/tests/nvda npx playwright test --project="$browser" > "run-$browser.log" 2>&1
    code=$?
    echo "$short $browser dry run exit=$code: $(grep -E '^ +[0-9]+ (passed|failed|did not run)' "run-$browser.log" | tr -s ' ' | tr '\n' ' ')"
    [[ $code -eq 0 ]] || rc=1
    mkdir -p "transcripts-$browser" && cp plugin/tests/nvda/transcripts/"$browser"-* "transcripts-$browser/"
    cp plugin/tests/nvda/results.json "results-$browser.json"
done
exit $rc
