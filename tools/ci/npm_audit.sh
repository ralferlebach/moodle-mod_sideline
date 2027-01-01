#!/bin/bash
# Check "npm audit" (#38): every npm lockfile of the repository, against the npm registry's advisories.
#
# Usage: bash tools/ci/npm_audit.sh <dir with package-lock.json> ...
#
# What ships: the installable package (git archive, .gitattributes) contains no package.json and no node_modules;
# the panels are built against Moodle's own libraries. Every lockfile here is development or CI tooling:
#   tools/ci-local/jest-amd  Jest toolchain of the AMD panel tests (Main and local CI),
#   tests/playwright         browser journeys (playwright.yml),
#   tests/nvda               the same panel with a real NVDA on Windows (a11y-nvda.yml).
# Their dependencies are audited all the same, as a risk of development and CI (a compromised test tool runs with
# the runner's token). Fails on any advisory of any severity, on a missing lockfile, on a lockfile without
# dependencies (an empty scan) and when npm cannot audit (no registry answer, broken lockfile).
set -u
[[ $# -gt 0 ]] || { echo "FAIL no directory given"; exit 1; }
rc=0
for dir in "$@"; do
    if [[ ! -f $dir/package-lock.json || ! -f $dir/package.json ]]; then
        echo "FAIL $dir: package.json or package-lock.json missing"; rc=1; continue
    fi
    for scope in all prod; do
        args=(); [[ $scope == prod ]] && args=(--omit=dev)
        out=$(cd "$dir" && npm audit --json "${args[@]}" 2>/dev/null)
        exit=$?
        line=$(printf '%s' "$out" | python3 -c '
import json, sys
try:
    d = json.load(sys.stdin)
except Exception:
    print("ERROR no JSON from npm audit"); sys.exit()
if "error" in d:
    print("ERROR " + str(d["error"].get("summary", d["error"]))); sys.exit()
m = d.get("metadata", {})
v = m.get("vulnerabilities", {})
deps = m.get("dependencies", {})
print("OK %d %d %d %s" % (v.get("total", -1), deps.get("total", 0), deps.get("prod", 0),
      " ".join("%s=%d" % (k, v.get(k, 0)) for k in ("critical", "high", "moderate", "low", "info"))))
')
        read -r status total deps prod severities <<< "$line"
        if [[ $status != OK ]]; then
            echo "FAIL $dir ($scope): npm audit could not run (exit $exit): ${line#ERROR }"; rc=1
        elif [[ $scope == all && $deps -eq 0 ]]; then
            echo "FAIL $dir: the lockfile lists no dependencies, nothing was audited"; rc=1
        elif [[ $total -ne 0 ]]; then
            echo "FAIL $dir ($scope): $total advisories ($severities)"; rc=1
            (cd "$dir" && npm audit "${args[@]}" 2>&1 | head -60)
        else
            echo "PASS $dir ($scope): 0 advisories, $deps dependencies audited ($prod production)"
        fi
    done
done
# The package itself must stay free of npm dependencies; otherwise they ship and need their own audit.
if git rev-parse --git-dir > /dev/null 2>&1; then
    shipped=$(git archive --format=tar HEAD | tar -t | grep -E '(^|/)(package\.json|node_modules/)' || true)
    if [[ -n $shipped ]]; then
        echo "FAIL npm files in the installable package: $shipped"; rc=1
    else
        echo "PASS the installable package contains no package.json and no node_modules"
    fi
fi
exit $rc
