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

use core_privacy\local\request\approved_contextlist;
use mod_sideline\local\consent\consent_manager;
use mod_sideline\local\privacy\operational_check;
use mod_sideline\privacy\provider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/sideline/db/upgrade.php');
require_once($CFG->dirroot . '/mod/sideline/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(ai_records::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(legacy_ai_entries::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
/**
 * Records of origin that the upgrade from a release before 0.4.1 inferred from the prompt's form (issue #35): two
 * entries of exactly the same form in the activity's context, one of the coach and one of another placement, cannot
 * be told apart. Neither withdrawal, nor retention, nor the deletion of the instance empties them; a call of today
 * with an established origin is emptied as before; the administrator decides about the others (D3d).
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_sideline\local\ai\ai_records
 * @covers \mod_sideline\local\ai\legacy_ai_entries
 * @covers \mod_sideline\privacy\provider
 */
final class legacy_origin_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;
    /** @var \stdClass Learner. */
    private \stdClass $student;
    /** @var \stdClass Instance. */
    private \stdClass $sideline;
    /** @var int[] Text ids: own, foreign (same form), editor, today. */
    private array $texts = [];
    /** @var int[] Register ids, same keys. */
    private array $registers = [];

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->student = $gen->create_and_enrol($this->course, 'student');
        $this->sideline = $gen->create_module('sideline', ['course' => $this->course->id, 'aienabled' => 1]);
        set_config('aiattributionsince', time() - 10, 'mod_sideline');
        $module = (int) \context_module::instance($this->sideline->cmid)->id;
        $prompt = (new prompt_builder())->build(new pseudonymizer([], 'Ann', '%d', time()), 'mentor', 'en');
        $old = time() - 400 * DAYSECS;
        // As releases before 0.4.1 registered the coach's call; another placement with exactly the same prompt; a
        // call of the text editor while a teacher edits the activity.
        $this->entry('own', $prompt, $module, $old, 'aiprovider_openai');
        $this->entry('foreign', $prompt, $module, $old + 1, 'aiprovider_other');
        $this->entry('editor', 'Improve the description of this activity.', $module, $old + 2, 'aiprovider_openai');
        // A call of today, registered in the user context, whose origin the call itself recorded.
        $this->entry(
            'today',
            $prompt . ' ',
            (int) \context_user::instance($this->student->id)->id,
            time() - 5,
            'aiprovider_openai',
            'answer-today'
        );
        $this->assertSame(1, ai_records::attribute(
            (int) $this->sideline->id,
            (int) $this->student->id,
            (int) \context_user::instance($this->student->id)->id,
            $this->registers['editor'],
            $prompt . ' ',
            time() - 5,
            'answer-today'
        ));
    }

    /**
     * An entry of the AI subsystem.
     *
     * @param string $name Key.
     * @param string $prompt Prompt.
     * @param int $contextid Context.
     * @param int $time Time.
     * @param string $provider Provider.
     * @param string $responseid Answer id.
     */
    private function entry(
        string $name,
        string $prompt,
        int $contextid,
        int $time,
        string $provider,
        string $responseid = 'r'
    ): void {
        global $DB;
        $this->texts[$name] = (int) $DB->insert_record('ai_action_generate_text', (object) ['prompt' => $prompt,
            'responseid' => $responseid, 'fingerprint' => 'f', 'generatedcontent' => 'Answer ' . $name]);
        $register = ['actionname' => 'generate_text', 'actionid' => $this->texts[$name], 'success' => 1,
            'userid' => $this->student->id, 'contextid' => $contextid, 'provider' => $provider, 'timecreated' => $time,
            'timecompleted' => $time];
        if (array_key_exists('courseid', $DB->get_columns('ai_action_register'))) {
            $register['courseid'] = $this->course->id;
        }
        $this->registers[$name] = (int) $DB->insert_record('ai_action_register', (object) $register);
    }

    /**
     * Whether an entry still holds its prompt and answer.
     *
     * @param string $name Key.
     * @return bool
     */
    private function holds_text(string $name): bool {
        global $DB;
        $row = $DB->get_record('ai_action_generate_text', ['id' => $this->texts[$name]], '*', MUST_EXIST);
        return (string) $row->prompt !== '' && (string) $row->generatedcontent !== '';
    }

    /**
     * Origins recorded, by key.
     *
     * @return string[]
     */
    private function origins(): array {
        global $DB;
        $byregister = $DB->get_records_menu('sideline_aicall', null, '', 'actionid, origin');
        $origins = [];
        foreach ($this->registers as $name => $id) {
            if (isset($byregister[$id])) {
                $origins[$name] = $byregister[$id];
            }
        }
        return $origins;
    }

    /**
     * The state of a site that ran step 2026110302 with 0.4.3 to 0.4.6: the records written without the field
     * origin (its default "call"), then the step of 0.4.7.
     */
    private function upgrade_as_already_migrated(): void {
        global $DB;
        mod_sideline_upgrade_attribute_ai_calls();
        $DB->set_field('sideline_aicall', 'origin', ai_records::ORIGIN_CALL, []);
        $this->assertSame(2, mod_sideline_upgrade_mark_legacy_origins());
    }

    public function test_the_upgrade_marks_inferred_origins_on_new_and_already_migrated_sites(): void {
        global $DB;
        // An upgrade from before 0.4.1 to this release: step 2026110302 writes the records as "legacy" at once.
        mod_sideline_upgrade_attribute_ai_calls();
        $this->assertSame(['own' => 'legacy', 'foreign' => 'legacy', 'today' => 'call'], $this->origins());
        $this->assertSame(0, mod_sideline_upgrade_mark_legacy_origins(), 'Nothing left to mark');

        // A site that ran step 2026110302 before 0.4.7: the records have the default; step 2026123100 marks them.
        $DB->delete_records_select('sideline_aicall', 'actionid <> ?', [$this->registers['today']]);
        $this->upgrade_as_already_migrated();
        $this->assertSame(['own' => 'legacy', 'foreign' => 'legacy', 'today' => 'call'], $this->origins());
        // Repeated (an interrupted upgrade): unchanged.
        mod_sideline_upgrade_attribute_ai_calls();
        $this->assertSame(0, mod_sideline_upgrade_mark_legacy_origins());
        $this->assertSame(3, $DB->count_records('sideline_aicall'));
    }

    public function test_withdrawal_retention_and_deletion_of_the_instance_leave_inferred_entries(): void {
        global $DB;
        $this->upgrade_as_already_migrated();
        $context = (int) \context_module::instance($this->sideline->cmid)->id;
        $sideline = $DB->get_record('sideline', ['id' => $this->sideline->id]);

        // Withdrawal, twice.
        consent_manager::record_decision($sideline, (int) $this->student->id, true, $context, time());
        consent_manager::record_decision($sideline, (int) $this->student->id, false, $context, time());
        $this->assertFalse($this->holds_text('today'), 'The call of today is emptied');
        foreach (['own', 'foreign', 'editor'] as $name) {
            $this->assertTrue($this->holds_text($name), "$name is kept");
        }
        $this->assertSame(['own' => 'legacy', 'foreign' => 'legacy'], $this->origins());
        consent_manager::record_decision($sideline, (int) $this->student->id, false, $context, time());
        $this->assertSame(['own' => 'legacy', 'foreign' => 'legacy'], $this->origins(), 'Repeated: unchanged');

        // Retention: the records are 400 days old, the period 90 days.
        set_config('airetentiondays', 90, 'mod_sideline');
        ob_start();
        (new \mod_sideline\task\purge_cache())->execute();
        ob_end_clean();
        $this->assertTrue($this->holds_text('own'));
        $this->assertTrue($this->holds_text('foreign'));

        // Deletion of the instance: the records stay, for the administrator's decision.
        sideline_delete_instance((int) $this->sideline->id);
        $this->assertTrue($this->holds_text('own'));
        $this->assertTrue($this->holds_text('foreign'));
        $this->assertSame(['own' => 'legacy', 'foreign' => 'legacy'], $this->origins());

        // The operational check reports them; the administrator lists and decides (D3d).
        $count = legacy_ai_entries::count();
        $this->assertSame(2, $count['legacy']);
        $listed = legacy_ai_entries::candidates();
        $this->assertSame([$this->registers['own'], $this->registers['foreign']], array_keys($listed));
        $this->assertSame('activity', $listed[$this->registers['foreign']]->context);
        $this->assertSame('generation', $listed[$this->registers['foreign']]->kind, 'Indistinguishable by form');
        $this->assertSame((int) $this->sideline->id, $listed[$this->registers['own']]->sidelineid);
        $this->assertNull(legacy_ai_entries::empty_confirmed('000000000000'));
        $this->assertTrue($this->holds_text('own'));
        $this->assertSame(2, legacy_ai_entries::empty_confirmed(legacy_ai_entries::code(array_keys($listed))));
        $this->assertFalse($this->holds_text('own'));
        $this->assertFalse($this->holds_text('foreign'));
        $this->assertTrue($this->holds_text('editor'));
        $this->assertSame([], $this->origins());
        $this->assertSame([], legacy_ai_entries::candidates(), 'A second run finds nothing');
        $results = [];
        foreach (operational_check::run(time()) as [$name, $result]) {
            $results[$name] = $result;
        }
        $this->assertSame(operational_check::OK, $results['ai entries without instance']);
    }

    public function test_keeping_forgets_the_inferred_origin_and_leaves_the_entries(): void {
        $this->upgrade_as_already_migrated();
        $listed = legacy_ai_entries::candidates();
        $this->assertNull(legacy_ai_entries::keep_confirmed('000000000000'));
        $this->assertSame(['own' => 'legacy', 'foreign' => 'legacy', 'today' => 'call'], $this->origins());
        $this->assertSame(2, legacy_ai_entries::keep_confirmed(legacy_ai_entries::code(array_keys($listed))));
        $this->assertSame(['today' => 'call'], $this->origins());
        foreach (['own', 'foreign', 'editor', 'today'] as $name) {
            $this->assertTrue($this->holds_text($name), "$name is kept");
        }
        $this->assertSame(0, legacy_ai_entries::count()['legacy']);
        $this->assertSame([], legacy_ai_entries::candidates());
    }

    public function test_a_privacy_request_removes_inferred_records_and_leaves_the_entries_to_the_subsystem(): void {
        $this->upgrade_as_already_migrated();
        $context = \context_module::instance($this->sideline->cmid);
        provider::delete_data_for_user(new approved_contextlist($this->student, 'mod_sideline', [$context->id]));
        $this->assertFalse($this->holds_text('today'), 'An established origin: emptied by the plugin');
        $this->assertTrue($this->holds_text('own'), 'Inferred: the subsystem\'s own provider deletes it in the request');
        $this->assertTrue($this->holds_text('foreign'));
        $this->assertSame([], $this->origins(), 'No record of the person stays with the plugin');
    }
}
