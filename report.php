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
 * Progress Report for Codeframe activity.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id      = required_param('id', PARAM_INT); // Course module ID.
$perpage = optional_param('perpage', 50, PARAM_INT);
$perpage = max(10, min(500, $perpage));

$cm        = get_coursemodule_from_id('codeframe', $id, 0, false, MUST_EXIST);
$course    = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$codeframe = $DB->get_record('codeframe', ['id' => $cm->instance], '*', MUST_EXIST);

require_course_login($course, true, $cm);
$context = context_module::instance($cm->id);

// Strictly enforce the module-level viewreport capability so local overrides are respected.
require_capability('mod/codeframe:viewreport', $context);

// Trigger audit event for viewing student progress analytics.
$event = \mod_codeframe\event\report_viewed::create([
    'objectid' => $codeframe->id,
    'context'  => $context,
]);
$event->add_record_snapshot('course_modules', $cm);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('codeframe', $codeframe);
$event->trigger();

// Set up the page.
$url = new moodle_url('/mod/codeframe/report.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_title(format_string($codeframe->name) . ': ' . get_string('progressreport', 'mod_codeframe'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('report');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('progressreport', 'mod_codeframe'));

// Handle course/activity groups and print group selector menu if applicable.
$groupmode = groups_get_activity_groupmode($cm);
$currentgroup = 0;
if ($groupmode != NOGROUPS) {
    groups_print_activity_menu($cm, $url);
    $currentgroup = groups_get_activity_group($cm, true);
}

$coursecontext = context_course::instance($course->id);
$canquery = true;
$groupfilter = 0;

if ($groupmode == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context)) {
    $allowedgroups = groups_get_all_groups($course->id, $USER->id, $cm->groupingid);
    if (empty($allowedgroups)) {
        $canquery = false;
    } else if ($currentgroup > 0) {
        if (array_key_exists($currentgroup, $allowedgroups)) {
            $groupfilter = (int)$currentgroup;
        } else {
            $canquery = false;
        }
    } else {
        $groupfilter = array_map('intval', array_keys($allowedgroups));
    }
} else if ($currentgroup > 0) {
    $groupfilter = (int)$currentgroup;
}

$totalstudents = 0;
$enrolledsql = '';
$baseparams = [];
$staffwhere = '';

if ($canquery) {
    [$enrolledsql, $enrolledparams] = get_enrolled_sql($coursecontext, 'mod/codeframe:view', $groupfilter, false);

    // Exclude teachers/managers in SQL without evaluating capabilities per student in PHP.
    $staffusers = get_users_by_capability(
        $context,
        ['mod/codeframe:viewreport', 'mod/codeframe:addinstance'],
        'u.id',
        'u.id'
    );
    $staffids = array_values(array_unique(array_map('intval', array_keys($staffusers))));

    $staffparams = [];
    if (!empty($staffids)) {
        $chunks = array_chunk($staffids, 500);
        $chunkclauses = [];
        foreach ($chunks as $idx => $chunk) {
            [$notinsql, $notinparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'stf' . $idx . '_', false);
            $chunkclauses[] = "u.id {$notinsql}";
            $staffparams = array_merge($staffparams, $notinparams);
        }
        $staffwhere = ' AND ' . implode(' AND ', $chunkclauses);
    }

    $baseparams = array_merge($enrolledparams, $staffparams);
    $countsql = "SELECT COUNT(u.id)
                   FROM {user} u
                   JOIN ({$enrolledsql}) je ON je.id = u.id
                  WHERE u.deleted = 0 {$staffwhere}";
    $totalstudents = (int)$DB->count_records_sql($countsql, $baseparams);
}

if ($totalstudents === 0) {
    echo html_writer::div(get_string('nostudents', 'mod_codeframe'), 'alert alert-info mt-3');
} else {
    // Check whether email identity field can be shown to the current user.
    if (class_exists('\core_user\fields')) {
        $identityfields = \core_user\fields::get_identity_fields($context, false);
        $showemail = in_array('email', $identityfields, true);
    } else {
        $showemail = has_capability('moodle/site:viewuseridentity', $context);
    }

    // Build the paginated flexible_table.
    require_once($CFG->libdir . '/tablelib.php');
    $table = new flexible_table('mod-codeframe-report-' . $cm->id);
    $table->define_baseurl($url->out(false));

    $columns = ['fullname'];
    $headers = [get_string('fullname')];
    if ($showemail) {
        $columns[] = 'email';
        $headers[] = get_string('email');
    }
    $columns = array_merge($columns, ['status', 'started', 'completed', 'duration']);
    $headers = array_merge($headers, [
        get_string('status', 'mod_codeframe'),
        get_string('started', 'mod_codeframe'),
        get_string('completed', 'mod_codeframe'),
        get_string('duration', 'mod_codeframe'),
    ]);
    $table->define_columns($columns);
    $table->define_headers($headers);

    $table->sortable(true, 'lastname', SORT_ASC);
    $table->set_attribute('class', 'generaltable mt-4');
    $table->setup();
    $table->pagesize($perpage, $totalstudents);

    // Select user fields needed for avatar, fullname, custom theme renderers, and optional email (excluding password/secrets).
    if (class_exists('\core_user\fields')) {
        $userfieldsapi = \core_user\fields::for_userpic()
            ->including('email', 'username', 'deleted', 'confirmed', 'suspended', 'maildisplay', 'lang', 'theme')
            ->excluding('id');
        $ufsql = $userfieldsapi->get_sql('u', true, '', '', true);
        $userselects = 'u.id' . $ufsql->selects;
        $ufjoins = $ufsql->joins;
        $ufparams = $ufsql->params;
    } else {
        $userselects = 'u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt, ' .
            'u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename, ' .
            'u.username, u.deleted, u.confirmed, u.suspended, u.maildisplay, u.lang, u.theme';
        $ufjoins = '';
        $ufparams = [];
    }

    // Closed whitelist for ORDER BY to prevent any SQL injection via sort preferences.
    $allowedorder = [
        'fullname'  => 'u.lastname %1$s, u.firstname %1$s',
        'firstname' => 'u.firstname %1$s, u.lastname %1$s',
        'lastname'  => 'u.lastname %1$s, u.firstname %1$s',
        'email'     => 'u.email %1$s',
        'status'    => 'status_sort %1$s, u.lastname ASC',
        'started'   => 'started_sort %1$s, u.lastname ASC',
        'completed' => 'completed_sort %1$s, u.lastname ASC',
        'duration'  => 'duration_sort %1$s, u.lastname ASC',
    ];

    $sortcolumns = $table->get_sort_columns();
    $orderparts = [];
    if (!empty($sortcolumns)) {
        foreach ($sortcolumns as $col => $dir) {
            if (isset($allowedorder[$col])) {
                $dirsql = ($dir == SORT_DESC) ? 'DESC' : 'ASC';
                $orderparts[] = sprintf($allowedorder[$col], $dirsql);
            }
        }
    }
    if (empty($orderparts)) {
        $orderparts[] = 'u.lastname ASC, u.firstname ASC';
    }
    $orderbysql = implode(', ', $orderparts) . ', u.id ASC';

    $hascodeframetime = $DB->get_manager()->table_exists('codeframe_time');
    $timejoinsql = $hascodeframetime
        ? 'LEFT JOIN {codeframe_time} ct ON ct.cmid = :ctcmid AND ct.userid = u.id'
        : '';
    $timeselectsql = $hascodeframetime
        ? 'COALESCE(ct.time_started, 0) AS ct_time_started, COALESCE(ct.total_duration, 0) AS ct_total_duration'
        : '0 AS ct_time_started, 0 AS ct_total_duration';
    $startedexpr = $hascodeframetime ? 'COALESCE(ct.time_started, 0)' : '0';
    $inprogdurationexpr = $hascodeframetime ? 'COALESCE(ct.total_duration, 0)' : '0';

    $selectsql = "SELECT {$userselects},
                         cc.id AS cc_id,
                         COALESCE(cc.timecompleted, 0) AS cc_timecompleted,
                         COALESCE(cc.time_spent, 0) AS cc_time_spent,
                         cmc.completionstate AS cmc_state,
                         COALESCE(cmc.timemodified, 0) AS cmc_timemodified,
                         {$timeselectsql},
                         CASE
                             WHEN (cc.id IS NOT NULL OR cmc.completionstate IN (:ccomp1, :cpass1)) THEN 3
                             WHEN {$startedexpr} > 0 THEN 2
                             ELSE 1
                         END AS status_sort,
                         {$startedexpr} AS started_sort,
                         CASE
                             WHEN (cmc.completionstate IN (:ccomp2, :cpass2) AND COALESCE(cmc.timemodified, 0) > 0)
                                 THEN cmc.timemodified
                             WHEN cc.id IS NOT NULL THEN COALESCE(cc.timecompleted, 0)
                             ELSE 0
                         END AS completed_sort,
                         CASE
                             WHEN (cc.id IS NOT NULL OR cmc.completionstate IN (:ccomp3, :cpass3))
                                 THEN COALESCE(cc.time_spent, 0)
                             WHEN {$startedexpr} > 0 THEN {$inprogdurationexpr}
                             ELSE 0
                         END AS duration_sort
                    FROM {user} u
                    JOIN ({$enrolledsql}) je ON je.id = u.id
                    {$ufjoins}
               LEFT JOIN {codeframe_completion} cc ON cc.cmid = :cccmid AND cc.userid = u.id
               LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = :cmccmid AND cmc.userid = u.id
                    {$timejoinsql}
                   WHERE u.deleted = 0 {$staffwhere}
                ORDER BY {$orderbysql}";

    $queryparams = array_merge($baseparams, $ufparams, [
        'cccmid'  => $cm->id,
        'cmccmid' => $cm->id,
        'ccomp1'  => COMPLETION_COMPLETE,
        'cpass1'  => COMPLETION_COMPLETE_PASS,
        'ccomp2'  => COMPLETION_COMPLETE,
        'cpass2'  => COMPLETION_COMPLETE_PASS,
        'ccomp3'  => COMPLETION_COMPLETE,
        'cpass3'  => COMPLETION_COMPLETE_PASS,
    ]);
    if ($hascodeframetime) {
        $queryparams['ctcmid'] = $cm->id;
    }

    $students = $DB->get_records_sql(
        $selectsql,
        $queryparams,
        $table->get_page_start(),
        $table->get_page_size()
    );

    foreach ($students as $student) {
        if (isset($student->email) && !is_scalar($student->email)) {
            $student->email = '';
        }
        if (isset($student->imagealt) && !is_scalar($student->imagealt)) {
            $student->imagealt = '';
        }

        $picturehtml = '';
        try {
            $renderedpicture = $OUTPUT->user_picture($student, ['size' => 35]);
            if (is_scalar($renderedpicture)) {
                $picturehtml = (string)$renderedpicture;
            }
        } catch (\Throwable $e) {
            $picturehtml = '';
        }

        $fullname = '';
        try {
            $renderedname = fullname($student);
            if (is_scalar($renderedname)) {
                $fullname = (string)$renderedname;
            }
        } catch (\Throwable $e) {
            $fullname = '';
        }
        if ($fullname === '') {
            $firstname = isset($student->firstname) && is_scalar($student->firstname) ? (string)$student->firstname : '';
            $lastname = isset($student->lastname) && is_scalar($student->lastname) ? (string)$student->lastname : '';
            $fullname = trim($firstname . ' ' . $lastname);
        }

        $studentcell = html_writer::div($picturehtml . ' ' . s($fullname), 'd-flex align-items-center gap-2');

        $corecompleted = ((int)($student->cmc_state ?? 0) === COMPLETION_COMPLETE
            || (int)($student->cmc_state ?? 0) === COMPLETION_COMPLETE_PASS);
        $customcompleted = !empty($student->cc_id);
        $hascompleted = $corecompleted || $customcompleted;
        $timestartedraw = (int)($student->ct_time_started ?? 0);
        $hasstarted = $timestartedraw > 0;

        $timestarted = $hasstarted ? userdate($timestartedraw) : '-';
        $timecompleted = '-';
        $duration = '-';

        if ($hascompleted) {
            $statustext = get_string('finished', 'mod_codeframe');
            $icon = '&#10004; ' . $statustext;
            $class = 'badge badge-success bg-success text-white px-2 py-1';
            $statushtml = html_writer::span($icon, $class, ['style' => 'font-size:14px;']);

            if ($corecompleted && (int)$student->cmc_timemodified > 0) {
                $timecompleted = userdate((int)$student->cmc_timemodified);
            } else if ($customcompleted && (int)$student->cc_timecompleted > 0) {
                $timecompleted = userdate((int)$student->cc_timecompleted);
            }

            $durationseconds = (int)($student->cc_time_spent ?? 0);
            if ($customcompleted && $durationseconds > 0) {
                $mins = (int)floor($durationseconds / 60);
                $secs = $durationseconds % 60;
                $duration = ($mins > 0) ? ($mins . ' mins ' . $secs . ' secs') : ($secs . ' secs');
            }
        } else if ($hasstarted) {
            $statustext = get_string('inprogress', 'mod_codeframe');
            $class = 'badge badge-primary bg-primary text-white px-2 py-1';
            $statushtml = html_writer::span($statustext, $class, ['style' => 'font-size:14px;']);

            $durationseconds = (int)($student->ct_total_duration ?? 0);
            if ($durationseconds > 0) {
                $mins = (int)floor($durationseconds / 60);
                $secs = $durationseconds % 60;
                $duration = ($mins > 0) ? ($mins . ' mins ' . $secs . ' secs') : ($secs . ' secs');
            }
        } else {
            $statustext = get_string('notstarted', 'mod_codeframe');
            $icon = '&#10006; ' . $statustext;
            $class = 'badge badge-danger bg-danger text-white px-2 py-1';
            $statushtml = html_writer::span($icon, $class, ['style' => 'font-size:14px;']);
        }

        $display = [$studentcell];
        if ($showemail) {
            $emailvalue = (isset($student->email) && is_scalar($student->email)) ? (string)$student->email : '';
            $display[] = s($emailvalue);
        }
        $display[] = $statushtml;
        $display[] = $timestarted;
        $display[] = $timecompleted;
        $display[] = $duration;

        $table->add_data($display);
    }

    $table->finish_output();
}

echo $OUTPUT->footer();
