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
 * What learners hear from the panel with NVDA (issue #25), with the React panel (Moodle 5.3) and the AMD panel (4.5), in
 * Google Chrome and Mozilla Firefox. For every action: the names NVDA says, what it announces afterwards, and where
 * the keyboard focus is. Every key goes through NVDA; the browser's own control is used for the login and to compare
 * with the page. Each test has a learner of its own, so the order does not matter; every run needs a fresh seed.
 *
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-env node, browser */
const {test, expect, plain, REQUEST} = require('./reader');

const view = (activity) => `/mod/sideline/view.php?id=${process.env[`SL_${activity}_CMID`]}`;

/**
 * Log in, before the screen reader has anything to do.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {number} number Number of the seeded learner.
 */
async function login(page, number) {
    await page.goto('/login/index.php', {waitUntil: 'load'});
    // Moodle 5.x enhances the password field after load; a value typed before that can be lost.
    await page.waitForTimeout(2000);
    await page.locator('#username').fill(process.env[`SL_STUDENT${number}`]);
    await page.locator('#password').fill(process.env.SL_PASSWORD);
    await page.locator('#loginbtn').click();
    await expect(page).not.toHaveURL(/login\/index\.php/);
}

/**
 * The comment as assistive technology gets it: the full text of every block.
 *
 * @param {import('@playwright/test').Locator} panel Panel.
 * @returns {Promise<string[]>}
 */
async function comment(panel) {
    await expect(panel.locator('[data-region="commentary"] [data-region="full"]').first()).toBeAttached();
    return (await panel.locator('[data-region="commentary"] [data-region="full"]').allTextContents()).map((t) => t.trim());
}

test('consent and withdrawal', async({page, reader}) => {
    await login(page, 1);
    await reader.open(view('A11Y'));
    const panel = reader.panel();
    const agree = panel.getByRole('button', {name: 'I agree'});
    const purpose = await panel.locator('[data-region="consent"] p').first().textContent();

    reader.says(await reader.enterPanel(), /region|landmark/i, 'the panel is a landmark with a name');
    reader.says(await reader.readUntil('I agree'), purpose, 'the purpose is read in full before the decision');
    await reader.enterPanel();
    const button = await reader.tabTo(agree);
    reader.says(button, 'I agree', 'name of the button');
    reader.says(button, /button/i, 'role of the button');

    const agreed = await reader.press('Enter', REQUEST);
    const texts = await comment(panel);
    reader.says(agreed, 'Saved', 'the decision is announced');
    reader.says(agreed, texts[0], 'the comment is announced');
    await reader.focusStays('after the consent');

    await reader.tabTo(panel.getByRole('button', {name: 'Withdraw my consent'}));
    const withdrawn = await reader.press('Enter', REQUEST);
    await expect(panel.locator('[data-region="consent"]')).toBeVisible();
    reader.says(withdrawn, 'You decided not to use the coach', 'the withdrawal is announced');
    await reader.focusStays('after the withdrawal');

    await reader.enterPanel();
    const rest = await reader.readUntil('I agree');
    for (const text of texts) {
        reader.counts(rest, text, 0, 'no personal comment is left to read');
    }
});

test('the comment is said once in full, never as typed characters', async({page, reader}) => {
    await login(page, 6);
    await reader.open(view('PERSONA'));
    const panel = reader.panel();
    await reader.enterPanel();
    await reader.tabTo(panel.getByRole('button', {name: 'I agree'}));
    const announced = await reader.press('Enter', REQUEST);
    const texts = await comment(panel);
    for (const text of texts) {
        reader.counts(announced, text, 1, 'the full text is announced once, during the typing animation');
        // Typed text would be heard as a growing beginning of the sentence.
        reader.counts(announced, plain(text).split(' ').slice(0, 2).join(' '), 1, 'the beginning is not repeated');
    }

    await expect(panel.locator('[data-region="typed"]').last()).toHaveText(texts[texts.length - 1]);
    await reader.enterPanel();
    const read = await reader.readUntil('Withdraw my consent');
    for (const text of texts) {
        reader.counts(read, text, 1, 'the full text is read once');
    }
});

test('persona', async({page, reader}) => {
    await login(page, 3);
    await reader.open(view('PERSONA'));
    const panel = reader.panel();
    const select = panel.getByRole('combobox');
    await panel.getByRole('button', {name: 'I agree'}).click();
    await expect(select).toBeVisible();
    const options = (await select.locator('option').allTextContents()).map((t) => t.trim());
    const before = await select.evaluate((element) => element.selectedIndex);
    const label = await select.evaluate((element) => element.labels[0].textContent.trim());

    await reader.enterPanel();
    const said = await reader.tabTo(select);
    reader.says(said, label, 'name of the list');
    reader.says(said, /combo ?box/i, 'role of the list');
    reader.says(said, options[before], 'the active persona');

    const key = before === options.length - 1 ? 'ArrowUp' : 'ArrowDown';
    const after = before + (key === 'ArrowUp' ? -1 : 1);
    reader.says(await reader.press(key, REQUEST), options[after], 'the chosen persona');
    await expect(panel.locator('[data-region="notice"]')).toHaveText('Saved.');
    await expect(select).toHaveValue(await select.locator('option').nth(after).getAttribute('value'));
    await reader.focusStays('after the choice');

    reader.says(await reader.tabTo(select), options[after], 'the new persona is the active one');
});

test('several selections', async({page, reader}) => {
    await login(page, 4);
    await reader.open(view('MULTI'));
    const panel = reader.panel();
    await reader.enterPanel();
    for (const name of ['Little time', 'Tired']) {
        const said = await reader.tabTo(panel.getByRole('checkbox', {name}));
        if (name === 'Little time') {
            reader.says(said, 'What holds you back', 'the question is said with its first option');
            reader.says(said, 'Select 1 to 2 options', 'the hint is said with the question');
        }
        reader.says(said, name, 'name of the option');
        reader.says(said, /check ?box/i, 'role of the option');
        reader.says(said, /not checked/i, 'state before');
        const pressed = await reader.press('Space');
        reader.says(pressed, /\bchecked/i, 'state after');
        reader.counts(pressed, 'not checked', 0, 'state after');
    }
    const answer = await reader.tabTo(panel.getByRole('button', {name: 'Answer', exact: true}));
    reader.says(answer, 'Answer', 'name of the button');
    reader.says(await reader.press('Enter', REQUEST), 'Saved', 'the answer is announced as saved');
    await reader.focusStays('after the answer');

    await reader.tabTo(panel.getByRole('button', {name: 'Show my answers'}));
    reader.says(await reader.press('Enter', REQUEST), 'Little time, Tired', 'the saved answer is announced');
    await expect(panel.locator('[data-region="answers"]')).toContainText('Little time, Tired');
});

test('deleting an answer', async({page, reader}) => {
    await login(page, 7);
    await reader.open(view('MULTI'));
    const panel = reader.panel();
    for (const name of ['Little time', 'Tired']) {
        await panel.getByRole('checkbox', {name}).check();
    }
    await panel.getByRole('button', {name: 'Answer', exact: true}).click();
    await expect(panel.locator('[data-region="notice"]')).toHaveText('Saved.');

    await reader.enterPanel();
    await reader.tabTo(panel.getByRole('button', {name: 'Show my answers'}));
    await reader.press('Enter', REQUEST);
    const button = await reader.tabTo(panel.getByRole('button', {name: 'Delete answer', exact: true}));
    reader.says(button, 'Delete answer', 'name of the button');
    reader.says(button, /button/i, 'role of the button');
    reader.says(await reader.press('Enter', REQUEST), 'Answer deleted', 'the deletion is announced');
    await expect(panel.locator('[data-region="answers"]')).not.toContainText('Little time, Tired');
    await reader.focusStays('after the deletion');

    await reader.press('Tab');
    await reader.focusStays('the next Tab goes on in the panel');
    await reader.enterPanel();
    // The list of answers is the last part of the panel; what is left of it is the note that there are none.
    const none = await panel.locator('[data-region="answers"] p').textContent();
    reader.counts(await reader.readUntil(none), 'Delete answer', 0, 'the deleted answer is not read');
});

test('sharing with the group and taking it back', async({page, reader}) => {
    await login(page, 1);
    await reader.open(view('GROUP'));
    const panel = reader.panel();
    const publish = panel.getByRole('checkbox', {name: 'Share my completed activities with my group'});
    const save = panel.getByRole('button', {name: 'Save', exact: true});

    await reader.enterPanel();
    for (const [before, after, shared] of [[/not checked/i, /\bchecked/i, true], [/\bchecked/i, /not checked/i, false]]) {
        const said = await reader.tabTo(publish);
        reader.says(said, 'Share my completed activities with my group', 'name of the check box');
        reader.says(said, before, 'state before');
        reader.counts(said, 'not checked', shared ? 1 : 0, 'state before');
        const pressed = await reader.press('Space');
        reader.says(pressed, after, 'state after');
        reader.counts(pressed, 'not checked', shared ? 0 : 1, 'state after');
        await reader.tabTo(save);
        reader.says(await reader.press('Enter', REQUEST), 'Saved', shared ? 'sharing is announced' : 'the end is announced');
        await expect(publish).toBeChecked({checked: shared});
        await reader.focusStays('after saving');
    }
    reader.says(await reader.tabTo(publish), /not checked/i, 'after taking it back');
});

test('the keyboard enters and leaves the panel in both directions', async({page, reader}) => {
    await login(page, 8);
    await reader.open(view('MULTI'));
    const until = async(key, inside) => {
        for (let i = 1; i <= 25; i++) {
            await reader.press(key);
            if ((await reader.focus()).inside === inside) {
                return i;
            }
        }
        return 0;
    };
    await reader.enterPanel();
    expect(await until('Tab', true), 'Tab enters the panel').toBeGreaterThan(0);
    expect(await until('Tab', false), 'Tab leaves the panel').toBeGreaterThan(0);
    expect(await until('Shift+Tab', true), 'Shift+Tab enters the panel').toBeGreaterThan(0);
    expect(await until('Shift+Tab', false), 'Shift+Tab leaves the panel').toBeGreaterThan(0);
});
