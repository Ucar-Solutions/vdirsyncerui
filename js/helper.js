/**
 * @copyright Copyright (c) 2022 Dogan Ucar <info@ucar-solutions.de>
 *
 * @license   GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 *
 */
/* global t, $ */

function isValidHttpUrl(string) {
    let url;

    try {
        url = new URL(string);
    } catch (_) {
        return false;
    }

    return url.protocol === "http:" || url.protocol === "https:";
}

/**
 * Announce a message to screen readers via the polite live region.
 * The region is cleared first so identical messages are announced again.
 *
 * @param {string} message
 */
function vdsuiAnnounce(message) {
    const region = document.getElementById('vdirsyncerui-status');
    if (null === region) {
        return;
    }
    region.textContent = '';
    window.setTimeout(() => {
        region.textContent = message;
    }, 50);
}

/**
 * Human friendly texts for backend error codes and HTTP states.
 *
 * @param {string|undefined} code
 * @param {number} status
 * @returns {{title: string, cause: string, steps: string[]}}
 */
function vdsuiErrorInfo(code, status) {
    switch (code) {
        case 'invalid_storage':
            return {
                title: t('vdirsyncerui', 'The storage address was rejected'),
                cause: t('vdirsyncerui', 'The address is not a valid URL or contains characters that are not allowed.'),
                steps: [
                    t('vdirsyncerui', 'Use the full address, for example https://cloud.example.org/remote.php/dav/.'),
                    t('vdirsyncerui', 'Remove spaces, quotes and backslashes.')
                ]
            };
        case 'invalid_collection':
            return {
                title: t('vdirsyncerui', 'The collection name was rejected'),
                cause: t('vdirsyncerui', 'The collection name contains characters that are not allowed.'),
                steps: [t('vdirsyncerui', 'Use only letters, digits, dashes and underscores.')]
            };
        case 'invalid_credentials':
            return {
                title: t('vdirsyncerui', 'The user name or password was rejected'),
                cause: t('vdirsyncerui', 'They contain characters that cannot be stored safely.'),
                steps: [
                    t('vdirsyncerui', 'Check the user name and password.'),
                    t('vdirsyncerui', 'Create an app password in your CalDAV service and use it instead.')
                ]
            };
        case 'invalid_fingerprint':
            return {
                title: t('vdirsyncerui', 'The fingerprint was rejected'),
                cause: t('vdirsyncerui', 'The fingerprint is not a colon separated SHA256 value.'),
                steps: [t('vdirsyncerui', 'Copy the fingerprint exactly as shown by your certificate, for example 94:FD:7A:CB:...')]
            };
        case 'duplicate_collection':
            return {
                title: t('vdirsyncerui', 'This resource already exists'),
                cause: t('vdirsyncerui', 'A resource with the same storage, collection and user name is already saved.'),
                steps: [t('vdirsyncerui', 'Check the list of existing resources above.')]
            };
        case 'already_paired':
            return {
                title: t('vdirsyncerui', 'These resources are already paired'),
                cause: t('vdirsyncerui', 'A pair with these two resources already exists.'),
                steps: [t('vdirsyncerui', 'Check the list of existing pairs above.')]
            };
        case 'insert_failed':
            return {
                title: t('vdirsyncerui', 'The pair could not be saved'),
                cause: t('vdirsyncerui', 'The server could not write the synchronisation configuration.'),
                steps: [
                    t('vdirsyncerui', 'Try again.'),
                    t('vdirsyncerui', 'If it keeps failing, ask your administrator to check the Nextcloud log.')
                ]
            };
    }

    if (status === 0) {
        return {
            title: t('vdirsyncerui', 'The server could not be reached'),
            cause: t('vdirsyncerui', 'The request did not arrive. The connection may be interrupted.'),
            steps: [
                t('vdirsyncerui', 'Check your internet connection.'),
                t('vdirsyncerui', 'Try again in a moment.')
            ]
        };
    }
    if (status === 401 || status === 403 || status === 412) {
        return {
            title: t('vdirsyncerui', 'Your session is no longer valid'),
            cause: t('vdirsyncerui', 'The server did not accept the request.'),
            steps: [t('vdirsyncerui', 'Reload this page and log in again if asked.')]
        };
    }
    if (status === 404 || code === 'not_found') {
        return {
            title: t('vdirsyncerui', 'The entry was not found'),
            cause: t('vdirsyncerui', 'It may already have been deleted.'),
            steps: [t('vdirsyncerui', 'Reload this page to see the current state.')]
        };
    }
    return {
        title: t('vdirsyncerui', 'Something went wrong'),
        cause: t('vdirsyncerui', 'The server reported an unexpected error.'),
        steps: [
            t('vdirsyncerui', 'Try again.'),
            t('vdirsyncerui', 'If it keeps failing, ask your administrator to check the Nextcloud log.')
        ]
    };
}

/**
 * Shows a visible message that does not rely on colour alone (icon + label + text).
 *
 * @param {'success'|'error'} kind
 * @param {string} title
 * @param {{cause?: string, steps?: string[], details?: string}} [extra]
 */
function vdsuiNotify(kind, title, extra) {
    const box = $('#vdirsyncerui-feedback');
    const isError = kind === 'error';
    extra = extra || {};

    box.empty()
        .attr('class', 'vdsui--feedback vdsui--feedback-' + kind)
        .attr('role', isError ? 'alert' : 'status')
        .attr('tabindex', '-1');

    const heading = $('<p class="vdsui--feedback-title">');
    heading.append($('<span class="vdsui--feedback-icon" aria-hidden="true">').text(isError ? '✕' : '✓'));
    heading.append($('<strong>').text((isError ? t('vdirsyncerui', 'Error') : t('vdirsyncerui', 'Success')) + ': '));
    heading.append(document.createTextNode(title));
    box.append(heading);

    if (extra.cause) {
        box.append($('<p>').text(extra.cause));
    }
    if (extra.steps && extra.steps.length > 0) {
        box.append($('<p>').append($('<strong>').text(t('vdirsyncerui', 'What you can do:'))));
        const list = $('<ul>');
        extra.steps.forEach((step) => list.append($('<li>').text(step)));
        box.append(list);
    }
    if (extra.details) {
        const details = $('<details class="vdsui--details">');
        details.append($('<summary>').text(t('vdirsyncerui', 'Technical details')));
        details.append($('<pre class="vdsui--log">').text(extra.details));
        box.append(details);
    }

    box.prop('hidden', false);
    if (isError) {
        box.trigger('focus');
    }
    vdsuiAnnounce((isError ? t('vdirsyncerui', 'Error') : t('vdirsyncerui', 'Success')) + ': ' + title);
}

function vdsuiClearNotify() {
    $('#vdirsyncerui-feedback').prop('hidden', true).empty();
}

/**
 * @param {object} response jqXHR
 */
function vdsuiShowRequestError(response) {
    const json = response && response.responseJSON ? response.responseJSON : {};
    const status = response ? response.status : 0;
    const info = vdsuiErrorInfo(json.code, status);
    const raw = json.message ? json.message : '';
    vdsuiNotify('error', info.title, {
        cause: info.cause,
        steps: info.steps,
        details: 'HTTP ' + status + (raw ? '\n' + raw : '')
    });
}

/**
 * @param {jQuery} input
 * @param {string} message
 */
function vdsuiFieldError(input, message) {
    input.attr('aria-invalid', 'true');
    $('#' + input.attr('id') + '-error').text(message).prop('hidden', false);
}

function vdsuiClearFieldErrors(form) {
    form.find('[aria-invalid]').removeAttr('aria-invalid');
    form.find('.vdsui--field-error').prop('hidden', true).text('');
}

/**
 * Busy state for a submit/delete button.
 *
 * @param {jQuery} button
 * @param {boolean} busy
 */
function vdsuiBusy(button, busy) {
    button.prop('disabled', busy).attr('aria-busy', busy ? 'true' : 'false');
    if (busy) {
        vdsuiAnnounce(t('vdirsyncerui', 'Saving …'));
    }
}

/**
 * Accessible confirmation dialog based on <dialog>.
 * Focus lands on "Cancel", Escape cancels, focus returns to the opener.
 *
 * @param {string} title
 * @param {string} text
 * @param {HTMLElement} opener
 * @param {function(boolean): void} callback
 */
function vdsuiConfirm(title, text, opener, callback) {
    const dialog = document.getElementById('vdirsyncerui-dialog');

    if (null === dialog || typeof dialog.showModal !== 'function') {
        callback(window.confirm(title + '\n\n' + text));
        return;
    }

    document.getElementById('vdirsyncerui-dialog-title').textContent = title;
    document.getElementById('vdirsyncerui-dialog-text').textContent = text;

    const onClose = () => {
        dialog.removeEventListener('close', onClose);
        const confirmed = dialog.returnValue === 'confirm';
        if (!confirmed && opener && document.body.contains(opener)) {
            opener.focus();
        }
        callback(confirmed);
    };
    dialog.returnValue = '';
    dialog.addEventListener('close', onClose);
    dialog.showModal();
}

/**
 * Moves focus to the section heading, used after an element was removed.
 *
 * @param {string} headingId
 */
function vdsuiFocusHeading(headingId) {
    const heading = document.getElementById(headingId);
    if (heading) {
        heading.setAttribute('tabindex', '-1');
        heading.focus();
    }
}
