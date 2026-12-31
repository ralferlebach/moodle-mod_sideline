#!/bin/bash
# One-time setup of the local CI (docs/environment-setup.md, section 4).
#
# Installs moodle-plugin-ci $MPCI_VERSION (default: the version the workflows pin, read from
# .github/workflows/moodle-plugin-ci-main.yml) to $MPCI (default /opt/mpci) together with the wrappers this
# container needs:
#   - npm:      GitHub archive tarballs (Moodle's shifter and istanbul forks) are built from the git tag,
#               because the container proxy blocks github.com/<owner>/<repo>/archive/... but not git;
#               node_modules of an identical dependency set are reused as hard links;
#   - composer: vendor/ of a Moodle tree with the identical composer.lock is reused as hard links;
#   - chrome:   Playwright's Chromium with --no-sandbox, as the root user needs it, where chromedriver
#               looks for Chrome (/opt/google/chrome/chrome).
# Usage: tools/ci-local/setup.sh
set -euo pipefail
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MPCI=${MPCI:-/opt/mpci}
# The same version as on GitHub (#34): the workflows install exactly this one.
MPCI_VERSION=${MPCI_VERSION:-$(grep -oE 'moodlehq/moodle-plugin-ci ci [0-9.]+' "$HERE/../../.github/workflows/moodle-plugin-ci-main.yml" | head -1 | awk '{print $3}')}
CHROME=${CHROME:-$(ls -d /opt/pw-browsers/chromium-*/chrome-linux64/chrome 2>/dev/null | grep -v headless | tail -1)}

mkdir -p "$MPCI/wrap"
if [[ ! -x $MPCI/ci/bin/moodle-plugin-ci ]] || ! "$MPCI/ci/bin/moodle-plugin-ci" --version | grep -qF " $MPCI_VERSION"; then
    rm -rf "$MPCI/ci"
    (cd "$MPCI" && COMPOSER_ALLOW_SUPERUSER=1 composer create-project -n --no-dev --prefer-dist moodlehq/moodle-plugin-ci ci "$MPCI_VERSION")
fi
install -m 755 "$HERE/npm" "$HERE/composer" "$MPCI/wrap/"

# The pinned Jest toolchain of the AMD panel tests (tools/ci-local/jest-amd) is installed by js-checks.sh itself.

mkdir -p /opt/google/chrome
rm -f /opt/google/chrome/chrome
printf '#!/bin/sh\nexec %s --no-sandbox --disable-dev-shm-usage "$@"\n' "$CHROME" > /opt/google/chrome/chrome
chmod 755 /opt/google/chrome/chrome

"$MPCI/ci/bin/moodle-plugin-ci" --version
echo "Chrome: $CHROME"
