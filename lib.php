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
 * Library of functions and callbacks for the Codeframe activity module.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Add a new instance of a Codeframe activity.
 *
 * @param stdClass $codeframe The form data submitted by the teacher.
 * @param mod_codeframe_mod_form|null $mform The form object.
 * @return int The ID of the newly created instance.
 */
function codeframe_add_instance(stdClass $codeframe, ?mod_codeframe_mod_form $mform = null) {
    global $DB;

    $data = new stdClass();
    $data->course             = $codeframe->course;
    $data->name               = $codeframe->name;
    $data->intro              = $codeframe->intro;
    $data->introformat        = $codeframe->introformat;
    $data->embedcode          = $codeframe->embedcode;
    $data->aspectratio        = !empty($codeframe->aspectratio) ? $codeframe->aspectratio : '16:9';
    $data->completioncomplete = !empty($codeframe->completioncomplete) ? 1 : 0;
    $data->timecreated        = time();
    $data->timemodified       = time();

    // Insert the record into mdl_codeframe.
    $data->id = $DB->insert_record('codeframe', $data);

    // Save files if form is provided.
    if ($mform && !empty($codeframe->files)) {
        $context = context_module::instance($codeframe->coursemodule);
        file_save_draft_area_files(
            $codeframe->files,
            $context->id,
            'mod_codeframe',
            'content',
            $data->id,
            ['subdirs' => 1]
        );
    }

    return $data->id;
}

/**
 * Update an existing instance of a Codeframe activity.
 *
 * @param stdClass $codeframe The form data submitted by the teacher.
 * @param mod_codeframe_mod_form|null $mform The form object.
 * @return bool True on success.
 */
function codeframe_update_instance(stdClass $codeframe, ?mod_codeframe_mod_form $mform = null) {
    global $DB;

    $data = new stdClass();
    $data->id                 = $codeframe->instance;
    $data->course             = $codeframe->course;
    $data->name               = $codeframe->name;
    $data->intro              = $codeframe->intro;
    $data->introformat        = $codeframe->introformat;
    $data->embedcode          = $codeframe->embedcode;
    $data->aspectratio        = !empty($codeframe->aspectratio) ? $codeframe->aspectratio : '16:9';
    $data->completioncomplete = !empty($codeframe->completioncomplete) ? 1 : 0;
    $data->timemodified       = time();

    // Update the record in mdl_codeframe.
    $result = $DB->update_record('codeframe', $data);

    // Save files if form is provided.
    if ($mform && !empty($codeframe->files)) {
        $context = context_module::instance($codeframe->coursemodule);
        file_save_draft_area_files(
            $codeframe->files,
            $context->id,
            'mod_codeframe',
            'content',
            $data->id,
            ['subdirs' => 1]
        );
    }

    return $result;
}

/**
 * Delete an instance of a Codeframe activity.
 *
 * @param int $id The ID of the activity instance to delete.
 * @return bool True on success.
 */
function codeframe_delete_instance($id) {
    global $DB;

    // Verify record exists before deletion.
    $codeframe = $DB->get_record('codeframe', ['id' => $id]);
    if (!$codeframe) {
        return false;
    }

    // Delete associated files and tracking records from Moodle storage and database.
    $fs = get_file_storage();
    $cm = get_coursemodule_from_instance('codeframe', $id);
    if ($cm) {
        $context = context_module::instance($cm->id);
        $fs->delete_area_files($context->id, 'mod_codeframe', 'content', $id);
        $DB->delete_records('codeframe_completion', ['cmid' => $cm->id]);
        $DB->delete_records('codeframe_time', ['cmid' => $cm->id]);
        \mod_codeframe\completion\custom_completion::reset_cache((int)$cm->id);
    }

    // Delete the record from mdl_codeframe.
    return $DB->delete_records('codeframe', ['id' => $id]);
}

/**
 * Declare support for Moodle core features.
 *
 * @param string $feature The feature constant (e.g. FEATURE_COMPLETION_TRACKS_VIEWS).
 * @return bool|null True if supported, false if not, or null if unknown.
 */
function codeframe_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_MODEDIT_DEFAULT_COMPLETION:
            return true;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Generate a deterministic HMAC token bound to a specific Codeframe course module and instance.
 *
 * @param int $cmid Course module ID.
 * @param int $instanceid Codeframe instance ID.
 * @return string Hex-encoded HMAC token.
 */
function codeframe_get_finish_token(int $cmid, int $instanceid): string {
    return hash_hmac('sha256', "mod_codeframe_finish:{$cmid}:{$instanceid}", get_site_identifier());
}

/**
 * Build the unique external completion URL for a specific Codeframe activity instance.
 *
 * @param int $cmid Course module ID.
 * @param int $instanceid Codeframe instance ID.
 * @return moodle_url
 */
function codeframe_get_finish_url(int $cmid, int $instanceid): moodle_url {
    return new moodle_url('/mod/codeframe/finish.php', [
        'cmid'  => $cmid,
        'token' => codeframe_get_finish_token($cmid, $instanceid),
    ]);
}

/**
 * Build the HTML to embed in the student view.
 *
 * Accepts either:
 *   a) A plain http/https URL -> wraps it in a sandboxed <iframe>.
 *   b) An HTML <iframe> snippet -> extracts and validates its src attribute.
 *
 * Returns an empty string if the input is not a valid http/https URL.
 *
 * @param string $embedcode Value stored in mdl_codeframe.embedcode.
 * @return string Safe HTML ready to be echoed inside the wrapper div.
 */
function codeframe_build_embed_html(string $embedcode): string {
    $value = trim($embedcode);

    if ($value === '') {
        return '';
    }

    // Check if the user pasted an HTML snippet containing an iframe (like Canva's embed code).
    // If so, we extract just the 'src' URL to use our own clean responsive wrapper.
    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $value, $matches)) {
        // Decode HTML entities (like Canva's &#x2F;) back into a normal URL.
        $value = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    // Validate URL strictly: reject raw HTML, javascript:, data:, or non-http(s) schemes.
    $value = clean_param($value, PARAM_URL);
    if ($value === '') {
        return '';
    }

    $parts = parse_url($value);
    $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
    if (!in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
        return '';
    }

    // Prevent framing same-origin Moodle endpoints via external URL input; local packages must use the content filearea.
    global $CFG;
    if (!empty($CFG->wwwroot)) {
        $wwwrootparts = parse_url($CFG->wwwroot);
        if (!empty($wwwrootparts['host']) && strtolower($parts['host']) === strtolower($wwwrootparts['host'])) {
            $wwwrootport = $wwwrootparts['port'] ?? null;
            $urlport = $parts['port'] ?? null;
            if ($wwwrootport === $urlport) {
                $wwwrootpath = isset($wwwrootparts['path']) ? rtrim($wwwrootparts['path'], '/') : '';
                $urlpath = $parts['path'] ?? '';
                if ($wwwrootpath === '' || $urlpath === $wwwrootpath || strpos($urlpath, $wwwrootpath . '/') === 0) {
                    return '';
                }
            }
        }
    }

    // Smart URL converters.
    // YouTube.
    if (preg_match('#^https?://(?:www\.)?youtube\.com/watch\?v=([^&]+)#i', $value, $matches)) {
        $value = 'https://www.youtube.com/embed/' . $matches[1];
    } else if (preg_match('#^https?://youtu\.be/([^?]+)#i', $value, $matches)) {
        $value = 'https://www.youtube.com/embed/' . $matches[1];
    } else if (preg_match('#^(https://docs\.google\.com/document/d/(?:e/)?[^/]+/pub)(\?.*)?$#i', $value, $matches)) {
        // Google Docs (Publish to web -> /pub).
        $qs = !empty($matches[2]) ? $matches[2] . '&embedded=true' : '?embedded=true';
        $value = $matches[1] . $qs;
    } else if (preg_match('#^(https://docs\.google\.com/presentation/d/(?:e/)?[^/]+)/pub(\?.*)?$#i', $value, $matches)) {
        // Google Slides (Publish to web -> /pub).
        $qs = !empty($matches[2]) ? $matches[2] : '';
        $value = $matches[1] . '/embed' . $qs;
    } else if (preg_match('#^(https://docs\.google\.com/forms/d/(?:e/)?[^/]+/viewform)(\?.*)?$#i', $value, $matches)) {
        // Google Forms.
        $qs = !empty($matches[2]) ? $matches[2] . '&embedded=true' : '?embedded=true';
        $value = $matches[1] . $qs;
    } else if (preg_match('#^(https://docs\.google\.com/spreadsheets/d/(?:e/)?[^/]+/pubhtml)(\?.*)?$#i', $value, $matches)) {
        // Google Sheets.
        $qs = !empty($matches[2]) ? $matches[2] . '&widget=true&headers=false' : '?widget=true&headers=false';
        $value = $matches[1] . $qs;
    }

    // Htmlspecialchars prevents XSS via crafted URLs.
    $safeurl = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $sandbox = 'allow-scripts allow-same-origin allow-forms allow-popups'
        . ' allow-popups-to-escape-sandbox allow-presentation allow-top-navigation-by-user-activation';

    return '<iframe'
        . ' src="' . $safeurl . '"'
        . ' width="100%"'
        . ' height="100%"'
        . ' frameborder="0"'
        . ' sandbox="' . $sandbox . '"'
        . ' allow="autoplay; fullscreen; encrypted-media"'
        . ' style="border:0;"'
        . '></iframe>';
}

/**
 * Serves the embedded HTML5 slide files (JavaScript, CSS, images, audio, etc.).
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object.
 * @param context $context The context object.
 * @param string $filearea The file area ('content').
 * @param array $args Extra arguments from the URL.
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional options.
 * @return bool False on failure, or sends the file and exits.
 */
function codeframe_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel !== CONTEXT_MODULE) {
        return false;
    }

    // Ensure user is logged in and authorized to view this module.
    require_course_login($course, true, $cm);
    require_capability('mod/codeframe:view', $context);

    // Only serve files from the 'content' area.
    if ($filearea !== 'content' || empty($args)) {
        return false;
    }

    // The first argument is the activity instance ID and must match this course module.
    $instanceid = (int)array_shift($args);
    if ($instanceid !== (int)$cm->instance || empty($args)) {
        return false;
    }

    // Reconstruct the filepath and filename from the remaining arguments.
    $filepath = '/';
    $filename = array_pop($args);
    if (!empty($args)) {
        $filepath = '/' . implode('/', $args) . '/';
    }

    // Fetch the file from storage.
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_codeframe', 'content', $instanceid, $filepath, $filename);

    if (!$file || $file->is_directory()) {
        send_file_not_found();
    }

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: frame-ancestors 'self'");
    }

    // Send the stored file to the browser.
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Extends the settings navigation for the Codeframe activity.
 * This injects the "Progress Report" tab into the secondary navigation (Moodle 4.x).
 *
 * @param settings_navigation $settingsnav The settings navigation tree.
 * @param navigation_node $codeframenode The current activity node.
 */
function codeframe_extend_settings_navigation(settings_navigation $settingsnav, navigation_node $codeframenode) {
    global $PAGE;

    // Ensure we are inside a codeframe context.
    if (!isset($PAGE->cm->id) || $PAGE->cm->modname !== 'codeframe') {
        return;
    }

    // Only show the report to users with explicit permission to view reports in this module context.
    if (has_capability('mod/codeframe:viewreport', $PAGE->context)) {
        // Create the URL for the report page.
        $url = new moodle_url('/mod/codeframe/report.php', ['id' => $PAGE->cm->id]);

        // Add the node to the settings navigation.
        $node = $codeframenode->add(
            get_string('progressreport', 'mod_codeframe'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'codeframereport',
            new pix_icon('i/report', '')
        );

        // Make it active if we are currently on the report page.
        if ($PAGE->url->compare($url, URL_MATCH_BASE)) {
            $node->make_active();
        }
    }
}

/**
 * Returns an array of active custom completion rules for a given module instance.
 * Required for Moodle versions before the custom_completion class was fully adopted.
 *
 * @param stdClass $course The course object.
 * @param cm_info $cm The course module information.
 * @return array Array of active rule descriptions.
 */
function codeframe_get_completion_active_rule_descriptions($course, $cm) {
    $rules = [];
    if (isset($cm->customdata['customcompletionrules']['completioncomplete'])) {
        $rules[] = get_string('completioncomplete', 'mod_codeframe');
    } else {
        // Fallback for older Moodle versions where customdata might not be populated.
        global $DB;
        $completioncomplete = $DB->get_field('codeframe', 'completioncomplete', ['id' => $cm->instance], IGNORE_MISSING);
        if ($completioncomplete) {
            $rules[] = get_string('completioncomplete', 'mod_codeframe');
        }
    }
    return $rules;
}

/**
 * Returns the state of a custom completion rule for a given user.
 * Required for Moodle versions before the custom_completion class was fully adopted.
 *
 * @param stdClass $course The course object.
 * @param cm_info $cm The course module information.
 * @param int $userid The user ID.
 * @param string $type The rule type.
 * @return int The completion state (COMPLETION_COMPLETE or COMPLETION_INCOMPLETE).
 */
function codeframe_get_completion_state($course, $cm, $userid, $type) {
    global $DB;

    if ($type === 'completioncomplete') {
        $completed = $DB->record_exists('codeframe_completion', [
            'cmid' => $cm->id,
            'userid' => $userid,
        ]);
        return $completed ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    return COMPLETION_UNKNOWN;
}

/**
 * Add Codeframe options to the course reset form.
 *
 * @param MoodleQuickForm $mform Course reset form instance.
 */
function codeframe_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'codeframeheader', get_string('modulenameplural', 'mod_codeframe'));
    $mform->addElement('advcheckbox', 'reset_codeframe_progress', get_string('resetprogress', 'mod_codeframe'));
}

/**
 * Default values for the course reset form.
 *
 * @param stdClass $course The course object.
 * @return array Default reset form values.
 */
function codeframe_reset_course_form_defaults($course) {
    return ['reset_codeframe_progress' => 1];
}

/**
 * Remove all user completion and time tracking records during a course reset.
 *
 * @param stdClass $data Submitted course reset options.
 * @return array Status items array.
 */
function codeframe_reset_userdata($data) {
    global $DB;

    $status = [];
    if (empty($data->reset_codeframe_progress)) {
        return $status;
    }

    $sql = "SELECT cm.id
              FROM {course_modules} cm
              JOIN {modules} m ON m.id = cm.module
             WHERE cm.course = :courseid
               AND m.name = :modname";
    $cmids = $DB->get_fieldset_sql($sql, [
        'courseid' => $data->courseid,
        'modname'  => 'codeframe',
    ]);

    if (!empty($cmids)) {
        [$insql, $inparams] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED, 'cm');
        $DB->delete_records_select('codeframe_completion', "cmid {$insql}", $inparams);
        $DB->delete_records_select('codeframe_time', "cmid {$insql}", $inparams);
        \mod_codeframe\completion\custom_completion::reset_cache();
    }

    $status[] = [
        'component' => get_string('modulenameplural', 'mod_codeframe'),
        'item'      => get_string('resetprogress', 'mod_codeframe'),
        'error'     => false,
    ];

    return $status;
}
