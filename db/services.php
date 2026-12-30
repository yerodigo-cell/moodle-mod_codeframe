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
 * Web service function definitions for mod_codeframe.
 *
 * @package    mod_codeframe
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_codeframe_mark_completed' => [
        'classname'     => 'mod_codeframe\external\mark_completed',
        'methodname'    => 'execute',
        'description'   => 'Marks the codeframe activity as completed for the current user.',
        'type'          => 'write',
        'capabilities'  => 'mod/codeframe:view',
        'ajax'          => true,
        'loginrequired' => true,
    ],
    'mod_codeframe_track_time' => [
        'classname'       => 'mod_codeframe\external\track_time',
        'methodname'      => 'execute',
        'description'     => 'Tracks the time spent viewing a codeframe activity.',
        'type'            => 'write',
        'capabilities'    => 'mod/codeframe:view',
        'ajax'            => true,
        'loginrequired'   => true,
        'readonlysession' => true,
    ],
];
