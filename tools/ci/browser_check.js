/**
 * Evaluate a run of a browser suite (#25, #39) from Playwright's JSON report: every expected test ran and passed at the
 * first attempt, nothing was skipped, nothing is missing. Prints a table; on GitHub also into the job summary.
 *
 * Usage: node tools/ci/browser_check.js <results.json> <spec file>=<number of tests> ... [--nvda]
 *   --nvda  every test must name a real NVDA on Windows, the browser and at least one phrase NVDA said; a dry run fails.
 * The versions come from the environment (site.env of browser_site.sh, BROWSER_VERSION).
 * Tests: tools/ci/browser_check.test.js.
 *
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-env node */
const fs = require('fs');

/**
 * All tests of a report, whatever the nesting.
 *
 * @param {Array} suites Suites.
 * @returns {Array} {file, title, test}.
 */
const testsOf = (suites) => (suites || []).flatMap((suite) => [
    ...(suite.specs || []).flatMap((spec) => spec.tests.map((test) => (
        {file: spec.file.split(/[\\/]/).pop(), title: spec.title, test}))),
    ...testsOf(suite.suites),
]);

/**
 * What an annotation of a test says.
 *
 * @param {Object} test Test of the report.
 * @param {string} type Type of the annotation.
 * @returns {string} Empty when there is none.
 */
const say = (test, type) => ((test.annotations || []).find((a) => a.type === type) || {description: ''}).description;

/**
 * Whether a test passed at its first and only attempt.
 *
 * @param {Object} test Test of the report.
 * @returns {boolean}
 */
const passed = (test) => test.status === 'expected' && test.expectedStatus === 'passed' && test.results.length === 1
    && test.results[0].status === 'passed';

/**
 * What a test with a screen reader lacks as evidence.
 *
 * @param {Object} test Test of the report.
 * @param {string} platform process.platform of the run.
 * @returns {string[]}
 */
const lacks = (test, platform) => {
    const problems = [];
    if (platform !== 'win32' || !/^NVDA \d/.test(say(test, 'screenreader'))) {
        problems.push(`ran without a real NVDA (${say(test, 'screenreader') || 'none'}, ${platform})`);
    }
    if (!(Number(say(test, 'phrases')) > 0) || !/\d/.test(say(test, 'browser'))) {
        problems.push('has no speech or no browser version');
    }
    return problems;
};

/**
 * Check a report.
 *
 * @param {Object} report Playwright's JSON report.
 * @param {Object} expected Number of tests per spec file.
 * @param {boolean} nvda Whether a real NVDA is required.
 * @param {string} platform process.platform of the run.
 * @returns {{problems: string[], rows: string[][]}}
 */
const check = (report, expected, nvda, platform = process.platform) => {
    const problems = (report.errors || []).map((error) => `error outside a test: ${(error.message || '').split('\n')[0]}`);
    const tests = testsOf(report.suites);
    const rows = [];
    for (const {file, title, test} of tests) {
        const outcome = test.results.map((r) => r.status).join(', ') || 'not run';
        if (!passed(test)) {
            problems.push(`${file}: "${title}" ${outcome}`);
        }
        rows.push([file, title, outcome, `${Math.round(test.results.reduce((sum, r) => sum + r.duration, 0) / 1000)} s`]);
        if (nvda) {
            problems.push(...lacks(test, platform).map((problem) => `${file}: "${title}" ${problem}`));
            rows[rows.length - 1].push(say(test, 'screenreader'), say(test, 'browser'), say(test, 'phrases'));
        }
    }
    for (const [file, count] of Object.entries(expected)) {
        const found = tests.filter((t) => t.file === file).length;
        if (found !== count) {
            problems.push(`${file}: ${found} tests instead of ${count}`);
        }
    }
    for (const file of new Set(tests.map((t) => t.file))) {
        if (!(file in expected)) {
            problems.push(`${file}: not expected in this suite`);
        }
    }
    if (!tests.length) {
        problems.push('no test ran');
    }
    return {problems, rows};
};

/**
 * Command line.
 *
 * @param {string[]} args Arguments.
 * @returns {number} Exit code.
 */
const main = (args) => {
    const nvda = args.includes('--nvda');
    const [file, ...pairs] = args.filter((arg) => arg !== '--nvda');
    const expected = Object.fromEntries(pairs.map((pair) => [pair.split('=')[0], Number(pair.split('=')[1])]));
    let result;
    try {
        if (!pairs.length || Object.values(expected).some((count) => !(count > 0))) {
            throw new Error('no expected number of tests given');
        }
        result = check(JSON.parse(fs.readFileSync(file, 'utf8')), expected, nvda);
    } catch (error) {
        result = {problems: [`no usable report: ${error.message.split('\n')[0]}`], rows: []};
    }
    const env = process.env;
    const good = result.rows.filter((row) => row[2] === 'passed').length;
    const total = Object.values(expected).reduce((sum, count) => sum + count, 0);
    const lines = [
        `### ${result.problems.length ? 'FAIL' : 'PASS'}: ${good} of ${total} tests passed`, '',
        `* Moodle: ${env.SITE_MOODLE_BRANCH} ${env.SITE_MOODLE_RELEASE}, ${env.SITE_MOODLE_SHA}`,
        `* Plugin: ${env.SITE_PLUGIN_VERSION}, ${env.SITE_PLUGIN_SHA}`,
        `* PHP ${env.SITE_PHP}, browser ${env.BROWSER_VERSION || 'per test'}`, '',
        `| File | Test | Result | Time |${nvda ? ' Screen reader | Browser | Phrases |' : ''}`,
        `|---|---|---|---|${nvda ? '---|---|---|' : ''}`,
        ...result.rows.map((row) => `| ${row.join(' | ')} |`), '',
        ...result.problems.map((problem) => `* FAIL ${problem}`),
    ];
    process.stdout.write(lines.join('\n') + '\n');
    if (env.GITHUB_STEP_SUMMARY) {
        fs.appendFileSync(env.GITHUB_STEP_SUMMARY, lines.join('\n') + '\n');
    }
    return result.problems.length ? 1 : 0;
};

module.exports = {check, main};
if (require.main === module) {
    process.exit(main(process.argv.slice(2)));
}
