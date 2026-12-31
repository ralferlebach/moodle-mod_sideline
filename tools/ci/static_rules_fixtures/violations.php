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
 * Fixture of tools/ci/static_rules.sh: every rule of .semgrep/sideline.yml must find something here. Never run.
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignoreFile
defined('MOODLE_INTERNAL') || die();

$a = $_GET['a'];
eval($a);
$b = unserialize($a);
$c = curl_init('https://example.org');
$d = optional_param('d', '', PARAM_RAW);
$id = optional_param('id', '', PARAM_TEXT);
$DB->get_records_sql("SELECT * FROM {user} WHERE username = '$id'");
echo $id;
require_once($id);
$target = optional_param('target', '', PARAM_URL);
redirect($target);
