#!/bin/bash
# Check "Workflow lint" (#38): every workflow file under .github/workflows with actionlint, including the shell of
# every "run:" step with shellcheck. Both tools are pinned and verified by their SHA-256 before use.
#
# Usage: bash tools/ci/workflow_lint.sh       (from the repository root; TOOLS=<dir> caches the downloads)
# Fails on any finding, on a missing or empty workflow directory, on a checksum mismatch and when a tool is missing.
set -u
ACTIONLINT=1.7.11
ACTIONLINT_SHA256=900919a84f2229bac68ca9cd4103ea297abc35e9689ebb842c6e34a3d1b01b0a
SHELLCHECK=0.11.0
SHELLCHECK_SHA256=8c3be12b05d5c177a04c29e3c78ce89ac86f1595681cab149b65b97c4e227198
TOOLS=${TOOLS:-${RUNNER_TEMP:-/tmp}/workflow-lint-tools}
mkdir -p "$TOOLS"
fetch() {
    local url=$1 file=$TOOLS/$2 sum=$3
    [[ -f $file ]] || curl -sSfL -o "$file" "$url" || { echo "FAIL download $url"; return 1; }
    echo "$sum  $file" | sha256sum -c --quiet - || { echo "FAIL checksum of $file"; rm -f "$file"; return 1; }
}
fetch "https://github.com/rhysd/actionlint/releases/download/v$ACTIONLINT/actionlint_${ACTIONLINT}_linux_amd64.tar.gz" \
    actionlint.tar.gz "$ACTIONLINT_SHA256" || exit 1
fetch "https://github.com/koalaman/shellcheck/releases/download/v$SHELLCHECK/shellcheck-v$SHELLCHECK.linux.x86_64.tar.xz" \
    shellcheck.tar.xz "$SHELLCHECK_SHA256" || exit 1
tar -xzf "$TOOLS/actionlint.tar.gz" -C "$TOOLS" actionlint
tar -xJf "$TOOLS/shellcheck.tar.xz" -C "$TOOLS" --strip-components=1 "shellcheck-v$SHELLCHECK/shellcheck"
"$TOOLS/actionlint" -version | head -1 | grep -qF "$ACTIONLINT" || { echo "FAIL actionlint $ACTIONLINT not runnable"; exit 1; }
"$TOOLS/shellcheck" --version | grep -qF "version: $SHELLCHECK" || { echo "FAIL shellcheck $SHELLCHECK not runnable"; exit 1; }

shopt -s nullglob
files=(.github/workflows/*.yml .github/workflows/*.yaml)
[[ ${#files[@]} -gt 0 ]] || { echo "FAIL no workflow files under .github/workflows"; exit 1; }
"$TOOLS/actionlint" -shellcheck "$TOOLS/shellcheck" -no-color -oneline "${files[@]}"
rc=$?
if [[ $rc -eq 0 ]]; then
    echo "Workflow lint: passed, ${#files[@]} workflows (actionlint $ACTIONLINT, shellcheck $SHELLCHECK): ${files[*]}"
else
    echo "Workflow lint: failed (actionlint exit $rc)"
fi
exit $rc
