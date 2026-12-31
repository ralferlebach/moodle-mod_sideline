#!/bin/bash
# Check "Static rules" (#38): the repository's own rule set .semgrep/sideline.yml with a pinned Semgrep.
#
# Usage: bash tools/ci/static_rules.sh            (from the repository root; SEMGREP=<command> overrides "semgrep")
#
# 1. Self-test: every rule of the set must find something in tools/ci/static_rules_fixtures, so that a rule broken by
#    a Semgrep update or a typo cannot pass silently.
# 2. Scan of the code that ships and runs in Moodle: PHP, and the JavaScript/TypeScript sources of both panels.
#    Tests, developer tools, documentation and the built bundles are out of scope. The scanned files must be exactly
#    the files of that scope in git (no empty or partial scan).
# Fails on any finding of any severity, on any Semgrep error, and on a different Semgrep version.
set -u
VERSION=1.180.0
SEMGREP=${SEMGREP:-semgrep}
CONFIG=.semgrep/sideline.yml
[[ -f $CONFIG ]] || { echo "FAIL $CONFIG missing (run from the repository root)"; exit 1; }
found=$($SEMGREP --version 2>/dev/null | head -1)
[[ $found == "$VERSION" ]] || { echo "FAIL Semgrep $VERSION expected, found '${found:-none}'"; exit 1; }
args=(scan --metrics=off --disable-version-check --config "$CONFIG" --json -q)
rc=0
tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT

# 1. Self-test.
$SEMGREP "${args[@]}" tools/ci/static_rules_fixtures > "$tmp/self.json" 2> "$tmp/self.err"
python3 - "$tmp/self.json" "$CONFIG" <<'PY' || rc=1
import json, re, sys
d = json.load(open(sys.argv[1]))
ids = re.findall(r'^  - id: (\S+)', open(sys.argv[2]).read(), re.M)
hit = {r['check_id'].split('.')[-1] for r in d['results']}
if d['errors']:
    print('FAIL self-test: Semgrep errors: ' + '; '.join(e.get('message', '')[:200] for e in d['errors'])); sys.exit(1)
missing = [i for i in ids if i not in hit]
if not ids or missing:
    print('FAIL self-test: rules without a finding in the fixtures: ' + ', '.join(missing or ['(no rules)'])); sys.exit(1)
print('PASS self-test: all %d rules find their fixture' % len(ids))
PY

# 2. Scan.
scope=(--exclude tools --exclude tests --exclude docs --exclude node_modules --exclude amd/build --exclude js/esm/build)
$SEMGREP "${args[@]}" "${scope[@]}" . > "$tmp/scan.json" 2> "$tmp/scan.err"
exit=$?
git ls-files -- '*.php' 'amd/src/*.js' 'js/esm/src/*.ts' 'js/esm/src/*.tsx' \
    | grep -vE '(^|/)(tests|tools|docs|node_modules)/' > "$tmp/expected.txt"
python3 - "$tmp/scan.json" "$tmp/expected.txt" "$exit" <<'PY' || rc=1
import json, sys
d = json.load(open(sys.argv[1]))
expected = {l.strip() for l in open(sys.argv[2]) if l.strip()}
scanned = {p[2:] if p.startswith('./') else p for p in d['paths']['scanned']}
ok = True
if d['errors']:
    print('FAIL scan: Semgrep errors: ' + '; '.join(e.get('message', '')[:200] for e in d['errors'])); ok = False
if not expected or scanned != expected:
    print('FAIL scan: scanned %d files, expected the %d files of the scope; missing: %s; extra: %s' % (
        len(scanned), len(expected), sorted(expected - scanned)[:10], sorted(scanned - expected)[:10])); ok = False
for r in d['results']:
    print('FAIL %s %s:%d %s' % (r['check_id'].split('.')[-1], r['path'], r['start']['line'],
          r['extra']['message'].strip()[:160]))
    ok = False
if ok:
    php = sum(1 for p in scanned if p.endswith('.php'))
    print('PASS scan: %d files (%d PHP, %d JavaScript/TypeScript), 0 findings' % (len(scanned), php, len(scanned) - php))
sys.exit(0 if ok else 1)
PY
[[ $rc -eq 0 ]] && echo "Static rules: passed (Semgrep $VERSION, $CONFIG)" || echo "Static rules: failed"
exit $rc
