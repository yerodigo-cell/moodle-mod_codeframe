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
 * External service for tracking time spent viewing a codeframe activity.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_codeframe\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
if (file_exists($CFG->libdir . '/externallib.php')) {
    require_once($CFG->libdir . '/externallib.php');
}

if (class_exists('core_external\external_api')) {
    if (!class_exists('mod_codeframe\external\track_time_external_api', false)) {
        class_alias('core_external\external_api', 'mod_codeframe\external\track_time_external_api');
        class_alias('core_external\external_function_parameters', 'mod_codeframe\external\track_time_external_function_parameters');
        class_alias('core_external\external_value', 'mod_codeframe\external\track_time_external_value');
        class_alias('core_external\external_single_structure', 'mod_codeframe\external\track_time_external_single_structure');
    }
} else if (!class_exists('mod_codeframe\external\track_time_external_api', false)) {
    class_alias('external_api', 'mod_codeframe\external\track_time_external_api');
    class_alias('external_function_parameters', 'mod_codeframe\external\track_time_external_function_parameters');
    class_alias('external_value', 'mod_codeframe\external\track_time_external_value');
    class_alias('external_single_structure', 'mod_codeframe\external\track_time_external_single_structure');
}

/**
 * External service for tracking time spent viewing a codeframe activity.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class track_time extends track_time_external_api {
    /**
     * Parameters for track_time.
     *
     * @return track_time_external_function_parameters
     */
    public static function execute_parameters() {
        return new track_time_external_function_parameters([
            'cmid' => new track_time_external_value(PARAM_INT, 'Course module ID'),
        ]);
    }

    /**
     * Execute the track time ping safely under a per-user/activity lock.
     *
     * @param int $cmid
     * @return array
     */
    public static function execute($cmid) {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
        ]);
        $cmid = (int)$params['cmid'];

        $cm = get_coursemodule_from_id('codeframe', $cmid, 0, false, MUST_EXIST);

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/codeframe:view', $context);

        $lockfactory = \core\lock\lock_config::get_lock_factory('mod_codeframe_time');
        $lock = $lockfactory->get_lock("cm_{$cmid}_u_{$USER->id}", 5);
        if (!$lock) {
            return ['status' => 'busy'];
        }

        try {
            if (method_exists($DB, 'mark_tables_for_primary')) {
                $DB->mark_tables_for_primary('codeframe_time');
            }

            $now = time();
            $pinginterval = 30; // Max gap in seconds to be considered the same active session.
            $record = $DB->get_record('codeframe_time', ['cmid' => $cmid, 'userid' => $USER->id]);

            if (!$record) {
                $newrecord = new \stdClass();
                $newrecord->cmid = $cmid;
                $newrecord->userid = $USER->id;
                $newrecord->time_started = $now;
                $newrecord->last_session_duration = 10;
                $newrecord->total_duration = 10;
                $newrecord->last_ping = $now;
                $DB->insert_record('codeframe_time', $newrecord);
            } else {
                $timesincelastping = max(0, $now - (int)$record->last_ping);
                if ($timesincelastping > 0) {
                    $totalduration = isset($record->total_duration)
                        ? (int)$record->total_duration
                        : (int)$record->last_session_duration;
                    $timestarted = (!empty($record->time_started))
                        ? (int)$record->time_started
                        : (int)$record->last_ping;

                    if ($timesincelastping > $pinginterval) {
                        $lastsession = 10;
                        $totalduration += 10;
                    } else {
                        $lastsession = (int)$record->last_session_duration + $timesincelastping;
                        $totalduration += $timesincelastping;
                    }

                    $update = new \stdClass();
                    $update->id = $record->id;
                    $update->time_started = $timestarted;
                    $update->last_session_duration = $lastsession;
                    $update->total_duration = $totalduration;
                    $update->last_ping = $now;
                    $DB->update_record('codeframe_time', $update);
                }
            }
        } finally {
            $lock->release();
        }

        return ['status' => 'ok'];
    }

    /**
     * Return structure for track_time.
     *
     * @return track_time_external_single_structure
     */
    public static function execute_returns() {
        return new track_time_external_single_structure([
            'status' => new track_time_external_value(PARAM_ALPHA, 'Status ok or busy'),
        ]);
    }
}
