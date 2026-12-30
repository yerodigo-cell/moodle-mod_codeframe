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
 * Time tracking for codeframe.
 *
 * Pauses pings automatically when the browser tab is hidden/minimized so Moodle's
 * idle session timeout ($CFG->sessiontimeout) is preserved and background tabs do
 * not inflate active study duration or queue overlapping requests.
 *
 * @module     mod_codeframe/time_tracker
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Ajax from 'core/ajax';

/**
 * Initialize active time tracking pings for a Codeframe module instance.
 *
 * @param {Number} cmid Course module ID.
 */
export const init = (cmid) => {
    let inFlight = false;
    let consecutiveFailures = 0;
    let timerId = null;

    const sendPing = () => {
        if (document.hidden || inFlight) {
            return;
        }
        inFlight = true;
        Ajax.call([{
            methodname: 'mod_codeframe_track_time',
            args: {
                cmid: cmid
            }
        }])[0].always(() => {
            inFlight = false;
        }).done(() => {
            consecutiveFailures = 0;
        }).fail(() => {
            consecutiveFailures++;
            if (consecutiveFailures >= 3 && timerId !== null) {
                clearInterval(timerId);
                timerId = null;
            }
        });
    };

    sendPing();
    timerId = setInterval(sendPing, 10000);
};
