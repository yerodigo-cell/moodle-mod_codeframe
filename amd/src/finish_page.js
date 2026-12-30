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
 * Finish page relay and fallback confirmation logic for codeframe.
 *
 * When opened via GET from an external presentation link (Canva, Google Slides),
 * attempts an instant cross-tab handshake so the confirmation modal opens directly
 * inside the main Codeframe viewer (view.php) and this auxiliary tab closes itself.
 * If view.php is closed or window.close() is blocked by browser policy, reveals
 * the local POST + sesskey confirmation form as a seamless fallback.
 *
 * @module     mod_codeframe/finish_page
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const CHANNEL_NAME = 'mod_codeframe_channel';

/**
 * Initialize finish page cross-tab signaling and window closing.
 *
 * @param {Number} cmid The target course module ID, or 0 on error.
 * @param {String} mode Current page state ('confirm', 'completed', or 'error').
 * @param {Boolean} isLegacy Whether the link omitted a per-activity HMAC token.
 */
export const init = (cmid = 0, mode = 'error', isLegacy = false) => {
    const root = document.getElementById('codeframe-finish-root');
    const closeBtn = document.getElementById('codeframe-finish-btn');

    const revealFallbackCard = () => {
        if (root) {
            root.classList.remove('is-relaying');
        }
    };

    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            window.close();
        });
    }

    const channel = typeof BroadcastChannel !== 'undefined'
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;

    if (mode === 'completed' && cmid > 0) {
        revealFallbackCard();
        const payload = {
            type: 'codeframe_completed_confirmed',
            cmid: Number(cmid),
            ts: Date.now()
        };
        if (channel) {
            channel.postMessage(payload);
        }
        try {
            localStorage.setItem('codeframe_completed_confirmed', JSON.stringify(payload));
            setTimeout(() => {
                localStorage.removeItem('codeframe_completed_confirmed');
            }, 500);
            // Clean up any legacy keys if present.
            localStorage.removeItem('codeframe_canva_finished_universal');
            localStorage.removeItem('codeframe_completed_cmid');
        } catch (e) {
            revealFallbackCard();
        }
        setTimeout(() => {
            window.close();
        }, 1200);
        return;
    }

    if (mode !== 'confirm' || cmid <= 0) {
        revealFallbackCard();
        return;
    }

    // Mode === 'confirm': attempt instant relay to the open view.php viewer modal.
    const requestId = String(cmid) + '_' + Date.now() + '_' + Math.random().toString(36).slice(2);
    let ackReceived = false;

    const handleAck = (data) => {
        if (!data || data.type !== 'codeframe_ack_confirm') {
            return;
        }
        if (data.requestId !== requestId || Number(data.cmid) !== Number(cmid)) {
            return;
        }
        if (ackReceived) {
            return;
        }
        ackReceived = true;
        window.close();
        // If the browser blocks window.close(), reveal the local confirmation card quickly.
        setTimeout(() => {
            if (!window.closed) {
                revealFallbackCard();
            }
        }, 180);
    };

    if (channel) {
        channel.addEventListener('message', (event) => {
            handleAck(event.data);
        });
    }

    window.addEventListener('storage', (event) => {
        if (event.key === 'codeframe_ack_confirm' && event.newValue) {
            try {
                handleAck(JSON.parse(event.newValue));
            } catch (e) {
                revealFallbackCard();
            }
        }
    });

    const requestPayload = {
        type: 'codeframe_request_confirm',
        cmid: Number(cmid),
        isLegacy: Boolean(isLegacy),
        requestId: requestId,
        ts: Date.now()
    };

    if (channel) {
        channel.postMessage(requestPayload);
    }

    try {
        localStorage.setItem('codeframe_request_confirm', JSON.stringify(requestPayload));
        setTimeout(() => {
            localStorage.removeItem('codeframe_request_confirm');
        }, 400);
    } catch (e) {
        // Ignore storage errors and show fallback confirmation form.
        revealFallbackCard();
    }

    // If no open view.php tab acknowledges within 220ms, show the POST + sesskey confirmation card here.
    setTimeout(() => {
        if (!ackReceived) {
            revealFallbackCard();
        }
    }, 220);
};
