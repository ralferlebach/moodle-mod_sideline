#!/bin/bash
# version.php, README.md and the newest entry of CHANGES.md name the same release and the same version (#40).
#
# Usage: bash tools/ci/version_check.sh [checkout]
# A delivery copied over the repository can lose single files: on 01.01.2027 version.php and README.md of 0.4.8 were
# not committed while everything else was. Run by Dev (job "Stale files") and by release_docs_check.sh in Main.
set -u
root=${1:-.}
rc=0
fail() { echo "FAIL $*"; rc=1; }
for f in version.php README.md CHANGES.md; do
    [[ -s $root/$f ]] || { echo "FAIL $f is missing or empty"; exit 1; }
done
release=$(sed -n "s/^\$plugin->release *= *'\([^']*\)'.*/\1/p" "$root/version.php")
version=$(sed -n 's/^$plugin->version *= *\([0-9]\{10\}\);.*/\1/p' "$root/version.php")
[[ -n $release && -n $version ]] || { echo "FAIL release or version (JJJJMMTTNN) not found in version.php"; exit 1; }
grep -qE "^Status: \*\*${release//./\\.}( [a-z]+)?\*\* \(Version \`$version\`\)" "$root/README.md" \
    || fail "README.md does not state release $release, version $version: $(grep -m1 '^Status:' "$root/README.md" | cut -c1-60)"
# The newest entry: from its heading to the next one.
entry=$(awk '/^## /{n++} n==1' "$root/CHANGES.md")
heading=$(head -1 <<< "$entry")
[[ $heading == "## $release" || $heading == "## $release "* ]] \
    || fail "the newest entry of CHANGES.md is \"$heading\", version.php says $release"
grep -qF "Version \`$version\`" <<< "$entry" || fail "the newest entry of CHANGES.md does not name version $version"
[[ $rc -eq 0 ]] && echo "PASS version.php, README.md and CHANGES.md: release $release, version $version"
exit $rc
