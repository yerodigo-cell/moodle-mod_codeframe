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
 * Script to handle completion signals from external Canva / Google Slides embeds.
 *
 * On GET: never mutates database state; attempts an instant cross-tab relay to open
 * the in-viewer confirmation modal inside view.php and auto-close this tab, falling
 * back to an explicit POST + sesskey confirmation card if view.php is not open.
 * On POST: validates require_sesskey() and marks the verified activity as complete.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/externallib.php');
require_once(__DIR__ . '/lib.php');

require_login();

if (!headers_sent()) {
    header("Content-Security-Policy: frame-ancestors 'none'");
    header('X-Frame-Options: DENY');
}

// Reject sub-resource requests (e.g. hidden <img> or <iframe> probes) when Fetch Metadata is available.
$fetchdest = isset($_SERVER['HTTP_SEC_FETCH_DEST']) ? strtolower((string)$_SERVER['HTTP_SEC_FETCH_DEST']) : '';
$fetchmode = isset($_SERVER['HTTP_SEC_FETCH_MODE']) ? strtolower((string)$_SERVER['HTTP_SEC_FETCH_MODE']) : '';
$isvaliddocumentrequest = true;
if ($fetchdest !== '' && $fetchdest !== 'document') {
    $isvaliddocumentrequest = false;
}
if ($fetchmode !== '' && !in_array($fetchmode, ['navigate', 'same-origin'], true)) {
    $isvaliddocumentrequest = false;
}

$requestedcmid = optional_param('cmid', 0, PARAM_INT);
$token         = optional_param('token', '', PARAM_ALPHANUM);
$confirm       = optional_param('confirm', 0, PARAM_BOOL);

global $SESSION;

// Resolve target CMID: prefer explicit CMID (with HMAC token validation when provided),
// while preserving backward compatibility for legacy universal finish.php links.
$cmid = 0;
$istokenvalid = false;
$tokenrejected = false;

if ($requestedcmid > 0) {
    $candidatecm = get_coursemodule_from_id('codeframe', $requestedcmid, 0, false, IGNORE_MISSING);
    if ($candidatecm) {
        if ($token !== '') {
            $expectedtoken = codeframe_get_finish_token((int)$candidatecm->id, (int)$candidatecm->instance);
            if (hash_equals($expectedtoken, $token)) {
                $cmid = (int)$candidatecm->id;
                $istokenvalid = true;
            } else {
                $tokenrejected = true;
            }
        } else {
            $cmid = (int)$candidatecm->id;
        }
    }
} else if ($token === '' && isset($SESSION->codeframe_active_cmid)) {
    $cmid = (int)$SESSION->codeframe_active_cmid;
}

// Require that this activity was opened in the current user session within the last 4 hours.
$hasrecentview = false;
if ($cmid > 0 && !$tokenrejected && isset($SESSION->codeframe_active_sessions) && is_array($SESSION->codeframe_active_sessions)) {
    if (!empty($SESSION->codeframe_active_sessions[$cmid])) {
        $openedat = (int)$SESSION->codeframe_active_sessions[$cmid];
        if ((time() - $openedat) <= (4 * HOURSECS)) {
            $hasrecentview = true;
        }
    }
}

$cm = null;
$course = null;
$codeframe = null;
$context = context_system::instance();
$activityname = '';
$canfinish = false;

if ($isvaliddocumentrequest && $cmid > 0 && $hasrecentview && !$tokenrejected) {
    try {
        $cm = get_coursemodule_from_id('codeframe', $cmid, 0, false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $codeframe = $DB->get_record('codeframe', ['id' => $cm->instance], '*', MUST_EXIST);
        require_course_login($course, true, $cm);
        $context = context_module::instance($cm->id);
        require_capability('mod/codeframe:view', $context);
        $activityname = format_string($codeframe->name, true, ['context' => $context]);
        $canfinish = true;
    } catch (\Throwable $e) {
        debugging('Codeframe finish authorization error: ' . $e->getMessage(), DEBUG_DEVELOPER);
        $canfinish = false;
    }
}

// Determine current completion flow state without mutating state on GET requests.
$mode = 'error';
if ($canfinish && $confirm && data_submitted()) {
    require_sesskey();
    try {
        \mod_codeframe\external\mark_completed::execute((int)$cm->id, (int)$cm->course);
        unset($SESSION->codeframe_active_sessions[$cm->id]);
        if (isset($SESSION->codeframe_active_cmid) && (int)$SESSION->codeframe_active_cmid === (int)$cm->id) {
            unset($SESSION->codeframe_active_cmid);
        }
        $mode = 'completed';
    } catch (\Throwable $e) {
        debugging('Codeframe finish completion error: ' . $e->getMessage(), DEBUG_DEVELOPER);
        $mode = 'error';
    }
} else if ($canfinish) {
    $mode = 'confirm';
}

$pageparams = [];
if ($requestedcmid > 0) {
    $pageparams['cmid'] = $requestedcmid;
}
if ($token !== '') {
    $pageparams['token'] = $token;
}
$pageurl = new moodle_url('/mod/codeframe/finish.php', $pageparams);

if ($mode === 'confirm') {
    $title = get_string('finish_confirm_title', 'mod_codeframe');
    $desc  = get_string('finish_confirm_desc', 'mod_codeframe');
    $color = '#0d6efd';
} else if ($mode === 'completed') {
    $title = get_string('finish_success_title', 'mod_codeframe');
    $desc  = get_string('finish_success_desc', 'mod_codeframe');
    $color = '#198754';
} else {
    $title = get_string('finish_error_title', 'mod_codeframe');
    $desc  = get_string('finish_error_desc', 'mod_codeframe');
    $color = '#dc3545';
}

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->set_pagelayout('popup');

echo $OUTPUT->header();

$actionurl = new moodle_url('/mod/codeframe/finish.php');
$templatedata = [
    'isconfirm'    => ($mode === 'confirm'),
    'iscompleted'  => ($mode === 'completed'),
    'color'        => $color,
    'title'        => $title,
    'activityname' => $activityname,
    'desc'         => $desc,
    'auto'         => get_string('finish_close_auto', 'mod_codeframe'),
    'btn'          => get_string('finish_btn_close', 'mod_codeframe'),
    'confirmbtn'   => get_string('finish_confirm_btn', 'mod_codeframe'),
    'actionurl'    => $actionurl->out(false),
    'sesskey'      => sesskey(),
    'cmid'         => $canfinish ? (int)$cm->id : 0,
    'token'        => $istokenvalid ? $token : '',
];

$PAGE->requires->js_call_amd('mod_codeframe/finish_page', 'init', [
    $canfinish ? (int)$cm->id : 0,
    $mode,
    !$istokenvalid,
]);

echo $OUTPUT->render_from_template('mod_codeframe/finish_page', $templatedata);

echo $OUTPUT->footer();
