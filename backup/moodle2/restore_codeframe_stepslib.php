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
 * Restore steps for the Codeframe module.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Restore structure step class.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_codeframe_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the structure of the restore.
     *
     * @return array The structure.
     */
    protected function define_structure() {
        $paths = [];
        $paths[] = new restore_path_element('codeframe', '/activity/codeframe');
        $paths[] = new restore_path_element(
            'codeframe_completion',
            '/activity/codeframe/codeframe_completions/codeframe_completion'
        );
        $paths[] = new restore_path_element(
            'codeframe_time',
            '/activity/codeframe/codeframe_times/codeframe_time'
        );

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Process the codeframe record.
     *
     * @param array $data The data.
     */
    protected function process_codeframe($data) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/codeframe/lib.php');

        $data = (object)$data;
        $oldid = $data->id;
        $data->course = $this->get_courseid();

        if (!empty($data->embedcode) && codeframe_build_embed_html((string)$data->embedcode) === '') {
            $data->embedcode = '';
        }

        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        $newitemid = $DB->insert_record('codeframe', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Process the codeframe_completion record.
     *
     * @param array $data The data.
     */
    protected function process_codeframe_completion($data) {
        global $DB;

        $data = (object)$data;
        $data->cmid = $this->task->get_moduleid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        // Only insert if the user was mapped successfully and not already restored.
        if ($data->userid && !$DB->record_exists('codeframe_completion', ['cmid' => $data->cmid, 'userid' => $data->userid])) {
            $data->timecompleted = $this->apply_date_offset($data->timecompleted);
            $data->time_spent = isset($data->time_spent) ? (int)$data->time_spent : 0;
            $DB->insert_record('codeframe_completion', $data);
        }
    }

    /**
     * Process the codeframe_time record.
     *
     * @param array $data The data.
     */
    protected function process_codeframe_time($data) {
        global $DB;

        $data = (object)$data;
        $data->cmid = $this->task->get_moduleid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        if ($data->userid && !$DB->record_exists('codeframe_time', ['cmid' => $data->cmid, 'userid' => $data->userid])) {
            $data->time_started = !empty($data->time_started) ? $this->apply_date_offset($data->time_started) : 0;
            $data->last_ping = !empty($data->last_ping) ? $this->apply_date_offset($data->last_ping) : 0;
            $data->last_session_duration = isset($data->last_session_duration) ? (int)$data->last_session_duration : 0;
            $data->total_duration = isset($data->total_duration) ? (int)$data->total_duration : 0;
            $DB->insert_record('codeframe_time', $data);
        }
    }

    /**
     * Actions to execute after the restore is completed.
     */
    protected function after_execute() {
        // Add related files, e.g. the HTML package.
        $this->add_related_files('mod_codeframe', 'intro', null);
        $this->add_related_files('mod_codeframe', 'content', 'codeframe');
    }
}
