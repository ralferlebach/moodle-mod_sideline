#!/bin/bash
# The checks without a Moodle site, locally, on a checkout as GitHub gets it (#38): the four checks the ruleset for
# main requires next to "CI complete", the release artefact with its documentation (#37) and the adapters' script
# against its negative cases (#34). One line per check with exit code, run time and tool version.
#
# Usage: bash tools/ci-local/static_checks.sh <checkout> <log dir>
#   SEMGREP, CODEQL, TOOLS (workflow lint downloads) as in the scripts under tools/ci.
set -u
CO=$(cd "${1:?checkout}" && pwd); LOGS=$(mkdir -p "${2:?log dir}" && cd "$2" && pwd)
cd "$CO" || exit 1
: > "$LOGS/static-rc.txt"
check() {
    local name=$1 version=$2; shift 2
    local start=$SECONDS
    "$@" > "$LOGS/$name.log" 2>&1
    local rc=$?
    echo "$name rc=$rc seconds=$((SECONDS - start)) tool=$version" | tee -a "$LOGS/static-rc.txt"
}
git archive --format=tar --prefix=sideline/ HEAD > "$LOGS/release.tar"
tar -tf "$LOGS/release.tar" > "$LOGS/release.list"
check release-docs "git-archive" bash tools/ci/release_docs_check.sh "$LOGS/release.list" .
check version "bash" bash tools/ci/version_check.sh
check npm-audit "npm-$(npm --version)" bash tools/ci/npm_audit.sh tools/ci-local/jest-amd tests/playwright tests/nvda
check static-rules "semgrep-$(${SEMGREP:-semgrep} --version 2>/dev/null | head -1)" env SEMGREP="${SEMGREP:-semgrep}" bash tools/ci/static_rules.sh
check workflow-lint "$(grep -oE '^ACTIONLINT=[0-9.]+' tools/ci/workflow_lint.sh | tr = -)" bash tools/ci/workflow_lint.sh
check codeql-check-tests "$(python3 --version | tr " " -)" python3 tools/ci/codeql_check_test.py
check browser-check-tests "node-$(node --version)" node --test tools/ci/browser_check.test.js
check playwright-matrix-tests "bash" bash tools/ci/playwright_matrix.sh --self-test
if [[ -x ${CODEQL:-/opt/codeql/codeql/codeql} ]]; then
    check codeql "codeql-$("${CODEQL:-/opt/codeql/codeql/codeql}" version 2>/dev/null | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' | head -1)" \
        bash tools/ci-local/codeql.sh "$CO" "$LOGS/codeql"
fi
# Negative cases of the adapters' script (#34): an empty first suite, a failing first suite, the second one passing.
fake=$LOGS/fake-phpunit.sh
cat > "$fake" <<'FAKE'
#!/bin/bash
suite=${!#}
case $suite in
    empty_suite) echo "No tests executed!"; exit 0 ;;
    failing_suite) echo "FAILURES! Tests: 1, Assertions: 1, Failures: 1."; exit 1 ;;
    passing_suite) echo "OK (2 tests, 8 assertions)"; exit 0 ;;
esac
FAKE
for first in empty_suite failing_suite; do
    PHPUNIT="bash $fake" bash tools/ci/adapter_suites.sh . "$LOGS/adapters-$first" $first passing_suite \
        > "$LOGS/adapters-negative-$first.log" 2>&1
    rc=$?
    expected=$([[ $rc -ne 0 ]] && grep -q "PASS passing_suite" "$LOGS/adapters-negative-$first.log" && echo yes || echo no)
    echo "adapters-negative-$first rc=$([[ $expected == yes ]] && echo 0 || echo 1) seconds=0 tool=adapter_suites.sh(exit $rc)" \
        | tee -a "$LOGS/static-rc.txt"
done
! grep -qv " rc=0 " "$LOGS/static-rc.txt"
