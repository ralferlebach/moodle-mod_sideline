#!/bin/bash
# PHPUnit suites of the adapters slcmod_assign and slcmod_quiz (#34), the same in Main, Dev and the local CI.
#
# The adapters are components of their own: their suites are in Moodle's main phpunit.xml, not in the one of
# mod_sideline that "moodle-plugin-ci phpunit" uses (there they ran no test at all). Every suite runs, also after a
# failure; the step fails when any suite fails or runs no test (missing suite, empty suite, all filtered out).
#
# Usage: bash tools/ci/adapter_suites.sh <moodle dir> <log dir> [suite ...]
#   default suites: slcmod_assign_testsuite slcmod_quiz_testsuite
#   PHPUNIT=<command> replaces "php vendor/bin/phpunit" (local negative tests).
set -u
moodle=$1; logs=$2; shift 2
suites=("$@")
[[ ${#suites[@]} -gt 0 ]] || suites=(slcmod_assign_testsuite slcmod_quiz_testsuite)
phpunit=${PHPUNIT:-php vendor/bin/phpunit}
mkdir -p "$logs"
rc=0
summary=()
for suite in "${suites[@]}"; do
    log=$logs/phpunit-$suite.log
    (cd "$moodle" && $phpunit --fail-on-warning --fail-on-skipped --fail-on-incomplete --testdox --testsuite "$suite") \
        > "$log" 2>&1
    exit=$?
    cat "$log"
    tests=$(grep -oE '^OK \([0-9]+ tests?,' "$log" | grep -oE '[0-9]+' | head -1)
    if [[ $exit -ne 0 ]]; then
        summary+=("FAIL $suite: PHPUnit exit $exit")
        rc=1
    elif [[ -z $tests || $tests -eq 0 ]]; then
        summary+=("FAIL $suite: no test ran (exit $exit)")
        rc=1
    else
        summary+=("PASS $suite: $tests tests")
    fi
done
printf '%s\n' "${summary[@]}"
echo "adapter suites: $([[ $rc -eq 0 ]] && echo passed || echo failed) (exit $rc)"
exit $rc
