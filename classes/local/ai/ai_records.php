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

/**
 * Which entries of Moodle's AI subsystem an instance made for a learner, and emptying exactly these.
 *
 * The plugin registers its AI calls in the learner's user context (core_text_generator), so that teachers
 * do not see in the AI usage report who uses the coach. Other plugins and other instances may register calls
 * in the same context, and the subsystem's privacy API can only empty all of them. So every call of the plugin
 * records the id of the entry it caused (table sideline_aicall), and a withdrawal empties only those.
 *
 * Attribution: while the call runs, the person's AI lock of this plugin is held, so no other instance makes a
 * call for the same person at the same time. The entry is the one created after the call started, for this
 * person and context, successful, with exactly the prompt that was sent and the provider's id of the answer. Only a
 * call with a successful answer is attributed (attribute()).
 *
 * Emptying: the same fields that the subsystem's own privacy provider empties
 * (core_ai\privacy\provider::delete_data_for_user(): prompt, responseid, fingerprint, generatedcontent of
 * ai_action_generate_text), limited to the recorded entries. The subsystem has no API to empty a single entry.
 * The register row itself, with time, provider and token numbers, stays, as it does after the subsystem's own
 * deletion. The person's acceptance of the AI policy is not touched.
 *
 * Records of origin of two kinds (field origin, #35): "call", written by the call itself from its answer, and
 * "legacy", written by the upgrade from a release before 0.4.1 from the prompt's form alone, which does not
 * establish the origin. Withdrawal, retention and the deletion of an instance empty only entries of the first kind.
 * Entries of the second kind are emptied only as a set the administrator confirmed (legacy_ai_entries, D3d); a
 * request through the privacy API removes their records of origin, and the AI subsystem's own privacy provider,
 * part of the same request, deletes the entries.
 *
 * @package    mod_sideline
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_records {
    /** @var string[] Fields that hold text of the person, as emptied by the subsystem's privacy provider. */
    public const TEXT_FIELDS = ['prompt', 'responseid', 'fingerprint', 'generatedcontent'];

    /** @var int Seconds to wait for a running AI call of the same person in another instance. */
    public const LOCK_TIMEOUT = 20;

    /** @var int Ids per query. */
    private const CHUNK = 500;

    /**
     * Whether a prompt has the complete form of this plugin's prompts (legacy_ai_entries::kind(), unchanged since
     * 0.2.0): the whole rules block, the sections in their order, and the whole output instruction.
     *
     * @param string $prompt Prompt as the AI subsystem stored it.
     * @return bool
     */
    public static function is_plugin_prompt(string $prompt): bool {
        return legacy_ai_entries::kind($prompt) !== null;
    }

    /**
     * The AI lock of a person: one AI call of the plugin per person at a time.
     *
     * @param int $userid User id.
     * @return \core\lock\lock|false
     */
    public static function lock(int $userid) {
        return \core\lock\lock_config::get_lock_factory('mod_sideline')->get_lock('ai_' . $userid, self::LOCK_TIMEOUT);
    }

    /**
     * The highest id of the subsystem's register before a call.
     *
     * @return int
     */
    public static function last_id(): int {
        global $DB;

        return (int) $DB->get_field_sql('SELECT MAX(id) FROM {ai_action_register}');
    }

    /**
     * Record the entry of a successful call: after $after, for this person and context, successful, with this prompt
     * and with the provider's id of this answer.
     *
     * Only for a successful answer (core_text_generator::generate()): core stores the entry of a provider before it
     * returns the provider's answer, so the own entry is certainly among the candidates. The lock of the person
     * (lock()) keeps the plugin's own calls apart, but not those of another plugin: a call of another plugin for the
     * same person in the same context with the very same prompt can be registered in the same moment. The answer
     * id tells them apart; when it does not (several entries still match), nothing is recorded (fail-closed).
     *
     * A call without a successful answer is never attributed (#32): after an exception or a failed answer the own
     * entry may be missing or failed, and a single entry of another plugin with the same prompt would be taken for
     * it. The prompts of such failed calls stay with the subsystem like those of another plugin; the person's own
     * data request through Moodle's privacy API (core_ai) still reaches them (docs/privacy/DATENSCHUTZ.md).
     *
     * @param int $sidelineid Instance id.
     * @param int $userid User id.
     * @param int $contextid Context the call was registered in.
     * @param int $after Highest register id before the call.
     * @param string $prompt Prompt that was sent.
     * @param int $now Current time.
     * @param string $responseid The provider's id of the answer ('' when the provider gave none).
     * @return int Number of recorded entries (0 or 1).
     */
    public static function attribute(
        int $sidelineid,
        int $userid,
        int $contextid,
        int $after,
        string $prompt,
        int $now,
        string $responseid,
    ): int {
        global $DB;

        $rows = $DB->get_records_sql(
            "SELECT r.id, t.prompt, t.responseid
               FROM {ai_action_register} r
               JOIN {ai_action_generate_text} t ON t.id = r.actionid
              WHERE r.actionname = :action AND r.userid = :userid AND r.contextid = :contextid AND r.id > :after
                AND r.success = 1",
            ['action' => 'generate_text', 'userid' => $userid, 'contextid' => $contextid, 'after' => $after]
        );
        $matches = array_filter($rows, static fn($row): bool => (string) $row->prompt === $prompt
            && (string) $row->responseid === $responseid);
        $matches = array_filter(
            $matches,
            static fn($row): bool => !$DB->record_exists('sideline_aicall', ['actionid' => $row->id])
        );
        if (count($matches) !== 1) {
            debugging('mod_sideline: the entry of an AI call was ' . ($matches ? 'not unique' : 'not found')
                . '; it is not recorded and cannot be emptied on withdrawal.', DEBUG_DEVELOPER);
            return 0;
        }
        $DB->insert_record('sideline_aicall', (object) ['sidelineid' => $sidelineid, 'userid' => $userid,
            'actionid' => reset($matches)->id, 'timecreated' => $now], false);
        return 1;
    }

    /** @var string Origin recorded by the call itself. */
    public const ORIGIN_CALL = 'call';

    /** @var string Origin inferred by the upgrade from a release before 0.4.1, not established (#35). */
    public const ORIGIN_LEGACY = 'legacy';

    /**
     * Empty what the subsystem kept of an instance's calls, for some people or for everybody: withdrawal and
     * deletion of the instance.
     *
     * Only entries whose origin the call recorded itself; those of the upgrade from a release before 0.4.1 stay,
     * with their records of origin, for the administrator's decision (#35). Idempotent: the records of origin are
     * deleted with it, a second call finds nothing.
     *
     * @param int $sidelineid Instance id.
     * @param int[]|null $userids Users, or null for every user of the instance.
     */
    public static function forget(int $sidelineid, ?array $userids = null): void {
        $where = self::instance_select($sidelineid, $userids);
        if ($where !== null) {
            self::forget_select($where[0] . ' AND origin = :origin', $where[1] + ['origin' => self::ORIGIN_CALL]);
        }
    }

    /**
     * A request through the privacy API (export and deletion of the plugin's data): as forget(), and the records of
     * origin of entries from before 0.4.1 are deleted as well, without emptying the entries. They are the
     * subsystem's data; its own privacy provider is part of the same request and deletes them for the same people
     * and contexts (#35).
     *
     * @param int $sidelineid Instance id.
     * @param int[]|null $userids Users, or null for every user of the instance.
     */
    public static function forget_for_privacy_request(int $sidelineid, ?array $userids = null): void {
        global $DB;

        self::forget($sidelineid, $userids);
        $where = self::instance_select($sidelineid, $userids);
        if ($where !== null) {
            $DB->delete_records_select('sideline_aicall', $where[0], $where[1]);
        }
    }

    /**
     * Retention: empty what the subsystem kept of the plugin's calls older than a moment, in every instance.
     *
     * Only entries whose origin the call recorded itself (#35). The subsystem itself never deletes. The register
     * rows (time, provider, tokens) stay, as after its own deletion.
     *
     * @param int $before Calls attributed before this time.
     * @return int Number of emptied entries.
     */
    public static function forget_older_than(int $before): int {
        return self::forget_select('timecreated < :before AND origin = :origin', ['before' => $before,
            'origin' => self::ORIGIN_CALL]);
    }

    /**
     * Condition on sideline_aicall for an instance and some or all of its users.
     *
     * @param int $sidelineid Instance id.
     * @param int[]|null $userids Users, or null for every user.
     * @return array|null [select, params], or null for an empty list of users.
     */
    private static function instance_select(int $sidelineid, ?array $userids): ?array {
        global $DB;

        $select = 'sidelineid = :sid';
        $params = ['sid' => $sidelineid];
        if ($userids !== null) {
            $userids = array_values(array_unique(array_map('intval', $userids)));
            if (!$userids) {
                return null;
            }
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $select .= " AND userid $insql";
            $params += $inparams;
        }
        return [$select, $params];
    }

    /**
     * Empty the entries of the records of origin that match, then delete exactly these records.
     *
     * @param string $select Condition on sideline_aicall.
     * @param array $params Parameters.
     * @return int Number of emptied entries.
     */
    private static function forget_select(string $select, array $params): int {
        global $DB;

        $origins = $DB->get_records_select_menu('sideline_aicall', $select, $params, '', 'id, actionid');
        if (!$origins) {
            return 0;
        }
        if (!self::text_fields()) {
            // Nothing can be emptied: keep the records of origin, so that a later request still finds the entries.
            debugging('mod_sideline: the text fields of the AI subsystem are unknown; nothing was emptied.', DEBUG_DEVELOPER);
            return 0;
        }
        $count = 0;
        foreach (array_chunk(array_values($origins), self::CHUNK) as $chunk) {
            [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $textids = $DB->get_fieldset_select(
                'ai_action_register',
                'actionid',
                "actionname = :action AND id $insql",
                $inparams + ['action' => 'generate_text']
            );
            $count += self::empty_texts(array_map('intval', $textids));
        }
        // Exactly the records read above: a call attributed meanwhile keeps its record (its generation checks the
        // consent after attributing and empties its entry itself).
        foreach (array_chunk(array_keys($origins), self::CHUNK) as $chunk) {
            $DB->delete_records_list('sideline_aicall', 'id', $chunk);
        }
        return $count;
    }

    /**
     * The fields of ai_action_generate_text that hold text of the person, on this Moodle version.
     *
     * @return string[]
     */
    private static function text_fields(): array {
        global $DB;

        if (!$DB->get_manager()->table_exists('ai_action_generate_text')) {
            return [];
        }
        return array_values(array_intersect(self::TEXT_FIELDS, array_keys($DB->get_columns('ai_action_generate_text'))));
    }

    /**
     * Empty the text fields of entries of ai_action_generate_text: only for entries of the plugin, attributed
     * (forget_select()) or confirmed by the administrator (legacy_ai_entries::empty_confirmed()).
     *
     * @param int[] $textids Ids in ai_action_generate_text.
     * @return int Number of entries.
     */
    public static function empty_texts(array $textids): int {
        global $DB;

        $fields = self::text_fields();
        if (!$textids || !$fields) {
            return 0;
        }
        $set = implode(', ', array_map(static fn(string $f): string => "$f = ''", $fields));
        foreach (array_chunk($textids, self::CHUNK) as $chunk) {
            [$textsql, $textparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $DB->execute("UPDATE {ai_action_generate_text} SET $set WHERE id $textsql", $textparams);
        }
        return count($textids);
    }
}
