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
 * The screen reader for the tests (issue #25): real NVDA, controlled by Guidepup. Every key goes through NVDA, as from
 * a keyboard; what NVDA says and where the focus is afterwards is recorded for every key and written to
 * transcripts/<browser>-<test>.txt, whether the test passes or not.
 *
 * With SL_NVDA_DRYRUN=1 a stand-in (dryrun.js) takes NVDA's place, to try out the key sequences on a machine without
 * Windows. Its runs carry the name "dry run", and tools/ci/browser_check.js never accepts them as evidence.
 *
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-env node, browser */
const fs = require('fs');
const os = require('os');
const path = require('path');
const {test: base, expect} = require('@playwright/test');

const DRYRUN = process.env.SL_NVDA_DRYRUN === '1';
/** How long to wait for the first word after a key, and after a key that sends a request to the server. */
const KEY = 1500;
const REQUEST = 45000;
/** NVDA must not start reading the whole page on its own: the tests read it step by step. */
const SETTINGS = {virtualBuffers: {autoSayAllOnPageLoad: false}};

/**
 * Text without punctuation, case and line breaks, so that speech can be compared with the page.
 *
 * @param {string} text Text.
 * @returns {string}
 */
const plain = (text) => text.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

/**
 * How often one text occurs in another, both compared as plain text and as whole words.
 *
 * @param {string} text Text to search.
 * @param {string} part Text to count.
 * @returns {number}
 */
const occurrences = (text, part) => ` ${plain(text)} `.split(` ${plain(part)} `).length - 1;

/** One test's conversation with the screen reader. */
class Reader {
    /**
     * @param {import('@playwright/test').Page} page Page.
     * @param {Object} nvda Guidepup's NVDA, or the stand-in.
     */
    constructor(page, nvda) {
        this.page = page;
        this.nvda = nvda;
        this.lines = [];
        this.phrases = 0;
    }

    /**
     * Add a line to the transcript.
     *
     * @param {string} text Text.
     */
    note(text) {
        this.lines.push(text);
    }

    /**
     * The panel of the current page.
     *
     * @returns {import('@playwright/test').Locator}
     */
    panel() {
        return this.page.getByRole('region', {name: 'Sideline Learning Coach'}).first();
    }

    /**
     * What has the keyboard focus, and whether that is inside the panel.
     *
     * @returns {Promise<{name: string, inside: boolean}>}
     */
    focus() {
        return this.page.evaluate(() => {
            const active = document.activeElement;
            const panel = document.querySelector('.mod_sideline-panel');
            const label = active.getAttribute('aria-label') || (active.labels && active.labels[0] && active.labels[0].textContent)
                || (active === document.body ? '' : active.textContent) || '';
            return {name: `${active.tagName.toLowerCase()} "${label.trim().slice(0, 50)}"`,
                inside: !!panel && panel.contains(active)};
        });
    }

    /**
     * Record what was said after a step.
     *
     * @param {string} step What was done.
     * @returns {Promise<string>} What was said.
     */
    async heard(step) {
        const said = (await this.nvda.lastSpokenPhrase()).replace(/\s+/g, ' ').trim();
        const focus = await this.focus();
        this.phrases += said ? 1 : 0;
        this.note(`${step}\n    said:  ${said || '(nothing)'}\n    focus: ${focus.name}${focus.inside ? ', in the panel' : ''}`);
        return said;
    }

    /**
     * Press a key through the screen reader.
     *
     * @param {string} key Key, such as Tab, Shift+Tab, Enter, Space, ArrowDown.
     * @param {number} wait How long to wait for the first word.
     * @returns {Promise<string>} What was said.
     */
    async press(key, wait = KEY) {
        await this.nvda.press(key, {capture: true, captureOptions: {initialTimeout: wait}});
        return this.heard(`key ${key}`);
    }

    /**
     * Open a page with the browser in the foreground and the reading position at its top.
     *
     * The window is brought to the front on an empty page: Guidepup clicks into the middle of the page for that, which
     * on the real page could be a button of the panel.
     *
     * @param {string} url Address.
     */
    async open(url) {
        await this.page.goto('about:blank');
        await this.page.setContent('<title>Sideline screen reader check</title><p>Ready.</p><button>Start</button>');
        await this.nvda.navigateToWebContent({capture: true});
        await this.heard('window in the foreground');
        await this.nvda.capture(async() => {
            await this.page.goto(url);
            await expect(this.panel().locator('[data-region="commentary"], [data-region="consent"]')).toBeVisible();
            // A page that is still being built has no complete reading position yet.
            await this.page.waitForLoadState('load');
        }, {capture: true, captureOptions: {initialTimeout: 5000}});
        await this.heard(`page ${url}`);
    }

    /**
     * From the top of the page to the panel with the landmark key (D), as a screen reader user finds it.
     *
     * @returns {Promise<string>} What was said on the panel.
     */
    async enterPanel() {
        await this.press('Control+Home');
        for (let i = 0; i < 25; i++) {
            const said = await this.press('d');
            if (occurrences(said, 'Sideline Learning Coach')) {
                return said;
            }
        }
        throw new Error('NVDA did not reach the panel as a landmark named "Sideline Learning Coach"');
    }

    /**
     * Press Tab (or Shift+Tab) until an element has the focus.
     *
     * @param {import('@playwright/test').Locator} target Element.
     * @param {string} key Key.
     * @returns {Promise<string>} What was said on the element.
     */
    async tabTo(target, key = 'Tab') {
        for (let i = 0; i < 25; i++) {
            const said = await this.press(key);
            if (await target.evaluate((element) => element === document.activeElement)) {
                return said;
            }
        }
        throw new Error(`25 times ${key} did not reach ${target}`);
    }

    /**
     * Read on line by line, from the reading position, until a line contains a text.
     *
     * @param {string} end Text of the last line to read.
     * @returns {Promise<string>} Everything that was said.
     */
    async readUntil(end) {
        const said = [];
        for (let i = 0; i < 60; i++) {
            said.push(await this.press('ArrowDown'));
            if (occurrences(said[said.length - 1], end)) {
                return said.join(' ');
            }
        }
        throw new Error(`NVDA did not read "${end}" within 60 lines`);
    }

    /**
     * Check that something was said, and record the expectation next to the result.
     *
     * @param {string} said What was said.
     * @param {string|RegExp} expected Text (compared without punctuation) or pattern.
     * @param {string} why What the expectation is about.
     */
    says(said, expected, why) {
        const good = expected instanceof RegExp ? expected.test(said) : occurrences(said, expected) > 0;
        this.note(`    ${good ? 'OK    ' : 'FAILED'} ${why}: expected ${expected instanceof RegExp ? expected : `"${expected}"`}`);
        expect(good, `${why}: expected ${expected}, NVDA said "${said}"`).toBe(true);
    }

    /**
     * Check how often a text was said.
     *
     * @param {string} said What was said.
     * @param {string} text Text.
     * @param {number} times Expected number.
     * @param {string} why What the expectation is about.
     */
    counts(said, text, times, why) {
        const count = occurrences(said, text);
        this.note(`    ${count === times ? 'OK    ' : 'FAILED'} ${why}: "${text}" ${count} times, expected ${times}`);
        expect(count, `${why}: "${text}" in "${said}"`).toBe(times);
    }

    /**
     * Check that the keyboard focus is in the panel.
     *
     * @param {string} why What the expectation is about.
     */
    async focusStays(why) {
        const focus = await this.focus();
        this.note(`    ${focus.inside ? 'OK    ' : 'FAILED'} ${why}: focus on ${focus.name}`);
        expect(focus.inside, `${why}: focus on ${focus.name}`).toBe(true);
    }
}

const test = base.extend({
    /** A browser page with a screen reader; the transcript is kept in any case. */
    reader: async({page, browser, browserName}, use, testInfo) => {
        const nvda = DRYRUN ? require('./dryrun').create(page) : require('@guidepup/guidepup').nvda;
        const name = DRYRUN ? 'dry run without a screen reader' : `NVDA ${nvda.version.split('-').pop()}`;
        const product = `${browserName === 'firefox' ? 'Mozilla Firefox' : 'Google Chrome'} ${browser.version()}`;
        testInfo.annotations.push({type: 'screenreader', description: name}, {type: 'browser', description: product});
        const reader = new Reader(page, nvda);
        try {
            if (!DRYRUN) {
                const {navigateNVDAtoWebContent} = require('@guidepup/playwright/lib/navigateNVDAtoWebContent');
                nvda.navigateToWebContent = ({capture} = {}) => navigateNVDAtoWebContent({nvda, page, capture,
                    applicationName: browserName === 'firefox' ? 'Mozilla Firefox' : 'Google Chrome'});
                await nvda.start({capture: true, settings: SETTINGS});
            }
            await use(reader);
            expect(reader.phrases, 'the screen reader said something').toBeGreaterThan(0);
        } finally {
            testInfo.annotations.push({type: 'phrases', description: String(reader.phrases)});
            const dir = path.join(__dirname, 'transcripts');
            fs.mkdirSync(dir, {recursive: true});
            const file = `${testInfo.project.name}-${testInfo.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').slice(0, 60)}.txt`;
            fs.writeFileSync(path.join(dir, file), [
                `Test:          ${testInfo.title}`,
                `Result:        ${testInfo.errors.length ? 'failed' : testInfo.status}`,
                `Recorded:      ${new Date().toISOString()}`,
                `Screen reader: ${name}`,
                `Browser:       ${product}`,
                `System:        ${os.version()} ${os.release()}`,
                `Moodle:        ${process.env.SITE_MOODLE_RELEASE} (${process.env.SITE_MOODLE_SHA})`,
                `Plugin:        ${process.env.SITE_PLUGIN_VERSION} (${process.env.SITE_PLUGIN_SHA})`,
                '', ...reader.lines, '',
                ...testInfo.errors.map((error) => `ERROR ${(error.message || '').split('\n')[0]}`), '',
            ].join('\n'), 'utf8');
            if (!DRYRUN) {
                // If NVDA never started, that error is the one to report, not the one of stopping it.
                await nvda.stop().catch(() => undefined);
            }
        }
    },
});

module.exports = {test, expect, plain, occurrences, REQUEST};
