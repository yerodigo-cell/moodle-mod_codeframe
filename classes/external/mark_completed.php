<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * External function for marking a Codeframe activity as complete.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_codeframe\external;

defined('MOODLE_INTERNAL') || die();

// Ensure legacy library is loaded for Moodle < 4.2.
global $CFG;
if (file_exists($CFG->libdir . '/externallib.php')) {
    require_once($CFG->libdir . '/externallib.php');
}

// Create version-agnostic aliases in our namespace.
if (class_exists('core_external\external_api')) {
    class_alias('core_external\external_api', 'mod_codeframe\external\codeframe_external_api');
    class_alias('core_external\external_function_parameters', 'mod_codeframe\external\codeframe_external_function_parameters');
    class_alias('core_external\external_value', 'mod_codeframe\external\codeframe_external_value');
    class_alias('core_external\external_single_structure', 'mod_codeframe\external\codeframe_external_single_structure');
} else {
    class_alias('external_api', 'mod_codeframe\external\codeframe_external_api');
    class_alias('external_function_parameters', 'mod_codeframe\external\codeframe_external_function_parameters');
    class_alias('external_value', 'mod_codeframe\external\codeframe_external_value');
    class_alias('external_single_structure', 'mod_codeframe\external\codeframe_external_single_structure');
}

/**
 * External function mod_codeframe_mark_completed.
 *
 * Flow:
 *  1. Validate & clean parameters.
 *  2. Verify context and capability.
 *  3. Insert/update a row in mdl_codeframe_completion (our tracking table).
 *  4. Call completion_info::update_state() — Moodle will now call
 *     custom_completion::get_state(), find the row we just wrote, and
 *     persist COMPLETION_COMPLETE to mdl_course_modules_completion.
 */
class mark_completed extends codeframe_external_api {
    /**
     * Describe accepted parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new codeframe_external_function_parameters([
            'cmid'     => new codeframe_external_value(PARAM_INT, 'Course module ID of the activity.', VALUE_REQUIRED),
            'courseid' => new codeframe_external_value(PARAM_INT, 'Course ID.', VALUE_REQUIRED),
        ]);
    }

    /**
     * Mark the activity as completed for the current user.
     *
     * @param int $cmid
     * @param int $courseid
     * @return array
     * @throws \moodle_exception
     */
    public static function execute(int $cmid, int $courseid): array {
        global $DB, $USER;

        // 1. Validate and clean parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid'     => $cmid,
            'courseid' => $courseid,
        ]);

        // 2. Fetch records and validate context.
        $cm     = get_coursemodule_from_id('codeframe', $params['cmid'], $params['courseid'], false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/codeframe:view', $context);

        // 3. Check completion is enabled for this module.
        $completion = new \completion_info($course);

        if (!$completion->is_enabled($cm)) {
            return [
                'status'  => false,
                'message' => get_string('error_completion_not_enabled', 'mod_codeframe'),
            ];
        }

        // 4. Serialize check-then-insert per (cmid, userid) using Moodle's Lock API
        // to prevent duplicate-key dml_write_exception races across concurrent sessions.
        $lockfactory = \core\lock\lock_config::get_lock_factory('mod_codeframe_completion');
        $lock = $lockfactory->get_lock("cm_{$cm->id}_u_{$USER->id}", 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout', 'error');
        }

        $alreadycompleted = false;
        try {
            if (method_exists($DB, 'mark_tables_for_primary')) {
                $DB->mark_tables_for_primary('codeframe_completion');
                $DB->mark_tables_for_primary('codeframe_time');
            }

            $existing = $DB->get_record('codeframe_completion', [
                'cmid'   => $cm->id,
                'userid' => $USER->id,
            ]);

            if ($existing) {
                $alreadycompleted = true;
            } else {
                $record = new \stdClass();
                $record->cmid          = $cm->id;
                $record->userid        = $USER->id;
                $record->timecompleted = time();

                $timetrack = $DB->get_record('codeframe_time', ['cmid' => $cm->id, 'userid' => $USER->id]);
                $record->time_spent = 0;
                if ($timetrack) {
                    $record->time_spent = isset($timetrack->total_duration)
                        ? (int)$timetrack->total_duration
                        : (int)$timetrack->last_session_duration;
                }

                $DB->insert_record('codeframe_completion', $record);
            }

            \mod_codeframe\completion\custom_completion::reset_cache((int)$cm->id, (int)$USER->id);
        } finally {
            $lock->release();
        }

        // 5. Update viewed status and trigger Moodle's completion engine AFTER releasing the lock.
        $completion->set_module_viewed($cm);
        $completion->update_state($cm, COMPLETION_COMPLETE, $USER->id);

        return [
            'status'  => true,
            'message' => get_string($alreadycompleted ? 'already_completed' : 'success_completed', 'mod_codeframe'),
        ];
    }

    /**
     * Describe the return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new codeframe_external_single_structure([
            'status'  => new codeframe_external_value(PARAM_BOOL, 'True if the activity was marked complete.'),
            'message' => new codeframe_external_value(PARAM_TEXT, 'Feedback message.'),
        ]);
    }
}
