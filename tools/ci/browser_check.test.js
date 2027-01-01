/**
 * Tests of browser_check.js (#25, #39): what counts as a passed run, and every way to fail.
 *
 * Usage: node --test tools/ci/browser_check.test.js
 *
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-env node */
const {test} = require('node:test');
const assert = require('node:assert');
const {check, main} = require('./browser_check');

const NVDA = {screenreader: 'NVDA 2026.3.2', browser: 'Google Chrome 159.0', phrases: '12'};

/**
 * A report with tests of one file.
 *
 * @param {string[]} statuses Status per test.
 * @param {Object} says Annotations of every test.
 * @param {string} file Spec file.
 * @returns {Object}
 */
const report = (statuses, says = {}, file = 'a.spec.js') => ({errors: [], suites: [{suites: [{specs: statuses.map((status, i) => ({
    file, title: `test ${i}`, tests: [{
        expectedStatus: status === 'skipped' ? 'skipped' : 'passed',
        status: {passed: 'expected', skipped: 'skipped', flaky: 'flaky'}[status] || 'unexpected',
        annotations: Object.entries(says).map(([type, description]) => ({type, description})),
        results: ({'not run': [], flaky: ['failed', 'passed']}[status] || [status]).map((s) => ({status: s, duration: 1}))}],
}))}]}]});
const problems = (...args) => check(...args).problems.join('\n');

test('passes when every expected test passed', () => {
    assert.equal(problems(report(['passed', 'passed']), {'a.spec.js': 2}, false), '');
    assert.equal(problems(report(['passed'], NVDA), {'a.spec.js': 1}, true, 'win32'), '');
});

test('fails for failed, timed out, skipped, repeated and not executed tests', () => {
    for (const status of ['failed', 'timedOut', 'interrupted', 'skipped', 'flaky', 'not run']) {
        assert.match(problems(report(['passed', status]), {'a.spec.js': 2}, false), /"test 1"/, status);
    }
});

test('fails for missing, additional and unexpected tests and for an empty selection', () => {
    assert.match(problems(report(['passed']), {'a.spec.js': 2}, false), /1 tests instead of 2/);
    assert.match(problems(report(['passed', 'passed']), {'a.spec.js': 1}, false), /2 tests instead of 1/);
    assert.match(problems(report(['passed']), {'a.spec.js': 1, 'b.spec.js': 1}, false), /b\.spec\.js: 0 tests/);
    assert.match(problems(report(['passed'], {}, 'panel.spec.js'), {'a.spec.js': 1}, false), /panel\.spec\.js: not expected/);
    assert.match(problems({suites: []}, {'a.spec.js': 1}, false), /no test ran/);
});

test('fails for errors outside of tests, a missing report and missing numbers', () => {
    const broken = report(['passed']);
    broken.errors = [{message: 'global setup failed'}];
    assert.match(problems(broken, {'a.spec.js': 1}, false), /global setup failed/);
    assert.equal(main(['/nonexistent/results.json', 'a.spec.js=1']), 1);
    assert.equal(main([__filename]), 1);
});

test('accepts only a real NVDA on Windows that said something', () => {
    const run = (says, platform) => problems(report(['passed'], {...NVDA, ...says}), {'a.spec.js': 1}, true, platform);
    assert.match(run({}, 'linux'), /without a real NVDA/);
    assert.match(run({screenreader: 'dry run without a screen reader'}, 'win32'), /without a real NVDA/);
    assert.match(run({phrases: '0'}, 'win32'), /no speech/);
    assert.match(run({browser: ''}, 'win32'), /no browser version/);
    assert.match(problems(report(['passed']), {'a.spec.js': 1}, true, 'win32'), /without a real NVDA \(none/);
});
