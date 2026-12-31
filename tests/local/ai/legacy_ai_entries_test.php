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

namespace mod_sideline\local\ai;

use mod_sideline\local\privacy\operational_check;

#[\PHPUnit\Framework\Attributes\CoversClass(legacy_ai_entries::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(operational_check::class)]
/**
 * Entries of releases before 0.4.3 without an instance (issue #33): only the complete form of the plugin's prompts,
 * only in the person's own user context, counted in the database, listed without content, emptied only as the set
 * the administrator confirmed; entries of other plugins are never touched.
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_sideline\local\ai\legacy_ai_entries
 * @covers \mod_sideline\local\privacy\operational_check
 */
final class legacy_ai_entries_test extends \advanced_testcase {
    /** @var int The upgrade to 0.4.3. */
    private int $since;
    /** @var \stdClass Learner. */
    private \stdClass $student;
    /** @var \stdClass Another learner. */
    private \stdClass $other;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->student = $this->getDataGenerator()->create_user();
        $this->other = $this->getDataGenerator()->create_user();
        $this->since = time() - 100;
        set_config('aiattributionsince', $this->since, 'mod_sideline');
    }

    /**
     * A generation prompt as the plugin sends it.
     *
     * @return string
     */
    private static function generation(): string {
        return (new prompt_builder())->build(new pseudonymizer([], 'Ann', '%d', time()), 'mentor', 'en');
    }

    /**
     * A translation prompt as the plugin sends it.
     *
     * @return string
     */
    private static function translation(): string {
        return (new prompt_builder())->build_translation(['a' => 'Well done [anonuser1]'], 'de');
    }

    /**
     * An entry in the AI subsystem, as core stores it.
     *
     * @param string $prompt Prompt.
     * @param int $userid User of the call.
     * @param int $contextid Context of the call.
     * @param int $timecreated Time of the call.
     * @return int[] [register id, text id]
     */
    private function entry(string $prompt, int $userid, int $contextid, int $timecreated): array {
        global $DB;
        $text = (int) $DB->insert_record('ai_action_generate_text', (object) ['prompt' => $prompt, 'responseid' => 'r',
            'fingerprint' => 'f', 'generatedcontent' => 'Answer']);
        $register = ['actionname' => 'generate_text', 'actionid' => $text, 'success' => 1, 'userid' => $userid,
            'contextid' => $contextid, 'provider' => 'aiprovider_openai', 'timecreated' => $timecreated,
            'timecompleted' => $timecreated];
        if (array_key_exists('courseid', $DB->get_columns('ai_action_register'))) {
            $register['courseid'] = 0;
        }
        return [(int) $DB->insert_record('ai_action_register', (object) $register), $text];
    }

    /**
     * Whether an entry still holds its prompt and answer.
     *
     * @param int $textid Id in ai_action_generate_text.
     * @return bool
     */
    private function holds_text(int $textid): bool {
        global $DB;
        $row = $DB->get_record('ai_action_generate_text', ['id' => $textid], '*', MUST_EXIST);
        return (string) $row->prompt !== '' && (string) $row->generatedcontent !== '';
    }

    public function test_only_the_complete_form_of_the_plugins_prompts_is_recognised(): void {
        $generation = self::generation();
        $translation = self::translation();
        $this->assertSame('generation', legacy_ai_entries::kind($generation), 'The prompt the plugin sends today');
        $this->assertSame('translation', legacy_ai_entries::kind($translation));
        // The language line of 0.2.0.
        $old = preg_replace('/LANGUAGE: write in [^\n]*/', "LANGUAGE: write in the language with the code 'de'.", $generation);
        $this->assertSame('generation', legacy_ai_entries::kind($old));

        // What the heuristic up to 0.4.5 took for the plugin's: the output instruction and a section FACTS or TEXTS.
        $markers = "Summarise the forum.\n\nFACTS:\n{}\n\nOUTPUT FORMAT: respond with JSON only, no other text:\n{}";
        $this->assertNull(legacy_ai_entries::kind($markers));
        $this->assertNull(legacy_ai_entries::kind(str_replace('FACTS', 'TEXTS', $markers)));
        // The plugin's fixed text with something else in between or after it.
        $this->assertNull(legacy_ai_entries::kind($generation . "\nAnd one more thing."));
        $this->assertNull(legacy_ai_entries::kind(str_replace('"learner_token"', '"student"', $generation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace('[anonuser1]', 'Ann', $generation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace("\n\nFACTS:\n{", "\n\nFACTS:\n[", $generation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace("\n\nLANGUAGE:", "\n\nTONE:", $generation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace('2. Use only', '2. Use mostly', $generation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace('2. Translate only', '2. Translate freely', $translation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace("German (de)", "German\nand more", $translation)));
        $this->assertNull(legacy_ai_entries::kind(str_replace('"blocks"', '"texts"', $translation)));
        $this->assertNull(legacy_ai_entries::kind(''));
    }

    public function test_entries_of_other_plugins_with_the_markers_are_never_listed_or_emptied(): void {
        global $DB;
        $usercontext = (int) \context_user::instance($this->student->id)->id;
        $before = $this->since - 50;
        [$legacy, $legacytext] = $this->entry(self::generation(), (int) $this->student->id, $usercontext, $before);
        [$legacytr, $legacytrtext] = $this->entry(self::translation(), (int) $this->student->id, $usercontext, $before + 1);
        $foreign = [
            // Another plugin with the markers the heuristic up to 0.4.5 looked for (#33).
            'markers' => $this->entry(
                "Rate the essay.\n\nFACTS:\n{\"essay\":1}\n\nOUTPUT FORMAT: respond with JSON only, no other text:\n{}",
                (int) $this->student->id,
                $usercontext,
                $before
            ),
            // The plugin's form, but in another person's user context.
            'othercontext' => $this->entry(
                self::generation(),
                (int) $this->student->id,
                (int) \context_user::instance($this->other->id)->id,
                $before
            ),
            // The plugin's form in a course context: not where 0.4.1 registered its calls.
            'course' => $this->entry(
                self::generation(),
                (int) $this->student->id,
                (int) \context_course::instance(SITEID)->id,
                $before
            ),
            // After the upgrade to 0.4.3: every call of the plugin has a record of origin; one in flight writes it last.
            'late' => $this->entry(self::generation(), (int) $this->student->id, $usercontext, $this->since + 10),
        ];
        // An entry of the plugin with a record of origin is the instance's to empty.
        [$attributed, $attributedtext] = $this->entry(self::generation(), (int) $this->student->id, $usercontext, $before);
        $DB->insert_record('sideline_aicall', (object) ['sidelineid' => 1, 'userid' => $this->student->id,
            'actionid' => $attributed, 'timecreated' => $before]);

        $this->assertSame(['count' => 2, 'complete' => true], array_intersect_key(
            legacy_ai_entries::count(),
            ['count' => 0, 'complete' => 0]
        ));
        $listed = legacy_ai_entries::candidates();
        $this->assertSame([$legacy, $legacytr], array_keys($listed));
        $this->assertSame('generation', $listed[$legacy]->kind);
        $this->assertSame('translation', $listed[$legacytr]->kind);
        $this->assertSame((int) $this->student->id, $listed[$legacy]->userid);
        $this->assertSame(\core_text::strlen(self::generation()), $listed[$legacy]->length);
        $this->assertSame(
            ['registerid', 'textid', 'userid', 'timecreated', 'kind', 'length', 'context', 'sidelineid'],
            array_keys((array) $listed[$legacy]),
            'Nothing of the content'
        );

        // Only the confirmed set: a wrong code empties nothing.
        $this->assertNull(legacy_ai_entries::empty_confirmed('000000000000'));
        $this->assertTrue($this->holds_text($legacytext));
        $code = legacy_ai_entries::code(array_keys($listed));
        $this->assertSame(2, legacy_ai_entries::empty_confirmed($code));
        $this->assertFalse($this->holds_text($legacytext));
        $this->assertFalse($this->holds_text($legacytrtext));
        foreach ($foreign as $name => [, $textid]) {
            $this->assertTrue($this->holds_text($textid), "$name is never touched");
        }
        $this->assertTrue($this->holds_text($attributedtext), 'An attributed entry is left to its instance');
        $this->assertSame([], legacy_ai_entries::candidates(), 'A second run finds nothing');
        $this->assertSame(0, legacy_ai_entries::count()['count']);
        $this->assertSame(0, legacy_ai_entries::empty_confirmed($code), 'Repeating the emptying changes nothing');
    }

    public function test_a_set_that_changed_after_the_listing_is_not_emptied_and_sets_are_emptied_one_by_one(): void {
        $usercontext = (int) \context_user::instance($this->student->id)->id;
        $texts = [];
        for ($i = 0; $i < 5; $i++) {
            $texts[] = $this->entry(self::generation(), (int) $this->student->id, $usercontext, $this->since - 50 + $i)[1];
        }
        $first = legacy_ai_entries::candidates(2);
        $this->assertCount(2, $first);
        $code = legacy_ai_entries::code(array_keys($first));
        // Another administrator emptied one of them meanwhile: the set is no longer the listed one.
        ai_records::empty_texts([$texts[0]]);
        $this->assertNull(legacy_ai_entries::empty_confirmed($code, 2));
        $this->assertTrue($this->holds_text($texts[1]), 'Nothing emptied');
        $this->assertTrue($this->holds_text($texts[2]));

        // Listed again: the next sets, one by one.
        for ($run = 0; $run < 2; $run++) {
            $set = legacy_ai_entries::candidates(2);
            $this->assertCount(2, $set);
            $this->assertSame(2, legacy_ai_entries::empty_confirmed(legacy_ai_entries::code(array_keys($set)), 2));
        }
        foreach ($texts as $textid) {
            $this->assertFalse($this->holds_text($textid));
        }
        $this->assertSame([], legacy_ai_entries::candidates(2));
    }

    public function test_a_site_installed_with_0_4_3_has_none_and_reads_nothing(): void {
        unset_config('aiattributionsince', 'mod_sideline');
        $usercontext = (int) \context_user::instance($this->student->id)->id;
        $this->entry(self::generation(), (int) $this->student->id, $usercontext, time() - 1000);
        $this->assertSame(
            ['count' => 0, 'complete' => true, 'windows' => 0, 'lastid' => 0, 'maxid' => 0, 'legacy' => 0],
            legacy_ai_entries::count()
        );
        $this->assertSame([], legacy_ai_entries::candidates());
    }

    public function test_the_count_reads_windows_of_register_ids_within_its_budget(): void {
        global $DB;
        $usercontext = (int) \context_user::instance($this->student->id)->id;
        [$near] = $this->entry(self::generation(), (int) $this->student->id, $usercontext, $this->since - 50);
        $DB->execute('UPDATE {ai_action_register} SET id = ? WHERE id = ?', [5, $near]);
        // A history beyond three windows: an entry far up in the register.
        [$far] = $this->entry(self::generation(), (int) $this->student->id, $usercontext, $this->since - 40);
        $DB->execute('UPDATE {ai_action_register} SET id = ? WHERE id = ?', [3 * legacy_ai_entries::WINDOW + 5, $far]);

        $count = legacy_ai_entries::count();
        $this->assertSame(2, $count['count']);
        $this->assertTrue($count['complete']);
        $this->assertSame(4, $count['windows'], 'Each query reads one window of register ids');
        $this->assertSame(3 * legacy_ai_entries::WINDOW + 5, $count['lastid']);
        $this->assertCount(2, legacy_ai_entries::candidates());

        // Out of time after the first window: an incomplete count, and the check says so.
        $count = legacy_ai_entries::count(0);
        $this->assertFalse($count['complete']);
        $this->assertSame(1, $count['windows']);
        $this->assertSame(1, $count['count']);
        $results = [];
        foreach (operational_check::run(time(), 0) as [$name, $result, $detail]) {
            $results[$name] = [$result, $detail];
        }
        $this->assertSame(operational_check::WARN, $results['ai entries without instance'][0]);
        $this->assertStringContainsString('at least 1', $results['ai entries without instance'][1]);
    }

    public function test_the_scan_stops_after_the_upgrade(): void {
        global $DB;
        $usercontext = (int) \context_user::instance($this->student->id)->id;
        // A history of a site that kept using AI after the upgrade: a window only with later calls ends the scan.
        [$legacy] = $this->entry(self::generation(), (int) $this->student->id, $usercontext, $this->since - 50);
        $DB->execute('UPDATE {ai_action_register} SET id = ? WHERE id = ?', [5, $legacy]);
        [$late] = $this->entry('Another plugin', (int) $this->student->id, $usercontext, $this->since + 7200);
        $DB->execute('UPDATE {ai_action_register} SET id = ? WHERE id = ?', [legacy_ai_entries::WINDOW + 10, $late]);
        [$later] = $this->entry('Another plugin', (int) $this->student->id, $usercontext, $this->since + 7300);
        $DB->execute('UPDATE {ai_action_register} SET id = ? WHERE id = ?', [5 * legacy_ai_entries::WINDOW + 1, $later]);
        $count = legacy_ai_entries::count();
        $this->assertSame(1, $count['count']);
        $this->assertSame(2, $count['windows'], 'The window after the upgrade is the last one read');
    }

    public function test_a_database_error_is_reported_not_hidden(): void {
        global $DB;
        $check = new \ReflectionMethod(operational_check::class, 'unattributed_ai_entries');
        $this->assertSame($this->since, legacy_ai_entries::since(), 'Settings read before the database fails');
        $realdb = $DB;
        try {
            $DB = $this->getMockBuilder(get_class($realdb))
                ->onlyMethods(['get_record_sql', 'count_records', 'get_manager'])->getMock();
            $DB->method('get_manager')->willReturn($realdb->get_manager());
            $DB->method('get_record_sql')->willThrowException(new \dml_read_exception('timeout'));
            $DB->method('count_records')->willThrowException(new \dml_read_exception('timeout'));
            [, $result, $detail] = $check->invoke(null, 60);
        } finally {
            $DB = $realdb;
        }
        $this->assertSame(operational_check::WARN, $result);
        $this->assertStringContainsString('could not be counted', $detail);
    }
}
