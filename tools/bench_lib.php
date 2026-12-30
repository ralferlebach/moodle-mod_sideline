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
 * Shared helpers of the benchmark scripts (tools/bench_names.php, tools/bench_legacy_ai.php).
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The execution plan of a query, as the database runs it, one line per step: the full plan is JSON
 * (PostgreSQL and MariaDB), so that a cursor or duplicate lines cannot lose a part of it.
 *
 * MariaDB writes the conditions of a step with string literals unescaped (a LIKE pattern with quotes is not valid
 * JSON); they are dropped, they are in the query anyway.
 *
 * @param string $sql Query with Moodle table names and named parameters.
 * @param array $params Parameters.
 * @return string[] Lines of the plan.
 */
function sideline_bench_plan(string $sql, array $params): array {
    global $DB;
    if ($DB->get_dbfamily() === 'postgres') {
        $raw = $DB->get_field_sql('EXPLAIN (ANALYZE, BUFFERS, FORMAT JSON) ' . $sql, $params);
    } else if ($DB->get_dbfamily() === 'mysql' && $DB->get_dbvendor() === 'mariadb') {
        $raw = $DB->get_field_sql('ANALYZE FORMAT=JSON ' . $sql, $params);
        $raw = preg_replace('/,(\s*[}\]])/', '$1', preg_replace('/^\s*"attached_condition":.*$/m', '', (string) $raw));
    } else if ($DB->get_dbfamily() === 'mysql') {
        return explode("\n", (string) $DB->get_field_sql('EXPLAIN ANALYZE ' . $sql, $params));
    } else {
        return ['no plan for ' . $DB->get_dbfamily()];
    }
    $lines = [];
    $walk = static function ($node, int $depth) use (&$walk, &$lines): void {
        if (!is_array($node)) {
            return;
        }
        if (isset($node['Node Type'])) {
            $lines[] = str_repeat('  ', $depth) . $node['Node Type']
                . (isset($node['Relation Name']) ? ' on ' . $node['Relation Name'] : '')
                . (isset($node['Index Name']) ? ' using ' . $node['Index Name'] : '')
                . sprintf(' rows=%s time=%.2fms', $node['Actual Rows'] ?? '?', $node['Actual Total Time'] ?? 0)
                . (isset($node['Shared Hit Blocks'])
                    ? ' hit=' . $node['Shared Hit Blocks'] . ' read=' . $node['Shared Read Blocks'] : '');
            $depth++;
        } else if (isset($node['table_name'])) {
            $lines[] = str_repeat('  ', $depth) . 'table ' . $node['table_name'] . ' access=' . ($node['access_type'] ?? '?')
                . ' key=' . ($node['key'] ?? 'none') . ' r_rows=' . ($node['r_rows'] ?? '?')
                . sprintf(' time=%.2fms', $node['r_table_time_ms'] ?? $node['r_total_time_ms'] ?? 0);
        }
        foreach ($node as $child) {
            $walk($child, $depth);
        }
    };
    $walk(json_decode((string) $raw, true), 0);
    return $lines;
}
