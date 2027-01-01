#!/usr/bin/env python3
"""Tests of codeql_check.py (#38): both SARIF layouts of CodeQL, mixed ones, and every way to fail.

Usage: python3 tools/ci/codeql_check_test.py    (run by the CodeQL jobs before the check, and by static_checks.sh)
"""
import contextlib
import io
import json
import os
import sys
import tempfile
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import codeql_check  # noqa: E402

CONFIG = 'paths:\n  - amd/src\n  - .github/workflows\npaths-ignore:\n  - amd/build\n  - \'**/node_modules\'\n'
FILES = ['amd/src/panel.js', 'amd/src/data.json', '.github/workflows/ci.yml']


def sarif(driver=(), packs=None, files=FILES, results=(), successful=True, notes=(), prefix='js'):
    """A SARIF document as CodeQL writes it, reduced to what the check reads."""
    extracted = [{'descriptor': {'id': prefix + '/diagnostics/successfully-extracted-files'}, 'level': 'none',
                  'locations': [{'physicalLocation': {'artifactLocation': {'uri': uri}}}]} for uri in files]
    return {'runs': [{
        'tool': {'driver': {'name': 'CodeQL', 'rules': [{'id': rule} for rule in driver]},
                 'extensions': [{'name': name, 'rules': [{'id': rule} for rule in rules]}
                                for name, rules in (packs or {}).items()]},
        'invocations': [{'executionSuccessful': successful, 'toolExecutionNotifications': extracted + list(notes)}],
        'results': list(results),
    }]}


class CodeqlCheckTest(unittest.TestCase):
    """Each test writes SARIF files and a small checkout, and runs the command line."""

    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = os.path.join(self.temp.name, 'checkout')
        self.sarif = os.path.join(self.temp.name, 'sarif')
        os.makedirs(self.sarif)
        for name in FILES + ['.github/codeql/codeql-config.yml']:
            path = os.path.join(self.root, name)
            os.makedirs(os.path.dirname(path), exist_ok=True)
            with open(path, 'w', encoding='utf-8') as handle:
                handle.write(CONFIG if name.endswith('codeql-config.yml') else '')

    def run_check(self, documents, *languages):
        """Write {file name: document or text}, run the check, return (exit code, output)."""
        for name, document in documents.items():
            with open(os.path.join(self.sarif, name), 'w', encoding='utf-8') as handle:
                handle.write(document if isinstance(document, str) else json.dumps(document))
        output = io.StringIO()
        with contextlib.redirect_stdout(output):
            code = codeql_check.main(['check', '--root', self.root, self.sarif] + list(languages or ('javascript',)))
        return code, output.getvalue()

    def passes(self, document, *expected):
        code, output = self.run_check({'javascript.sarif': document})
        self.assertEqual(0, code, output)
        for text in expected:
            self.assertIn(text, output)

    def fails(self, document, expected):
        code, output = self.run_check({'javascript.sarif': document})
        self.assertEqual(1, code, output)
        self.assertIn(expected, output)
        self.assertNotIn('PASS', output)

    def test_rules_in_the_driver(self):
        self.passes(sarif(driver=['js/xss', 'js/eval']), '2 rules described (driver 2, packs 0), 1 source files',
                    '3 files extracted')

    def test_rules_grouped_by_pack(self):
        self.passes(sarif(packs={'codeql/javascript-queries': ['js/xss', 'js/eval'], 'codeql/javascript-all': []}),
                    '2 rules described (driver 0, packs 2)')

    def test_several_packs(self):
        self.passes(sarif(packs={'codeql/javascript-queries': ['js/xss'], 'own/javascript': ['js/own']}),
                    '2 rules described (driver 0, packs 2)')

    def test_mixed_layout_counts_a_rule_once(self):
        self.passes(sarif(driver=['js/xss', 'js/eval'], packs={'codeql/javascript-queries': ['js/xss', 'js/sql']}),
                    '3 rules described (driver 2, packs 2)')

    def test_both_languages(self):
        code, output = self.run_check({
            'javascript.sarif': sarif(packs={'codeql/javascript-queries': ['js/xss']}),
            'actions.sarif': sarif(packs={'codeql/actions-queries': ['actions/untrusted']}, prefix='actions'),
        }, 'javascript', 'actions')
        self.assertEqual(0, code, output)
        self.assertEqual(2, output.count('PASS'))

    def test_one_language_failing_fails_both(self):
        code, output = self.run_check({'javascript.sarif': sarif(driver=['js/xss'])}, 'javascript', 'actions')
        self.assertEqual(1, code)
        self.assertIn('FAIL actions: no SARIF file', output)

    def test_missing_file(self):
        code, output = self.run_check({})
        self.assertEqual(1, code)
        self.assertIn('no SARIF file', output)

    def test_broken_files(self):
        self.fails('{"runs": [', 'not a usable SARIF file')
        self.fails('{}', 'not a usable SARIF file')
        self.fails('{"runs": []}', 'not a usable SARIF file')

    def test_rules_of_another_language(self):
        self.fails(sarif(packs={'codeql/actions-queries': ['actions/untrusted']}), 'no js/ rule described')
        self.fails(sarif(driver=['js/xss', 'py/eval']), 'rules of another language: py/eval')

    def test_no_rule(self):
        self.fails(sarif(packs={'codeql/javascript-queries': []}), 'no js/ rule described')

    def test_no_source_of_the_language(self):
        self.fails(sarif(driver=['js/xss'], files=['amd/src/data.json', '.github/workflows/ci.yml']), 'empty scan')
        self.fails(sarif(driver=['js/xss'], files=[]), 'empty scan')

    def test_a_configured_source_was_not_analysed(self):
        self.fails(sarif(driver=['js/xss'], files=['amd/src/other.js']),
                   '1 configured sources were not analysed: amd/src/panel.js')

    def test_failed_run(self):
        self.fails(sarif(driver=['js/xss'], successful=False), 'did not finish successfully')
        document = sarif(driver=['js/xss'])
        document['runs'][0]['invocations'] = []
        self.fails(document, 'did not finish successfully')

    def test_extraction_error(self):
        note = {'descriptor': {'id': 'js/diagnostics/extraction-errors'}, 'level': 'warning',
                'locations': [{'physicalLocation': {'artifactLocation': {'uri': 'amd/src/panel.js'}}}]}
        self.fails(sarif(driver=['js/xss'], notes=[note]), 'js/diagnostics/extraction-errors amd/src/panel.js')

    def test_a_result_fails_in_both_layouts(self):
        location = [{'physicalLocation': {'artifactLocation': {'uri': 'amd/src/panel.js'}, 'region': {'startLine': 7}}}]
        self.fails(sarif(driver=['js/xss'], results=[{'ruleId': 'js/xss', 'level': 'note', 'message': {'text': 'Found.'},
                                                      'locations': location}]), 'js/xss amd/src/panel.js:7 Found.')
        self.fails(sarif(packs={'a': [], 'codeql/javascript-queries': ['js/eval', 'js/xss']}, results=[
            {'rule': {'index': 1, 'toolComponent': {'index': 1}}, 'message': {'text': 'Found.'}, 'locations': location}]),
            'js/xss amd/src/panel.js:7 Found.')


if __name__ == '__main__':
    unittest.main()
