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
 * English strings for mod_codeframe.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['already_completed']               = 'Activity was already marked as complete.';
$string['aspectratio']                     = 'Aspect Ratio';
$string['aspectratio_16_9']                = 'Widescreen (16:9)';
$string['aspectratio_1_1']                 = 'Square (1:1)';
$string['aspectratio_3_4']                 = 'Portrait (3:4)';
$string['aspectratio_4_3']                 = 'Classic (4:3)';
$string['aspectratio_9_16']                = 'Vertical / Mobile (9:16)';
$string['aspectratio_auto']                = 'Auto (Adapt to content & hide frame)';
$string['aspectratio_help']                = 'Select the aspect ratio for the embedded content. This controls the height of the iframe. Widescreen is the default and fits most presentations. Square is useful for tall or portrait content.';
$string['codeframe:addinstance']           = 'Add a new Codeframe activity';
$string['codeframe:view']                  = 'View Codeframe activity';
$string['codeframe:viewreport']            = 'View Codeframe progress report';
$string['completed']                       = 'Completed';
$string['completioncomplete']              = 'Require iframe completion';
$string['completioncomplete_help']         = 'If enabled, the student must complete the activity within the embedded iframe (the iframe must send a codeframe_completed message or confirm via the finish link) to mark this activity as complete.';
$string['completioninfo']                  = '&#128274; <strong>Completion tracking:</strong> This activity will be marked complete automatically when the student <em>views the page</em> AND the <em>embedded content signals completion</em>. Both conditions are pre-enabled below under "Completion conditions".<br><br><strong>Developer Note:</strong> For automatic completion to work, your embedded HTML presentation must execute the following JavaScript code when the student finishes the activity:<br><code>&lt;script&gt;window.parent.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><em>If you are pasting this code inside a <strong>Genially</strong> presentation (using Insert &gt; Others), use this alternative version to bypass Genially\'s internal iframes:</em><br><code>&lt;script&gt;window.top.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><strong>For Canva, Google Slides or similar (No-code):</strong> Add a hyperlink on your final slide or button pointing to the completion URL below (once you save this activity and edit its settings, you can also copy a dedicated per-activity signed URL):<br><code>{$a}/mod/codeframe/finish.php</code>';
$string['completioninfo_unique']           = '&#128274; <strong>Completion tracking:</strong> This activity will be marked complete automatically when the student <em>views the page</em> AND the <em>embedded content signals completion</em>.<br><br><strong>Developer Note (HTML5):</strong> Execute this JavaScript code when the student finishes:<br><code>&lt;script&gt;window.parent.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><em>For <strong>Genially</strong> (Insert &gt; Others):</em><br><code>&lt;script&gt;window.top.postMessage(\'codeframe_completed\', \'*\');&lt;/script&gt;</code><br><br><strong>For Canva, Google Slides or similar (No-code):</strong> Add a hyperlink on your final slide or button pointing to this activity\'s unique signed completion URL (legacy <code>/mod/codeframe/finish.php</code> links also remain supported with in-viewer confirmation):<br><code>{$a}</code>';
$string['done']                            = 'Done:';
$string['duration']                        = 'Duration';
$string['embedcode']                       = 'Presentation URL';
$string['embedcode_help']                  = 'Paste only the direct URL of the interactive content (e.g. https://example.com/slide). The plugin will automatically generate the embed code. You do not need to write any HTML.';
$string['error_completion_not_enabled']    = 'Completion tracking is not enabled for this activity.';
$string['error_invalid_url']               = 'Please enter a valid external HTTP or HTTPS URL (or a valid iframe embed code).';
$string['error_url_or_files']              = 'You must either provide a Presentation URL or upload HTML5 presentation files.';
$string['eventcoursemoduleviewed']         = 'Codeframe viewed';
$string['eventreportviewed']               = 'Codeframe progress report viewed';
$string['finish_btn_close']                = 'Return to course';
$string['finish_close_auto']               = 'This tab should close automatically.';
$string['finish_confirm_btn']              = 'Confirm completion';
$string['finish_confirm_desc']             = 'Confirm that you have completed this presentation to save your progress in Moodle.';
$string['finish_confirm_title']            = 'Finish activity?';
$string['finish_error_desc']               = 'The activity was already processed or your session expired.';
$string['finish_error_title']              = 'Attention';
$string['finish_success_desc']             = 'Your progress has been saved in Moodle.';
$string['finish_success_title']            = 'Activity completed successfully!';
$string['finished']                        = 'Finished';
$string['fullscreen']                      = 'Fullscreen';
$string['inprogress']                      = 'In progress';
$string['modulename']                      = 'Codeframe';
$string['modulename_help']                 = 'The Codeframe activity module allows teachers to embed external content, such as interactive presentations, via iframe and automatically track completion through window postMessages.';
$string['modulenameplural']                = 'Codeframe Activities';
$string['nohtmlfile']                      = 'No main HTML file found in the package.';
$string['nostudents']                      = 'There are no students enrolled in this course.';
$string['notcompleted']                    = 'Not completed';
$string['notstarted']                      = 'Not started';
$string['pluginadministration']            = 'Codeframe administration';
$string['pluginname']                      = 'Codeframe';
$string['privacy:metadata:codeframe_completion'] = 'Information about student completions of the interactive activity.';
$string['privacy:metadata:codeframe_completion:time_spent'] = 'The total time (in seconds) spent before completing the activity.';
$string['privacy:metadata:codeframe_completion:timecompleted'] = 'The exact timestamp when the user completed the activity.';
$string['privacy:metadata:codeframe_completion:userid'] = 'The ID of the user who completed the activity.';
$string['privacy:metadata:codeframe_time'] = 'Information about the time spent by the student in the interactive activity.';
$string['privacy:metadata:codeframe_time:last_ping'] = 'The timestamp of the user\'s last activity ping.';
$string['privacy:metadata:codeframe_time:last_session_duration'] = 'The time spent in the last session.';
$string['privacy:metadata:codeframe_time:time_started'] = 'The timestamp when the user first started the activity.';
$string['privacy:metadata:codeframe_time:total_duration'] = 'The total time (in seconds) the user spent in the activity.';
$string['privacy:metadata:codeframe_time:userid'] = 'The ID of the user who spent time in the activity.';
$string['progressreport']                  = 'Progress Report';
$string['resetprogress']                   = 'Delete all Codeframe completion and time tracking data';
$string['started']                         = 'Started';
$string['status']                          = 'Status';
$string['student']                         = 'Student';
$string['success_completed']               = 'Activity successfully marked as complete.';
$string['timecompleted']                   = 'Time completed';
$string['timetocomplete']                  = 'Time to complete';
$string['todo']                            = 'To do:';
$string['uploadfiles']                     = 'Or upload HTML5 presentation files';
$string['uploadfiles_help']                = 'Upload your HTML5 content files (HTML, images, JS, CSS, audio, etc.) or a .zip file. If you upload a .zip file, click on it and select "Unzip" after uploading so that the files are extracted. The main file must be named "index.html" (or another .html file) at the root level.';
