<?php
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
 * Operational privacy check of the Sideline coach on the target system (issue #14, docs/privacy/DATENSCHUTZ.md).
 *
 * Prints what the plugin keeps, for how long, and whether retention and deletion work: counts, settings and paths,
 * never content. Exits 1 when a check fails, so it can run from a monitoring job.
 *
 * Usage: php mod/sideline/cli/privacy_check.php [--now=<unix time>] [--budget=<seconds>]
 *        php mod/sideline/cli/privacy_check.php --list-unattributed [--limit=<n>]
 *        php mod/sideline/cli/privacy_check.php --empty-unattributed --confirm=<code> [--limit=<n>]
 *        php mod/sideline/cli/privacy_check.php --keep-unattributed --confirm=<code> [--limit=<n>]
 *
 * --budget              Seconds the count of AI entries without an instance may take (default 60).
 * --list-unattributed   List the AI entries that releases before 0.4.3 left in users' contexts without an instance
 *                       (a withdrawal cannot reach them), and those in activities' contexts whose origin the upgrade
 *                       from a release before 0.4.1 inferred from the prompt's form only (#35): register id, context,
 *                       instance, user id, time, kind and length, never content; at most --limit (default 1000),
 *                       with the code that confirms exactly this set.
 * --empty-unattributed  Empty exactly the listed set: requires --confirm with the code of the listing and the same
 *                       --limit. Nothing is emptied when the set changed. The decision is the controller's (D3d in
 *                       docs/privacy/ENTSCHEIDUNGEN.md); repeat list and empty for further sets.
 * --keep-unattributed   For the entries of the listed set in activities' contexts: forget the inferred origin, the
 *                       AI subsystem keeps them ("stehen lassen" of D3d). Requires --confirm and the same --limit.
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use mod_sideline\local\ai\legacy_ai_entries;
use mod_sideline\local\privacy\operational_check;

[$options, $unrecognised] = cli_get_params(
    ['empty-unattributed' => false, 'keep-unattributed' => false, 'list-unattributed' => false, 'confirm' => '',
        'limit' => legacy_ai_entries::DEFAULT_LIMIT, 'budget' => legacy_ai_entries::DEFAULT_BUDGET, 'now' => 0,
        'help' => false],
    ['h' => 'help']
);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}
$usage = 'php mod/sideline/cli/privacy_check.php [--now=<unix time>] [--budget=<seconds>]' . PHP_EOL
    . 'php mod/sideline/cli/privacy_check.php --list-unattributed [--limit=<n>]' . PHP_EOL
    . 'php mod/sideline/cli/privacy_check.php --empty-unattributed --confirm=<code> [--limit=<n>]' . PHP_EOL
    . 'php mod/sideline/cli/privacy_check.php --keep-unattributed --confirm=<code> [--limit=<n>]' . PHP_EOL;
if ($options['help']) {
    echo get_string('cli_privacy_check', 'mod_sideline') . PHP_EOL . $usage;
    exit(0);
}
$limit = max(1, (int) $options['limit']);

if ($options['list-unattributed']) {
    $entries = legacy_ai_entries::candidates($limit);
    foreach ($entries as $entry) {
        printf(
            '%d %s user %d %s %s %d characters' . PHP_EOL,
            $entry->registerid,
            $entry->context === 'activity' ? 'activity context, instance ' . $entry->sidelineid . ',' : 'user context,',
            $entry->userid,
            gmdate('Y-m-d\TH:i:s\Z', $entry->timecreated),
            $entry->kind,
            $entry->length
        );
    }
    echo count($entries) . ' entries without an instance listed (at most ' . $limit . ')' . PHP_EOL;
    if ($entries) {
        $code = legacy_ai_entries::code(array_keys($entries));
        echo 'to empty exactly these: php mod/sideline/cli/privacy_check.php --empty-unattributed --confirm='
            . $code . ' --limit=' . $limit . PHP_EOL;
        echo 'to keep those in activity contexts and forget their inferred origin: '
            . 'php mod/sideline/cli/privacy_check.php --keep-unattributed --confirm=' . $code . ' --limit=' . $limit . PHP_EOL;
    }
    exit(0);
}

if ($options['empty-unattributed']) {
    if ((string) $options['confirm'] === '') {
        cli_error('--empty-unattributed needs --confirm=<code>: list the entries with --list-unattributed first.', 2);
    }
    $emptied = legacy_ai_entries::empty_confirmed((string) $options['confirm'], $limit);
    if ($emptied === null) {
        cli_error('The entries are no longer the listed set: nothing was emptied. List them again.', 2);
    }
    echo "emptied $emptied entries without an instance" . PHP_EOL;
}

if ($options['keep-unattributed']) {
    if ((string) $options['confirm'] === '') {
        cli_error('--keep-unattributed needs --confirm=<code>: list the entries with --list-unattributed first.', 2);
    }
    $released = legacy_ai_entries::keep_confirmed((string) $options['confirm'], $limit);
    if ($released === null) {
        cli_error('The entries are no longer the listed set: nothing was changed. List them again.', 2);
    }
    echo "kept $released entries in activity contexts; the plugin no longer counts them as its own" . PHP_EOL;
}

$now = (int) $options['now'] ?: time();
$failed = false;
foreach (operational_check::run($now, max(1, (int) $options['budget'])) as [$name, $result, $detail]) {
    printf('%-5s %-28s %s' . PHP_EOL, strtoupper($result), $name, $detail);
    $failed = $failed || $result === operational_check::FAIL;
}
exit($failed ? 1 : 0);
