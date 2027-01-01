#!/bin/bash
# Serve the site of browser_site.sh and run a command against it, with the values of site.env in its environment.
#
# Usage: bash plugin/tools/ci/browser_run.sh <working directory of the command> <command> [arguments]
# The server is started and stopped here, bound to 127.0.0.1: a process of an earlier step may be gone, and localhost
# may resolve to ::1, where the server does not listen. Its log is moodle-server.log. Returns the command's exit code.
set -u
dir=$1; shift
url=${WWWROOT:-http://127.0.0.1:8000}
[[ -s site.env ]] || { echo "FAIL site.env is missing, browser_site.sh did not finish"; exit 1; }
while IFS='=' read -r name value; do export "$name=$value"; done < site.env
status() { curl -s -o /dev/null -w '%{http_code}' --noproxy 127.0.0.1 --max-time 60 "$url/login/index.php" || true; }
# Another server on this address would answer for a site that is not the one of site.env.
if [[ $(status) != 000 ]]; then echo "FAIL something else already answers on $url"; exit 1; fi
# Several workers, so that a page and its requests do not wait for each other (Linux only, PHP ignores it on Windows).
PHP_CLI_SERVER_WORKERS=4 php -d max_input_vars=5000 -S "${url#http://}" -t "$SITE_WEB" > moodle-server.log 2>&1 &
server=$!
# The workers are children that outlive the server (Linux); Git Bash has no pkill and PHP no workers there.
stop() {
    command -v pkill > /dev/null 2>&1 && pkill -P "$server"
    kill "$server" 2> /dev/null
    wait "$server" 2> /dev/null
}
trap stop EXIT
code=000
for _ in $(seq 1 40); do
    code=$(status)
    [[ $code == 200 ]] && break
    sleep 3
done
if [[ $code != 200 ]]; then
    echo "FAIL the test server did not come up (last HTTP status: $code)"
    tail -50 moodle-server.log
    exit 1
fi
(cd "$dir" && "$@")
