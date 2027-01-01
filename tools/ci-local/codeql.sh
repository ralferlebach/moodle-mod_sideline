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
mkdir -p "$OUT/driver" "$OUT/packs"
rc=0
# The arguments github/codeql-action adds (src/codeql.ts, databaseInterpretResults); the first one moves the rules from
# the driver to one extension per query pack. The job on GitHub writes this layout, a plain call the other one.
ACTION=(--sarif-group-rules-by-pack --sarif-add-baseline-file-info --sublanguage-file-coverage --sarif-include-diagnostics
    "--sarif-codescanning-config=$SRC/.github/codeql/codeql-config.yml")
for language in javascript actions; do
    "$CODEQL" database create "$OUT/db-$language" --language=$language --source-root="$SRC" --overwrite -q \
        --codescanning-config="$SRC/.github/codeql/codeql-config.yml" || exit 1
    for layout in packs driver; do
        args=(); [[ $layout == packs ]] && args=("${ACTION[@]}")
        "$CODEQL" database analyze "$OUT/db-$language" -q --format=sarif-latest "${args[@]}" \
            --output="$OUT/$layout/$language.sarif" \
            "codeql/$language-queries:codeql-suites/$language-security-extended.qls" || exit 1
    done
done
for layout in packs driver; do
    echo "== rules in the $layout"
    python3 "$HERE/../ci/codeql_check.py" --root "$SRC" "$OUT/$layout" javascript actions || rc=1
done
exit $rc
