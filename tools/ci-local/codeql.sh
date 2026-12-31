#!/bin/bash
# The "CodeQL" job of the workflows, locally (#38): the same bundle, configuration, query suite and evaluation.
#
# Usage: bash tools/ci-local/codeql.sh <checkout> [out dir]    (CODEQL=<path to the codeql binary of the bundle>)
# The job itself runs github/codeql-action, which also uploads to code scanning; this runs the same analysis.
set -u
SRC=${1:?checkout}; OUT=${2:-$(mktemp -d)}
CODEQL=${CODEQL:-/opt/codeql/codeql/codeql}
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
want=$(grep -oE 'codeql-bundle-v[0-9.]+' "$SRC/.github/workflows/moodle-plugin-ci-main.yml" | head -1 | sed 's/codeql-bundle-v//')
"$CODEQL" version 2>/dev/null | grep -qF "release $want." || { echo "FAIL CodeQL bundle $want expected"; exit 1; }
mkdir -p "$OUT"
for language in javascript actions; do
    "$CODEQL" database create "$OUT/db-$language" --language=$language --source-root="$SRC" --overwrite -q \
        --codescanning-config="$SRC/.github/codeql/codeql-config.yml" || exit 1
    "$CODEQL" database analyze "$OUT/db-$language" -q --format=sarif-latest --output="$OUT/$language.sarif" \
        "codeql/$language-queries:codeql-suites/$language-security-extended.qls" || exit 1
done
python3 "$HERE/../ci/codeql_check.py" "$OUT" javascript actions
