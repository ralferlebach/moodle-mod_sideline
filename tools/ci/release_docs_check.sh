#!/bin/bash
# Release artefact (#37): the installable package itself carries what operating it needs.
#
# Usage: bash tools/ci/release_docs_check.sh <list of the archive> <checkout>
#   <list>      output of "tar -tf" of "git archive --prefix=sideline/ HEAD" (the package as distributed);
#   <checkout>  the repository checkout the archive was built from.
# Checks: README.md and CHANGES.md are in the package; README.md names the release and version of version.php and
# has the sections for upgrade, retention, privacy, the four cases of AI calls, the cleanup of legacy entries and the
# branch path; CHANGES.md has an entry for the release; every file README.md refers to is in the package, and it
# refers to no single file under docs/, tools/ or .github/ (only to the directories, as repository material). Exit 1 with one line per failure, never 0 on a missing input.
set -u
list=$1; root=$2
rc=0
fail() { echo "FAIL $*"; rc=1; }
[[ -s $list ]] || { echo "FAIL the list of the archive is missing or empty: $list"; exit 1; }
[[ -f $root/version.php ]] || { echo "FAIL no version.php in $root"; exit 1; }
for f in README.md CHANGES.md LICENSE version.php; do
    grep -qx "sideline/$f" "$list" || fail "$f is not in the package"
done
readme=$root/README.md; changes=$root/CHANGES.md
[[ -f $readme && -f $changes ]] || { echo "FAIL README.md or CHANGES.md missing in the checkout"; exit 1; }
release=$(grep -oE "\\\$plugin->release *= *'[^']+'" "$root/version.php" | grep -oE "'[^']+'" | tr -d "'")
version=$(grep -oE "\\\$plugin->version *= *[0-9]+" "$root/version.php" | grep -oE "[0-9]+$")
[[ -n $release && -n $version ]] || fail "release or version not found in version.php"
grep -qF "**$release beta** (Version \`$version\`)" "$readme" || grep -qF "**$release** (Version \`$version\`)" "$readme" \
    || fail "README.md does not state release $release and version $version"
grep -qE "^## $release( |$)" "$changes" || fail "CHANGES.md has no entry \"## $release\""
for heading in "Aktualisieren" "Aufbewahrung und Fristen" "Datenschutz" "### KI-Aufrufe im Moodle-Kern" \
    "### Altbestand bereinigen" "Entwicklung"; do
    # The heading line itself, optionally followed by a remark in brackets ("### Altbestand bereinigen (…)").
    grep -qxF -- "$heading" "$readme" || grep -qx -- "$heading ([^)]*)" "$readme" || fail "README.md has no section \"$heading\""
done
for term in "**Zugeordnet:**" "**Fehlgeschlagen:**" "**Mehrdeutig:**" "**Altbestand:**" "--list-unattributed" \
    "--empty-unattributed" "--keep-unattributed" "airetentiondays" "development" "main"; do
    grep -qF -- "$term" "$readme" || fail "README.md does not mention $term"
done
# Files README.md refers to: markdown links and paths in backticks with a file extension or a trailing slash.
refs=$( { grep -oE '\]\([^)#]+' "$readme" | sed 's/^](//'; grep -oE '`[A-Za-z0-9_./-]+(\.[a-z]{2,4}|/)`' "$readme" | tr -d '`'; } \
    | grep -vE '^(https?:|mailto:)' | sort -u)
for ref in $refs; do
    path=${ref#public/}; path=${path#mod/sideline/}
    case $path in
        docs/|tools/|.github/) continue ;;  # the directories, named as repository material
        docs/*|tools/*|.github/*)
            # A single file there is something the reader would have to look up outside the package.
            fail "README.md refers to $ref, which only the repository has (the package must be self-contained)"
            continue ;;
    esac
    grep -qE "^sideline/${path%/}(/|$)" "$list" || fail "README.md refers to $ref, which is not in the package"
done
# A link into docs/ or tools/ would lead nowhere in the package.
if grep -qE '\]\((docs|tools)/' "$readme"; then
    fail "README.md links into docs/ or tools/, which the package does not contain"
fi
[[ $rc -eq 0 ]] && echo "README.md and CHANGES.md: release $release ($version), every reference in the package."
exit $rc
