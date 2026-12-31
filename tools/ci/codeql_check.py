#!/usr/bin/env python3
"""Evaluate the SARIF of the CodeQL job (#38): an analysis counts only if it saw files and raised no alert.

Usage: python3 tools/ci/codeql_check.py <sarif dir> <language> ...   (languages as in the file names: javascript,
actions). Fails when a language has no SARIF file, when CodeQL extracted no file of it (an empty scan), and on any
result of the configured query suites (security-extended), whatever its level. Prints one line per language.
"""
import glob
import json
import os
import sys


def main(argv):
    if len(argv) < 3:
        print('FAIL usage: codeql_check.py <sarif dir> <language> ...')
        return 1
    directory, languages = argv[1], argv[2:]
    ok = True
    for language in languages:
        files = sorted(glob.glob(os.path.join(directory, language + '*.sarif')))
        if not files:
            print('FAIL %s: no SARIF file in %s' % (language, directory))
            ok = False
            continue
        extracted, results, rules = set(), [], 0
        for name in files:
            with open(name, encoding='utf-8') as handle:
                sarif = json.load(handle)
            for run in sarif.get('runs', []):
                rules += len(run.get('tool', {}).get('driver', {}).get('rules', []))
                results += run.get('results', [])
                for invocation in run.get('invocations', []):
                    for note in invocation.get('toolExecutionNotifications', []):
                        if note.get('descriptor', {}).get('id', '').endswith('/diagnostics/successfully-extracted-files'):
                            for location in note.get('locations', []):
                                uri = location.get('physicalLocation', {}).get('artifactLocation', {}).get('uri')
                                if uri:
                                    extracted.add(uri)
        if not extracted:
            print('FAIL %s: CodeQL extracted no file (empty scan)' % language)
            ok = False
        if rules == 0:
            print('FAIL %s: no query ran' % language)
            ok = False
        for result in results:
            location = result.get('locations', [{}])[0].get('physicalLocation', {})
            print('FAIL %s %s:%s %s' % (result.get('ruleId'), location.get('artifactLocation', {}).get('uri'),
                                        location.get('region', {}).get('startLine'),
                                        result.get('message', {}).get('text', '')[:160]))
            ok = False
        if extracted and rules and not results:
            print('PASS %s: %d files analysed by %d queries, 0 alerts' % (language, len(extracted), rules))
    return 0 if ok else 1


if __name__ == '__main__':
    sys.exit(main(sys.argv))
