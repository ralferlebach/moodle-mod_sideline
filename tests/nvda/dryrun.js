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
 * A stand-in for NVDA, to try out the key sequences of panel.spec.js without Windows (SL_NVDA_DRYRUN=1).
 *
 * This is not a screen reader and proves nothing about one: it says the name, role and state of the focused element,
 * the text that appears in the panel's live region, and, line by line, the text of the page. It keeps a reading
 * position as NVDA's browse mode does, from which Tab goes on. Runs with it are marked "dry run" and are never
 * accepted by tools/ci/browser_check.js.
 *
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-env node, browser */

/** Runs in the page: window.slReader with the live-region log, the reading position and the wording. */
const inPage = () => {
    const hidden = (node) => {
        const element = node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement;
        return !element || element.closest('[aria-hidden="true"], script, style, noscript, option')
            || element.getClientRects().length === 0 || getComputedStyle(element).visibility === 'hidden';
    };
    const after = (node, other) => {
        const range = document.createRange();
        range.selectNode(node);
        return range.comparePoint(other.parentNode, [...other.parentNode.childNodes].indexOf(other)) >= 0 && !node.contains(other);
    };
    const inside = (node, other) => node !== other && node.contains(other);
    const text = (node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            return hidden(node) ? '' : node.textContent;
        }
        return [...node.childNodes].map(text).join(' ');
    };
    const describe = (element, from) => {
        const words = [];
        const group = element.closest('fieldset');
        if (group && !(from && group.contains(from))) {
            words.push(group.querySelector('legend').textContent, 'grouping');
            const hint = document.getElementById(group.getAttribute('aria-describedby'));
            words.push(hint ? hint.textContent : '');
        }
        const label = element.labels && element.labels[0] ? element.labels[0] : element;
        const name = element.getAttribute('aria-label') || (element.matches('section') ? '' : label.textContent);
        const role = {A: 'link', BUTTON: 'button', SELECT: 'combo box', SECTION: 'region'}[element.tagName]
            || {checkbox: 'check box', radio: 'radio button'}[element.type] || '';
        words.push(name, role);
        if (['checkbox', 'radio'].includes(element.type)) {
            words.push(element.checked ? 'checked' : 'not checked');
        }
        if (element.tagName === 'SELECT') {
            words.push(element.selectedOptions[0].textContent);
        }
        const description = document.getElementById(element.getAttribute('aria-describedby'));
        words.push(description ? description.textContent : '');
        return words.map((word) => word.trim()).filter((word) => word).join(', ');
    };
    const lines = () => {
        const found = [];
        const walk = (node) => {
            if (node.nodeType === Node.TEXT_NODE) {
                // The label of a control is said with the control.
                if (node.textContent.trim() && !hidden(node) && !node.parentElement.closest('label')) {
                    found.push({node, said: node.textContent.trim()});
                }
            } else if (node.matches && node.matches('button, a[href], input, select')) {
                if (!hidden(node) && node.type !== 'hidden') {
                    found.push({node, said: describe(node, node)});
                }
            } else {
                node.childNodes.forEach(walk);
            }
        };
        walk(document.body);
        return found;
    };
    const place = (node) => {
        window.slReader.at = node;
        const range = document.createRange();
        range.setStartBefore(node);
        getSelection().removeAllRanges();
        getSelection().addRange(range);
    };
    const reader = window.slReader = {spoken: [], at: null,
        top: () => {
            document.activeElement.blur();
            place(document.body.firstChild);
        },
        next: () => {
            const all = lines();
            const at = reader.at;
            const line = all.find((l) => l.node !== at && (inside(at, l.node) || after(at, l.node)));
            if (line) {
                place(line.node);
                reader.spoken.push(line.said);
            }
        },
        landmark: () => {
            const next = [...document.querySelectorAll('header, nav, main, footer, [role="region"][aria-label]')].find((l) =>
                !hidden(l) && l !== reader.at && (inside(reader.at, l) || after(reader.at, l)));
            if (next) {
                place(next.firstChild);
                reader.spoken.push(`${next.getAttribute('aria-label') || next.tagName.toLowerCase()} region`);
            }
        },
    };
    let last = null;
    document.addEventListener('focusin', (event) => {
        reader.at = event.target;
        reader.spoken.push(describe(event.target, last));
        last = event.target;
    });
    document.addEventListener('change', (event) => {
        const state = event.target.checked ? 'checked' : 'not checked';
        reader.spoken.push(event.target.tagName === 'SELECT' ? event.target.selectedOptions[0].textContent : state);
    });
    new MutationObserver((records) => {
        for (const record of records) {
            for (const node of record.type === 'characterData' ? [record.target] : record.addedNodes) {
                const element = node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement;
                if (element && element.closest('[aria-live="polite"]') && text(node).trim()) {
                    reader.spoken.push(text(node).replace(/\s+/g, ' ').trim());
                }
            }
        }
    }).observe(document, {subtree: true, childList: true, characterData: true});
};

/**
 * The stand-in for a page, with the part of Guidepup's interface that reader.js uses.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @returns {Object}
 */
const create = (page) => {
    let last = '';
    const ready = page.addInitScript(inPage);
    const take = () => page.evaluate(() => (window.slReader ? window.slReader.spoken.splice(0) : []));
    const listen = async(wait) => {
        const said = [];
        const end = Date.now() + wait;
        while (!said.length && Date.now() < end) {
            await page.waitForTimeout(100);
            said.push(...await take());
        }
        for (let quiet = 0; quiet < 6; quiet++) {
            await page.waitForTimeout(100);
            const more = await take();
            said.push(...more);
            quiet = more.length ? 0 : quiet;
        }
        last = process.env.SL_NVDA_DRYRUN_SILENT ? '' : said.join('. ');
    };
    return {
        version: 'none',
        lastSpokenPhrase: async() => last,
        navigateToWebContent: async() => {
            last = 'Sideline screen reader check';
        },
        capture: async(action) => {
            await ready;
            await action();
            await listen(1000);
        },
        press: async(key, options) => {
            await take();
            const select = await page.evaluate(() => document.activeElement.tagName === 'SELECT');
            if (key === 'Control+Home') {
                await page.evaluate(() => window.slReader.top());
            } else if (key === 'd') {
                await page.evaluate(() => window.slReader.landmark());
            } else if (key === 'ArrowDown' && !select) {
                await page.evaluate(() => window.slReader.next());
            } else {
                await page.keyboard.press(key);
            }
            await listen(options.captureOptions.initialTimeout);
        },
    };
};

module.exports = {create};
