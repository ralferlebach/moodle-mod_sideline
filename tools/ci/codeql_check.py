#!/usr/bin/env python3
"""Evaluate the SARIF of the CodeQL job (#38): an analysis counts only if it saw our files and raised no alert.

Usage: python3 tools/ci/codeql_check.py [--root <checkout>] <sarif dir> <language> ...   (javascript, actions)

Four questions, answered separately for each language:

1. Did the analysis finish? Every run has an invocation, all with executionSuccessful, none with an error or an
   extraction error among its notifications.
2. Which rules are described? CodeQL writes them to tool.driver.rules, or, with --sarif-group-rules-by-pack (which
   github/codeql-action passes), to tool.extensions[].rules, one extension per query pack. Both places count, a rule
   that is in both counts once. Rules of another language mean a wrong file. A described rule does not prove that a
   query ran; none at all means that no query suite was resolved.
3. Did it see our sources? The extracted files are filtered by the language (CodeQL also lists JSON files and, for
   each language, the files of the other one), and every source below the configured paths must be among them.
4. Are there results? Any result fails, whatever its level.

Prints one line of numbers per language, no file contents. Tests: tools/ci/codeql_check_test.py.
"""
import glob
import json
import os
import re
import sys

# Per language: the prefix of its rule ids and the files that are its sources.
LANGUAGES = {
    'javascript': ('js/', re.compile(r'\.(js|jsx|mjs|cjs|ts|tsx|mts|cts)$')),
    'actions': ('actions/', re.compile(r'(^|/)(\.github/workflows/[^/]+|action)\.ya?ml$')),
}
CONFIG = '.github/codeql/codeql-config.yml'


def config_list(text, key):
    """The items of a top-level list of plain strings in the CodeQL configuration."""
    block = re.search(r'^%s:\n((?:[ ]+-[^\n]*\n?)+)' % re.escape(key), text, re.M)
    return [line.strip()[1:].strip().strip('\'"') for line in block.group(1).splitlines()] if block else []


def expected_sources(root, pattern):
    """The sources of a language below the configured paths of a checkout."""
    with open(os.path.join(root, CONFIG), encoding='utf-8') as handle:
        text = handle.read()
    ignored = [path for path in config_list(text, 'paths-ignore') if '*' not in path]
    found = set()
    for path in config_list(text, 'paths'):
        for directory, names, files in os.walk(os.path.join(root, path)):
            names[:] = [name for name in names if name != 'node_modules']
            for name in files:
                uri = os.path.relpath(os.path.join(directory, name), root).replace(os.sep, '/')
                if pattern.search(uri) and not any(uri.startswith(prefix + '/') for prefix in ignored):
                    found.add(uri)
    return found


def rules_of(run):
    """The ids of the rules a run describes: {id: set of places}, a place being the driver or a pack."""
    tool = run.get('tool', {})
    rules = {}
    for place, component in [('driver', tool.get('driver', {}))] + [
            (extension.get('name', '?'), extension) for extension in tool.get('extensions', [])]:
        for rule in component.get('rules', []):
            rules.setdefault(rule.get('id', '?'), set()).add(place)
    return rules


def rule_of(result, run):
    """The rule id of a result; with grouped rules it may only be a reference into an extension."""
    if result.get('ruleId'):
        return result['ruleId']
    reference = result.get('rule', {})
    if reference.get('id'):
        return reference['id']
    component = reference.get('toolComponent', {}).get('index')
    tool = run.get('tool', {})
    try:
        source = tool['driver'] if component is None else tool['extensions'][component]
        return source['rules'][reference.get('index', result.get('ruleIndex'))]['id']
    except (KeyError, IndexError, TypeError):
        return 'unknown rule'


def check(language, directory, root):
    """Check one language; returns the lines to print and whether it passed."""
    if language not in LANGUAGES:
        return ['FAIL %s: unknown language' % language], False
    prefix, pattern = LANGUAGES[language]
    files = sorted(glob.glob(os.path.join(directory, language + '*.sarif')))
    if not files:
        return ['FAIL %s: no SARIF file in %s' % (language, directory)], False

    problems, rules, extracted, results = [], {}, set(), []
    for name in files:
        try:
            with open(name, encoding='utf-8') as handle:
                runs = json.load(handle)['runs']
            if not isinstance(runs, list) or not runs:
                raise ValueError('no run')
        except (OSError, ValueError, KeyError, TypeError) as error:
            problems.append('%s is not a usable SARIF file (%s)' % (os.path.basename(name), type(error).__name__))
            continue
        for run in runs:
            for rule, places in rules_of(run).items():
                rules.setdefault(rule, set()).update(places)
            results += [(rule_of(result, run), result) for result in run.get('results') or []]
            invocations = run.get('invocations') or []
            if not invocations or not all(call.get('executionSuccessful') is True for call in invocations):
                problems.append('the analysis did not finish successfully')
            for note in [n for call in invocations for n in call.get('toolExecutionNotifications', [])]:
                kind = note.get('descriptor', {}).get('id', '')
                uris = [location.get('physicalLocation', {}).get('artifactLocation', {}).get('uri')
                        for location in note.get('locations', [])]
                if kind.endswith('/diagnostics/successfully-extracted-files'):
                    extracted.update(uri for uri in uris if uri)
                elif kind.endswith('/diagnostics/extraction-errors') or note.get('level') == 'error':
                    problems.append('CodeQL reports %s %s' % (kind, ' '.join(uri for uri in uris if uri)))

    own = sorted(rule for rule in rules if rule.startswith(prefix))
    foreign = sorted(set(rules) - set(own))
    if not own:
        problems.append('no %s rule described, no query suite was resolved' % prefix)
    if foreign:
        problems.append('rules of another language: %s' % ', '.join(foreign[:5]))
    sources = {uri for uri in extracted if pattern.search(uri)}
    if not sources:
        problems.append('CodeQL extracted no source file of this language (empty scan)')
    missing = sorted(expected_sources(root, pattern) - sources)
    if missing:
        problems.append('%d configured sources were not analysed: %s' % (len(missing), ', '.join(missing[:5])))
    for rule, result in results:
        location = (result.get('locations') or [{}])[0].get('physicalLocation', {})
        problems.append('%s %s:%s %s' % (rule, location.get('artifactLocation', {}).get('uri'),
                                         location.get('region', {}).get('startLine'),
                                         result.get('message', {}).get('text', '')[:160]))

    driver = sum('driver' in rules[rule] for rule in own)
    packs = sum(bool(rules[rule] - {'driver'}) for rule in own)
    lines = ['INFO %s: %d rules described (driver %d, packs %d), %d source files analysed (%d files extracted), %d results'
             % (language, len(own), driver, packs, len(sources), len(extracted), len(results))]
    lines += ['FAIL %s: %s' % (language, problem) for problem in problems]
    if not problems:
        lines.append('PASS %s: every configured source analysed, 0 alerts' % language)
    return lines, not problems


def main(argv):
    """Command line."""
    arguments, root = argv[1:], '.'
    if arguments[:1] == ['--root'] and len(arguments) > 1:
        root, arguments = arguments[1], arguments[2:]
    if len(arguments) < 2:
        print('FAIL usage: codeql_check.py [--root <checkout>] <sarif dir> <language> ...')
        return 1
    passed = True
    for language in arguments[1:]:
        lines, good = check(language, arguments[0], root)
        print('\n'.join(lines))
        passed = passed and good
    return 0 if passed else 1


if __name__ == '__main__':
    sys.exit(main(sys.argv))
