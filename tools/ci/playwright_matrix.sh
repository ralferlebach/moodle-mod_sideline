#!/bin/bash
# The cells of the workflow "Browser journeys (Playwright)" (#39), as JSON for strategy.matrix.
#
# Usage: bash tools/ci/playwright_matrix.sh <event name> [Moodle branch chosen by hand]
#   push               both ends of the supported range: Moodle 4.5 (AMD panel) and 5.3 (React panel). A push has no
#                      inputs, so nothing here may depend on them.
#   workflow_dispatch  the one branch chosen by hand; without a known branch this fails instead of testing nothing.
#        bash tools/ci/playwright_matrix.sh --self-test
set -u
cell() {
    case $1 in
        MOODLE_405_STABLE) echo '{"moodle":"MOODLE_405_STABLE","php":"8.2","postgres":"16","web":"moodle"}' ;;
        MOODLE_500_STABLE) echo '{"moodle":"MOODLE_500_STABLE","php":"8.3","postgres":"17","web":"moodle"}' ;;
        # Moodle 5.1 and later keep the web root and the plugins below public/.
        MOODLE_501_STABLE|MOODLE_502_STABLE|MOODLE_503_STABLE)
            echo "{\"moodle\":\"$1\",\"php\":\"8.3\",\"postgres\":\"17\",\"web\":\"moodle/public\"}" ;;
        *) return 1 ;;
    esac
}
matrix() {
    local event=${1:-} branch=${2:-} chosen
    case $event in
        push) echo "{\"include\":[$(cell MOODLE_405_STABLE),$(cell MOODLE_503_STABLE)]}" ;;
        workflow_dispatch)
            chosen=$(cell "$branch") || { echo "FAIL no known Moodle branch chosen: '$branch'" >&2; return 1; }
            echo "{\"include\":[$chosen]}" ;;
        *) echo "FAIL the workflow has no cells for the event '$event'" >&2; return 1 ;;
    esac
}
if [[ ${1:-} == --self-test ]]; then
    rc=0
    # name, expected branches (or FAIL), arguments
    expect() {
        local name=$1 want=$2 got; shift 2
        if got=$(matrix "$@" 2>/dev/null); then
            got=$(printf '%s' "$got" | python3 -c 'import json, sys
print(" ".join(c["moodle"] + ":" + c["web"] for c in json.load(sys.stdin)["include"]))')
        else
            got=FAIL
        fi
        if [[ $got == "$want" ]]; then echo "PASS $name: $got"; else echo "FAIL $name: '$got' instead of '$want'"; rc=1; fi
    }
    expect "push without inputs" "MOODLE_405_STABLE:moodle MOODLE_503_STABLE:moodle/public" push ""
    expect "push without a second argument" "MOODLE_405_STABLE:moodle MOODLE_503_STABLE:moodle/public" push
    for branch in 405:moodle 500:moodle 501:moodle/public 502:moodle/public 503:moodle/public; do
        expect "by hand ${branch%%:*}" "MOODLE_${branch%%:*}_STABLE:${branch#*:}" workflow_dispatch "MOODLE_${branch%%:*}_STABLE"
    done
    expect "by hand without a branch" FAIL workflow_dispatch ""
    expect "by hand with an unknown branch" FAIL workflow_dispatch main
    expect "pull request" FAIL pull_request ""
    exit $rc
fi
matrix "$@"
