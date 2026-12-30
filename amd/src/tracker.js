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
 * JavaScript tracking module for Codeframe activity.
 *
 * Handles automatic completion via validated iframe postMessage events (HTML5 / Genially)
 * and renders an in-viewer native <dialog> confirmation modal for external hyperlink
 * activities (Canva, Google Slides) with full support for fullscreen mode.
 *
 * @module     mod_codeframe/tracker
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import * as Ajax from 'core/ajax';
import * as Log from 'core/log';
import * as Str from 'core/str';
import * as Notification from 'core/notification';

const CHANNEL_NAME = 'mod_codeframe_channel';

/**
 * Initialize the Codeframe completion tracker and in-viewer confirmation modal.
 *
 * @param {Number} cmid Course module ID.
 * @param {Number} courseid Course ID.
 */
export const init = (cmid, courseid) => {
    Log.debug('Codeframe tracker AMD module initialized for CMID: ' + cmid);
    var lastTriggerTime = 0;
    var processedRequests = {};

    var dialog = document.getElementById('codeframe_confirm_modal_' + cmid);
    var acceptBtn = document.getElementById('codeframe_confirm_accept_' + cmid);
    var cancelBtn = document.getElementById('codeframe_confirm_cancel_' + cmid);
    var wrapper = dialog ? dialog.closest('.codeframe_wrapper') : null;

    var channel = typeof BroadcastChannel !== 'undefined'
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;

    /**
     * Close the in-viewer confirmation modal safely.
     */
    function closeConfirmModal() {
        if (!dialog) {
            return;
        }
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        }
        dialog.classList.remove('is-fallback-open');
    }

    /**
     * Open the in-viewer native <dialog> confirmation modal (including over fullscreen).
     */
    function openConfirmModal() {
        if (!dialog) {
            return;
        }

        // If an inner cross-origin iframe (e.g. Canva/Slides internal fullscreen) holds fullscreen,
        // exit it so the parent <dialog> is visible. When .codeframe_wrapper itself holds fullscreen,
        // <dialog> is inside .codeframe_wrapper and renders directly on top in the browser Top Layer.
        var fsEl = document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.mozFullScreenElement ||
            document.msFullscreenElement;
        if (fsEl && wrapper && fsEl !== wrapper && !dialog.contains(fsEl)) {
            if (document.exitFullscreen) {
                document.exitFullscreen().catch(function() {
                    return;
                });
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            }
        }

        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                try {
                    dialog.showModal();
                } catch (err) {
                    dialog.classList.add('is-fallback-open');
                }
            }
        } else {
            dialog.classList.add('is-fallback-open');
        }

        if (acceptBtn) {
            acceptBtn.focus();
        }
    }

    if (acceptBtn) {
        acceptBtn.addEventListener('click', function() {
            closeConfirmModal();
            triggerCompletion(true);
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            closeConfirmModal();
        });
    }

    if (dialog) {
        dialog.addEventListener('click', function(event) {
            if (event.target === dialog) {
                closeConfirmModal();
            }
        });
    }

    /**
     * Checks whether sourceWin is targetWin or one of its descendant frames.
     *
     * @param {Window} sourceWin The window that posted the message.
     * @param {Window} targetWin The activity iframe contentWindow.
     * @return {Boolean}
     */
    function isDescendantWindow(sourceWin, targetWin) {
        if (!sourceWin || !targetWin) {
            return false;
        }
        if (sourceWin === targetWin) {
            return true;
        }
        try {
            var current = sourceWin;
            var depth = 0;
            while (current && current !== current.parent && depth < 10) {
                current = current.parent;
                if (current === targetWin) {
                    return true;
                }
                depth++;
            }
        } catch (err) {
            return false;
        }
        return false;
    }

    /**
     * Validates that a postMessage event comes from the activity iframe.
     *
     * @param {MessageEvent} event The received message event.
     * @return {Boolean}
     */
    function isTrustedMessageSource(event) {
        if (!event.source || event.source === window) {
            return false;
        }

        var iframe = document.querySelector('#codeframeembed iframe');
        if (!iframe || !iframe.getAttribute('src')) {
            return false;
        }

        var iframeOrigin = '';
        var iframeProtocol = '';
        try {
            var iframeUrl = new URL(iframe.src, window.location.href);
            iframeOrigin = iframeUrl.origin;
            iframeProtocol = iframeUrl.protocol;
        } catch (err) {
            return false;
        }

        if (iframeOrigin === window.location.origin) {
            return event.origin === window.location.origin && event.source === iframe.contentWindow;
        }

        if (iframeProtocol === 'http:' || iframeProtocol === 'https:') {
            var isHttpsOrigin = false;
            try {
                isHttpsOrigin = (new URL(event.origin)).protocol === 'https:';
            } catch (err) {
                isHttpsOrigin = false;
            }
            return (event.source === iframe.contentWindow) ||
                (event.origin === iframeOrigin) ||
                (isHttpsOrigin && isDescendantWindow(event.source, iframe.contentWindow));
        }

        return false;
    }

    window.addEventListener('message', function(event) {
        if (!isTrustedMessageSource(event)) {
            return;
        }

        var isCompleted = false;
        var showAlert = false;

        var msgString = '';
        if (typeof event.data === 'string') {
            msgString = event.data;
        } else if (event.data && typeof event.data === 'object' && event.data.message) {
            msgString = event.data.message;
        }

        if (msgString === 'codeframe_completed') {
            isCompleted = true;
        } else if (msgString === 'codeframe_completed_alert') {
            isCompleted = true;
            showAlert = true;
        }

        if (isCompleted) {
            triggerCompletion(showAlert);
        }
    });

    /**
     * Handle incoming finish confirmation requests or confirmed fallback completions from finish.php.
     *
     * @param {Object} data Parsed cross-tab payload.
     */
    function handleCrossTabMessage(data) {
        if (!data || Number(data.cmid) !== Number(cmid)) {
            return;
        }

        if (data.type === 'codeframe_request_confirm' && data.requestId) {
            if (processedRequests[data.requestId]) {
                return;
            }
            processedRequests[data.requestId] = true;

            var ackPayload = {
                type: 'codeframe_ack_confirm',
                requestId: data.requestId,
                cmid: Number(cmid),
                ts: Date.now()
            };
            if (channel) {
                channel.postMessage(ackPayload);
            }
            try {
                localStorage.setItem('codeframe_ack_confirm', JSON.stringify(ackPayload));
                setTimeout(function() {
                    localStorage.removeItem('codeframe_ack_confirm');
                }, 400);
            } catch (err) {
                Log.debug('Codeframe storage write skipped: ' + err);
            }

            openConfirmModal();
        } else if (data.type === 'codeframe_completed_confirmed') {
            closeConfirmModal();
            updateCompletionUi(true);
        }
    }

    if (channel) {
        channel.addEventListener('message', function(event) {
            handleCrossTabMessage(event.data);
        });
    }

    window.addEventListener('storage', function(e) {
        if ((e.key === 'codeframe_request_confirm' || e.key === 'codeframe_completed_confirmed') && e.newValue) {
            try {
                handleCrossTabMessage(JSON.parse(e.newValue));
            } catch (err) {
                Log.debug('Codeframe storage parse skipped: ' + err);
            }
        }
    });

    /**
     * Update the Moodle completion UI region and optionally display a success toast.
     *
     * @param {Boolean} showAlert Whether to display a success notification.
     */
    function updateCompletionUi(showAlert) {
        if (showAlert) {
            Str.get_string('success_completed', 'mod_codeframe').done(function(msg) {
                Notification.addNotification({
                    message: msg,
                    type: 'success'
                });
            }).fail(function() {
                Notification.addNotification({
                    message: 'Activity successfully marked as complete.',
                    type: 'success'
                });
            });
        }

        var completionRegion = document.querySelector('[data-region="completion-info"]');
        if (!completionRegion) {
            return;
        }

        var elements = completionRegion.querySelectorAll('*');
        elements.forEach(function(el) {
            var cls = el.className || '';
            if (typeof cls === 'string' && (cls.indexOf('badge') > -1 ||
                    cls.indexOf('btn') > -1 || cls.indexOf('alert') > -1 ||
                    cls.indexOf('bg-') > -1)) {
                el.style.setProperty('background-color', '#198754', 'important');
                el.style.setProperty('color', '#ffffff', 'important');
                el.style.setProperty('border-color', '#198754', 'important');
            }
        });

        Str.get_strings([
            {key: 'todo', component: 'core_completion'},
            {key: 'done', component: 'core_completion'},
            {key: 'todo', component: 'mod_codeframe'},
            {key: 'done', component: 'mod_codeframe'}
        ]).done(function(strings) {
            var coreTodo = strings[0];
            var coreDone = strings[1];
            var modTodo = strings[2];
            var modDone = strings[3];

            var listItems = completionRegion.querySelectorAll('li');
            if (listItems.length > 0) {
                listItems.forEach(function(li) {
                    li.style.setProperty('color', '#198754', 'important');
                    li.style.setProperty('font-weight', 'bold', 'important');
                });
            } else {
                var walker = document.createTreeWalker(
                    completionRegion,
                    NodeFilter.SHOW_TEXT,
                    null,
                    false
                );
                var node = walker.nextNode();
                while (node) {
                    if (modTodo && node.nodeValue.indexOf(modTodo) > -1) {
                        node.nodeValue = node.nodeValue.replace(modTodo, modDone);
                    } else if (coreTodo && node.nodeValue.indexOf(coreTodo) > -1) {
                        node.nodeValue = node.nodeValue.replace(coreTodo, coreDone);
                    }
                    node = walker.nextNode();
                }
            }
        });
    }

    /**
     * Triggers the completion state for this Codeframe instance via authenticated POST + sesskey AJAX.
     *
     * @param {Boolean} showAlert Whether to show a success notification after completion.
     */
    function triggerCompletion(showAlert) {
        var now = Date.now();
        if (now - lastTriggerTime < 2000) {
            return;
        }
        lastTriggerTime = now;

        Log.debug('Codeframe completed signal received. Sending AJAX request...');

        Ajax.call([{
            methodname: 'mod_codeframe_mark_completed',
            args: {
                cmid: cmid,
                courseid: courseid
            }
        }])[0].then(function(result) {
            Log.debug('AJAX completion response success:', result);
            if (result && result.status) {
                updateCompletionUi(showAlert);
            }
            return result;
        }).catch(function(error) {
            Log.error('AJAX completion response failure:', error);
        });
    }
};
