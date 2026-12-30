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
 * Settings form for the Codeframe activity module.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');
require_once(__DIR__ . '/lib.php');

/**
 * Settings form class for Codeframe.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_codeframe_mod_form extends moodleform_mod {
    /**
     * Define the form elements.
     */
    public function definition() {
        global $CFG;

        $mform = $this->_form;

        // General section.
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Name.
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_RAW);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        // Introduction / Description.
        $this->standard_intro_elements();

        // Codeframe settings section.
        $mform->addElement('header', 'codeframe_settings', get_string('pluginadministration', 'mod_codeframe'));
        $mform->setExpanded('codeframe_settings');

        // Presentation URL — teacher only needs to paste a plain link.
        $mform->addElement(
            'text',
            'embedcode',
            get_string('embedcode', 'mod_codeframe'),
            ['size' => '80', 'placeholder' => 'https://example.com/my-presentation']
        );
        // PARAM_RAW preserves backward-compat with existing activities that
        // stored raw iframe HTML before this change.
        $mform->setType('embedcode', PARAM_RAW);
        $mform->addHelpButton('embedcode', 'embedcode', 'mod_codeframe');

        // Filemanager for local HTML5 slide/presentation code files.
        $acceptedtypes = [
            '.html', '.htm', '.css', '.js', '.mjs', '.json', '.xml', '.txt', '.csv', '.md',
            '.woff', '.woff2', '.ttf', '.otf', '.eot', '.svg', '.png', '.jpg', '.jpeg', '.gif',
            '.webp', '.avif', '.ico', '.mp3', '.wav', '.ogg', '.m4a', '.mp4', '.webm', '.ogv',
            '.pdf', '.zip', '.glb', '.gltf', '.bin', '.wasm', '.webmanifest',
        ];
        $mform->addElement(
            'filemanager',
            'files',
            get_string('uploadfiles', 'mod_codeframe'),
            null,
            ['subdirs' => 1, 'accepted_types' => $acceptedtypes]
        );
        $mform->addHelpButton('files', 'uploadfiles', 'mod_codeframe');

        // Aspect Ratio.
        $aspectoptions = [
            '16:9' => get_string('aspectratio_16_9', 'mod_codeframe'),
            '4:3'  => get_string('aspectratio_4_3', 'mod_codeframe'),
            '1:1'  => get_string('aspectratio_1_1', 'mod_codeframe'),
            '3:4'  => get_string('aspectratio_3_4', 'mod_codeframe'),
            '9:16' => get_string('aspectratio_9_16', 'mod_codeframe'),
            'auto' => get_string('aspectratio_auto', 'mod_codeframe'),
        ];
        $mform->addElement('select', 'aspectratio', get_string('aspectratio', 'mod_codeframe'), $aspectoptions);
        $mform->setDefault('aspectratio', '16:9');
        $mform->addHelpButton('aspectratio', 'aspectratio', 'mod_codeframe');

        // Completion info notice (right below the inputs).
        if (!empty($this->_cm) && !empty($this->_instance)) {
            $uniqueurl = codeframe_get_finish_url((int)$this->_cm->id, (int)$this->_instance)->out(false);
            $infotext = get_string('completioninfo_unique', 'mod_codeframe', s($uniqueurl));
        } else {
            $infotext = get_string('completioninfo', 'mod_codeframe', $CFG->wwwroot);
        }
        $mform->addElement(
            'static',
            'completioninfo',
            '',
            html_writer::div(
                $infotext,
                '',
                ['class' => 'alert alert-info mt-2 p-3']
            )
        );

        // Standard Moodle module settings (groups, availability, completion).
        $this->standard_coursemodule_elements();

        // Standard save buttons.
        $this->add_action_buttons();
    }

    /**
     * Custom form validation.
     * Ensure the teacher provided either a remote URL or uploaded files.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $USER;
        $errors = parent::validation($data, $files);

        $hasfiles = false;
        if (!empty($data['files'])) {
            $usercontext = context_user::instance($USER->id);
            $fs = get_file_storage();
            $draftfiles = $fs->get_area_files(
                $usercontext->id,
                'user',
                'draft',
                $data['files'],
                'id',
                false
            );
            foreach ($draftfiles as $file) {
                if (!$file->is_directory()) {
                    $hasfiles = true;
                    break;
                }
            }
        }

        $embedcode = isset($data['embedcode']) ? trim((string)$data['embedcode']) : '';
        if ($embedcode !== '' && codeframe_build_embed_html($embedcode) === '') {
            $errors['embedcode'] = get_string('error_invalid_url', 'mod_codeframe');
        }

        if ($embedcode === '' && !$hasfiles) {
            $msg = get_string('error_url_or_files', 'mod_codeframe');
            $errors['embedcode'] = $msg;
            $errors['files'] = $msg;
        }

        return $errors;
    }

    /**
     * Register our custom completion rule so Moodle's engine tracks it.
     * The checkbox appears inside the standard "Completion conditions" section.
     *
     * @return array Rule element names.
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';

        $elementname = 'completioncomplete' . $suffix;
        $mform->addElement(
            'checkbox',
            $elementname,
            get_string('completioncomplete', 'mod_codeframe')
        );
        $mform->setType($elementname, PARAM_INT);
        $mform->addHelpButton($elementname, 'completioncomplete', 'mod_codeframe');
        $mform->disabledIf($elementname, 'completion' . $suffix, 'ne', COMPLETION_TRACKING_AUTOMATIC);

        return ['completioncomplete'];
    }

    /**
     * Tell Moodle whether our custom rule is currently active.
     *
     * @param array|stdClass $data Submitted form data.
     * @return bool
     */
    public function completion_rule_enabled($data) {
        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
        $dataarr = (array)$data;
        return !empty($dataarr['completioncomplete']) || !empty($dataarr['completioncomplete' . $suffix]);
    }

    /**
     * Pre-populate defaults so that, when a teacher creates a new activity,
     * BOTH "View the activity" AND "Require iframe completion" are already
     * ticked — they do not need to configure completion manually.
     *
     * @param array $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        parent::data_preprocessing($defaultvalues);

        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';

        // Load files when editing.
        if (!empty($defaultvalues['id'])) {
            $draftitemid = 0; // Will be populated by the function by reference.
            file_prepare_draft_area(
                $draftitemid,
                $this->context->id,
                'mod_codeframe',
                'content',
                $defaultvalues['id'],
                ['subdirs' => 1]
            );
            $defaultvalues['files'] = $draftitemid;
        }

        // Only apply defaults for a brand-new instance (no $cm yet).
        if (empty($this->_cm)) {
            // Activate automatic completion tracking.
            $defaultvalues['completion' . $suffix]          = COMPLETION_TRACKING_AUTOMATIC;
            // Pre-tick "View the activity".
            $defaultvalues['completionview' . $suffix]      = 1;
            // Pre-tick "Require iframe completion".
            $defaultvalues['completioncomplete' . $suffix]  = 1;
        }
    }
}
