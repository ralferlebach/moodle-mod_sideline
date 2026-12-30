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
 * Cost of finding the AI entries of releases before 0.4.3 without an instance (issue #33). Development and CI sites
 * only.
 *
 * Builds an AI history of the given sizes (default 0, 10 000 and 1 000 000 entries, all before the upgrade to 0.4.3,
 * the worst case: every window has to be read) and measures the count of the operational check, the listing of the
 * first set and the emptying of the confirmed set. Per size: time, queries, peak memory above the memory before, and
 * the plan of the count query for the last full window (EXPLAIN (ANALYZE, BUFFERS) on PostgreSQL, ANALYZE on MariaDB).
 *
 * The history, per 100 entries over 500 users:
 *   1  in the plugin's form, in the person's user context, without a record of origin: the entries to find;
 *   1  in the plugin's form with a record of origin (an instance's to empty);
 *   2  of another plugin with the markers the heuristic up to 0.4.5 looked for ("respond with JSON only", "FACTS:");
 *   1  in the plugin's form in another person's user context, 1 in a course context;
 *   94 of other plugins without either, half in user contexts, half in the site's course context.
 * Prompts of the plugin are as long as real ones (about 2 KB), the others 300 to 900 characters.
 *
 * Checked, per size: the count finds exactly the entries to find and completes within --budget seconds; the listing
 * holds only entries to find; the confirmed set is emptied and nothing else; peak memory of the count at most 2 MiB
 * and of the listing of 1000 entries at most 8 MiB above the start. Exits 1 when one fails.
 *
 * Usage: php tools/bench_legacy_ai.php [--sizes=0,10000,1000000] [--budget=60] [--json=file] [--noplan] [--keep]
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/bench_lib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
if (file_exists($CFG->libdir . '/testing/classes/util.php')) {
    require_once($CFG->libdir . '/testing/classes/util.php');
}

use mod_sideline\local\ai\legacy_ai_entries;
use mod_sideline\local\ai\prompt_builder;
use mod_sideline\local\ai\pseudonymizer;

[$options] = cli_get_params(['sizes' => '0,10000,1000000', 'budget' => 60, 'json' => '', 'noplan' => false,
    'keep' => false, 'help' => false]);
if ($options['help'] || $CFG->wwwroot === 'https://moodle.example.org') {
    echo "php tools/bench_legacy_ai.php [--sizes=0,10000,1000000] [--budget=60] [--json=file] [--noplan] [--keep]\n";
    exit(0);
}
\core\session\manager::set_user(get_admin());
$budget = max(1, (int) $options['budget']);
$limits = ['countkib' => 2048, 'listkib' => 8192];
$failures = 0;
$report = [];

/**
 * Run a measurement: wall time, queries and peak memory above the memory before.
 *
 * @param callable $fn The measured call.
 * @return array [result, ms, queries, peak KiB]
 */
function bench_legacy_measure(callable $fn): array {
    global $DB;
    gc_collect_cycles();
    $base = memory_get_usage();
    memory_reset_peak_usage();
    $q = $DB->perf_get_queries();
    $t = microtime(true);
    $result = $fn();
    $ms = (microtime(true) - $t) * 1000;
    return [$result, $ms, $DB->perf_get_queries() - $q, (memory_get_peak_usage() - $base) / 1024];
}

$gen = new testing_data_generator();
$stamp = time();
$startregister = (int) $DB->get_field_sql('SELECT MAX(id) FROM {ai_action_register}');
$starttext = (int) $DB->get_field_sql('SELECT MAX(id) FROM {ai_action_generate_text}');
$hadsince = get_config('mod_sideline', 'aiattributionsince');
$since = $stamp + 10;
set_config('aiattributionsince', $since, 'mod_sideline');
$users = [];
for ($i = 0; $i < 500; $i++) {
    $users[] = (int) $gen->create_user(['username' => 'bnlegacy_' . $stamp . '_' . $i])->id;
}
$usercontexts = [];
foreach ($users as $userid) {
    $usercontexts[$userid] = (int) context_user::instance($userid)->id;
}
$coursecontext = (int) context_course::instance(SITEID)->id;
$generation = (new prompt_builder())->build(new pseudonymizer([], 'Ann', '%d', time()), 'mentor', 'en');
$generation = str_replace('"blocks": []', '"blocks": [' . str_repeat('{"key":"k","facts":{"label":"[anonmod1]"}},', 20)
    . '{"key":"k"}]', $generation);
$markers = "Rate the essay.\n\nFACTS:\n{\"essay\":1}\n\nOUTPUT FORMAT: respond with JSON only, no other text:\n{}";
$hascourseid = array_key_exists('courseid', $DB->get_columns('ai_action_register'));
$expected = [];
$foreigntexts = 0;
$built = 0;

// Append $count entries to the history.
$grow = static function (int $count) use (
    $DB,
    $users,
    $usercontexts,
    $coursecontext,
    $generation,
    $markers,
    $hascourseid,
    $since,
    &$expected,
    &$foreigntexts,
    &$built
): void {
    for ($done = 0; $done < $count; $done += 1000) {
        $kinds = [];
        $texts = [];
        for ($j = 0; $j < min(1000, $count - $done); $j++) {
            $n = $built + $done + $j;
            $kind = match ($n % 100) {
                0 => 'legacy',
                1 => 'attributed',
                2, 3 => 'markers',
                4 => 'othercontext',
                5 => 'course',
                default => 'foreign',
            };
            $prompt = in_array($kind, ['legacy', 'attributed', 'othercontext', 'course'], true) ? $generation
                : ($kind === 'markers' ? $markers : str_repeat('Please summarise this forum post. ', 10 + $n % 18));
            $kinds[] = $kind;
            $texts[] = ['prompt' => $prompt, 'responseid' => 'r' . $n, 'fingerprint' => 'f',
                'generatedcontent' => 'Answer ' . $n];
        }
        $last = (int) $DB->get_field_sql('SELECT MAX(id) FROM {ai_action_generate_text}');
        $DB->insert_records('ai_action_generate_text', $texts);
        $textids = array_map('intval', $DB->get_fieldset_sql(
            'SELECT id FROM {ai_action_generate_text} WHERE id > ? ORDER BY id',
            [$last]
        ));
        $registers = [];
        foreach ($kinds as $j => $kind) {
            $n = $built + $done + $j;
            $userid = $users[$n % count($users)];
            $contextid = match ($kind) {
                'othercontext' => $usercontexts[$users[($n + 1) % count($users)]],
                'course' => $coursecontext,
                'foreign' => $n % 2 ? $coursecontext : $usercontexts[$userid],
                default => $usercontexts[$userid],
            };
            $register = ['actionname' => 'generate_text', 'actionid' => $textids[$j], 'success' => 1, 'userid' => $userid,
                'contextid' => $contextid, 'provider' => 'aiprovider_openai', 'timecreated' => $since - 86400 + $n % 80000,
                'timecompleted' => $since - 86400 + $n % 80000];
            if ($hascourseid) {
                $register['courseid'] = 0;
            }
            $registers[] = $register;
        }
        $last = (int) $DB->get_field_sql('SELECT MAX(id) FROM {ai_action_register}');
        $DB->insert_records('ai_action_register', $registers);
        $registerids = array_map('intval', $DB->get_fieldset_sql(
            'SELECT id FROM {ai_action_register} WHERE id > ? ORDER BY id',
            [$last]
        ));
        $origins = [];
        foreach ($kinds as $j => $kind) {
            if ($kind === 'legacy') {
                $expected[$registerids[$j]] = true;
            } else if ($kind === 'attributed') {
                $origins[] = ['sidelineid' => 999999, 'userid' => $registers[$j]['userid'], 'actionid' => $registerids[$j],
                    'timecreated' => $registers[$j]['timecreated']];
            } else {
                $foreigntexts++;
            }
        }
        if ($origins) {
            $DB->insert_records('sideline_aicall', $origins);
        }
    }
    $built += $count;
};

printf(
    "%-8s %-6s %-9s %-8s %-6s %-9s %-8s %-6s %-9s %-8s %s\n",
    'entries',
    'found',
    'count ms',
    'windows',
    'qry',
    'peak KiB',
    'list ms',
    'qry',
    'peak KiB',
    'empty ms',
    'result'
);
$sizes = array_map('intval', explode(',', (string) $options['sizes']));
sort($sizes);
foreach ($sizes as $size) {
    $t = microtime(true);
    $grow(max(0, $size - $built));
    if ($DB->get_dbfamily() === 'postgres') {
        $DB->execute('ANALYZE {ai_action_register}');
        $DB->execute('ANALYZE {ai_action_generate_text}');
    }
    $buildms = (microtime(true) - $t) * 1000;
    $want = count($expected);

    $plan = [];
    $planout = '';
    if (!$options['noplan'] && $size > 0) {
        $method = new ReflectionMethod(legacy_ai_entries::class, 'candidate_sql');
        // The last full window: its entries have not been emptied by an earlier size.
        $last = (int) $DB->get_field_sql('SELECT MAX(id) FROM {ai_action_register}');
        $from = max($startregister, $last - legacy_ai_entries::WINDOW);
        [$sql, $params] = $method->invoke(null, 'COUNT(1)', $since, $from, $from + legacy_ai_entries::WINDOW);
        $plan = sideline_bench_plan($sql, $params);
        $planout = '  plan of the last window (' . legacy_ai_entries::WINDOW . " register ids):\n    "
            . implode("\n    ", $plan) . "\n";
    }
    [$count, $countms, $countq, $countkib] = bench_legacy_measure(static fn() => legacy_ai_entries::count($budget));
    [$listed, $listms, $listq, $listkib] = bench_legacy_measure(static fn() => legacy_ai_entries::candidates());
    $foreignlisted = array_diff_key($listed, $expected);
    $code = legacy_ai_entries::code(array_keys($listed));
    $keptbefore = (int) $DB->count_records_select(
        'ai_action_generate_text',
        'id > ? AND ' . $DB->sql_isnotempty('ai_action_generate_text', 'prompt', true, true),
        [$starttext]
    );
    [$emptied, $emptyms] = bench_legacy_measure(static fn() => legacy_ai_entries::empty_confirmed($code));
    $keptafter = (int) $DB->count_records_select(
        'ai_action_generate_text',
        'id > ? AND ' . $DB->sql_isnotempty('ai_action_generate_text', 'prompt', true, true),
        [$starttext]
    );
    foreach (array_keys($listed) as $registerid) {
        unset($expected[$registerid]);
    }
    $ok = $count['count'] === $want && $count['complete'] && !$foreignlisted && count($listed) === min($want, 1000)
        && $emptied === count($listed) && $keptbefore - $keptafter === count($listed)
        && $countkib <= $limits['countkib'] && $listkib <= $limits['listkib'];
    $failures += $ok ? 0 : 1;
    printf(
        "%-8d %-6d %-9.0f %-8d %-6d %-9.0f %-8.0f %-6d %-9.0f %-8.0f %s",
        $size,
        $count['count'],
        $countms,
        $count['windows'],
        $countq,
        $countkib,
        $listms,
        $listq,
        $listkib,
        $emptyms,
        ($ok ? 'ok' : 'FAIL (expected ' . $want . ', complete ' . (int) $count['complete'] . ', foreign listed '
            . count($foreignlisted) . ', emptied ' . $emptied . ', removed ' . ($keptbefore - $keptafter) . ')')
            . sprintf(', history built in %.0f s', $buildms / 1000) . "\n" . $planout
    );
    $report[] = ['entries' => $size, 'build_ms' => round($buildms), 'found' => $count['count'], 'expected' => $want,
        'count' => $count + ['ms' => round($countms), 'queries' => $countq, 'peak_kib' => round($countkib)],
        'list' => ['entries' => count($listed), 'foreign' => count($foreignlisted), 'ms' => round($listms),
            'queries' => $listq, 'peak_kib' => round($listkib)],
        'empty' => ['entries' => $emptied, 'removed' => $keptbefore - $keptafter, 'ms' => round($emptyms)],
        'plan' => $plan, 'ok' => $ok];
}

if (!$options['keep']) {
    // Leave the site as it was: the entries and records of origin added here, the users and the setting.
    $DB->delete_records_select('sideline_aicall', 'sidelineid = ?', [999999]);
    $DB->delete_records_select('ai_action_register', 'id > ?', [$startregister]);
    $DB->delete_records_select('ai_action_generate_text', 'id > ?', [$starttext]);
    foreach ($users as $userid) {
        delete_user($DB->get_record('user', ['id' => $userid]));
    }
    if ($hadsince === false) {
        unset_config('aiattributionsince', 'mod_sideline');
    } else {
        set_config('aiattributionsince', $hadsince, 'mod_sideline');
    }
}
if ($options['json'] !== '') {
    file_put_contents((string) $options['json'], json_encode([
        'dbfamily' => $DB->get_dbfamily(), 'window' => legacy_ai_entries::WINDOW, 'budget_s' => $budget,
        'limits' => $limits, 'sizes' => $report,
    ], JSON_PRETTY_PRINT));
}
exit($failures ? 1 : 0);
