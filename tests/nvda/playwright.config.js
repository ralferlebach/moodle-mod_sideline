// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Playwright configuration of the suite with a real NVDA (issue #25, README.md). A project of its own: the browser
 * journeys on Linux (tests/playwright) neither find nor install it.
 *
 * The browsers are the products people use, not Playwright's builds: Google Chrome (channel "chrome") and Mozilla
 * Firefox (channel "moz-firefox", driven through WebDriver BiDi), both as installed on the runner.
 *
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-env node */
const {defineConfig} = require('@playwright/test');

module.exports = defineConfig({
    testDir: '.',
    testMatch: 'panel.spec.js',
    // Every key press waits for speech and for the silence after it.
    timeout: 10 * 60 * 1000,
    expect: {timeout: 45000},
    fullyParallel: false,
    // NVDA reads the foreground window: one browser at a time.
    workers: 1,
    retries: 0,
    forbidOnly: true,
    reporter: [['list'], ['json', {outputFile: 'results.json'}], ['html', {open: 'never', outputFolder: 'playwright-report'}]],
    use: {
        baseURL: process.env.SL_BASE_URL,
        // NVDA needs a window.
        headless: false,
        navigationTimeout: 120000,
        actionTimeout: 60000,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        {name: 'chrome', use: {browserName: 'chromium', channel: 'chrome'}},
        {name: 'firefox', use: {browserName: 'firefox', channel: 'moz-firefox'}},
    ],
});
