/* global OC, t, $ */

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

window.addEventListener(
    'DOMContentLoaded',
    onContentLoad
);

function onContentLoad() {
    handleVdirSyncerUIAdd();
    handleVdirSyncerUIPairButton();
    handleVdirSyncerUIDelete();
    handleVdirSyncerUIPairRemove();
    handleVdirSyncerUIShortcuts();
}

/**
 * Ctrl/Cmd+Enter submits the form the user is in.
 */
function handleVdirSyncerUIShortcuts() {
    $('#vdirsyncerui-add-form, #vdirsyncerui-pair-form').on('keydown', function (event) {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            if (typeof this.requestSubmit === 'function') {
                this.requestSubmit();
            }
        }
    });
}

function handleVdirSyncerUIAdd() {
    const form = $("#vdirsyncerui-add-form");
    const vdirsyncerUiButton = $("#vdirsyncerui-add-button");

    form.on('submit', (event) => {
        event.preventDefault();

        const vdirsyncerUiAddStorage = $("#vdirsyncerui-add-storage");
        const vdirsyncerUiAddCollection = $("#vdirsyncerui-add-collection");
        const vdirsyncerUiAddUsername = $("#vdirsyncerui-add-username");
        const vdirsyncerUiAddPassword = $("#vdirsyncerui-add-password");
        const vdirsyncerUiAddFingerprint = $("#vdirsyncerui-add-ssc-fp");

        vdsuiClearNotify();
        vdsuiClearFieldErrors(form);

        const errors = [];
        if (false === isValidHttpUrl(vdirsyncerUiAddStorage.val())) {
            errors.push([vdirsyncerUiAddStorage, t('vdirsyncerui', 'The given storage is not a valid url', {})]);
        }
        if ("" === vdirsyncerUiAddCollection.val()) {
            errors.push([vdirsyncerUiAddCollection, t('vdirsyncerui', 'Collection name can not be empty', {})]);
        }
        if ("" === vdirsyncerUiAddUsername.val()) {
            errors.push([vdirsyncerUiAddUsername, t('vdirsyncerui', 'Username can not be empty', {})]);
        }
        if ("" === vdirsyncerUiAddPassword.val()) {
            errors.push([vdirsyncerUiAddPassword, t('vdirsyncerui', 'Password can not be empty', {})]);
        }

        if (errors.length > 0) {
            errors.forEach((e) => vdsuiFieldError(e[0], e[1]));
            errors[0][0].trigger('focus');
            vdsuiAnnounce(
                t('vdirsyncerui', 'The form contains errors.') + ' ' + errors.map((e) => e[1]).join('. ')
            );
            return;
        }

        vdsuiBusy(vdirsyncerUiButton, true);
        vdirsyncerUiButton.after("<span class='password-loading icon icon-loading-small-dark password-state' aria-hidden='true'></span>");

        $.post(
            OC.generateUrl('/apps/vdirsyncerui/personal/add'),
            {
                vdirsyncerUIStorage: vdirsyncerUiAddStorage.val(),
                vdirsyncerUICollection: vdirsyncerUiAddCollection.val(),
                vdirsyncerUIUsername: vdirsyncerUiAddUsername.val(),
                vdirsyncerUIPassword: vdirsyncerUiAddPassword.val(),
                vdirsyncerUIFingerprint: vdirsyncerUiAddFingerprint.val()
            }
        )
            .then(
                (data) => {
                    $(".password-loading").remove();
                    vdsuiBusy(vdirsyncerUiButton, false);
                    addTableRow(data.data);
                    addPairOption(data.data);
                    vdirsyncerUiAddStorage.val('');
                    vdirsyncerUiAddCollection.val('');
                    vdirsyncerUiAddUsername.val('');
                    vdirsyncerUiAddPassword.val('');
                    vdirsyncerUiAddFingerprint.val('');
                    vdsuiNotify('success', t('vdirsyncerui', 'Resource saved'));
                }
            )
            .catch(
                (response) => {
                    genericErrorHandler(response, vdirsyncerUiButton);
                }
            )
        ;
    });
}

function handleVdirSyncerUIPairButton() {
    const form = $("#vdirsyncerui-pair-form");
    const vdirsyncerUiPairButton = $("#vdirsyncerui-pair-button");

    form.on('submit', (event) => {
        event.preventDefault();

        const configId = $("#vdirsyncerui-pair-config-id");
        const referenceId = $("#vdirsyncerui-pair-reference-config-id");

        vdsuiClearNotify();
        vdsuiClearFieldErrors(form);

        const errors = [];
        if ("" === configId.val()) {
            errors.push([configId, t('vdirsyncerui', 'Please choose a resource')]);
        }
        if ("" === referenceId.val()) {
            errors.push([referenceId, t('vdirsyncerui', 'Please choose a reference resource')]);
        }
        if (errors.length > 0) {
            errors.forEach((e) => vdsuiFieldError(e[0], e[1]));
            errors[0][0].trigger('focus');
            vdsuiAnnounce(
                t('vdirsyncerui', 'The form contains errors.') + ' ' + errors.map((e) => e[1]).join('. ')
            );
            return;
        }

        vdsuiBusy(vdirsyncerUiPairButton, true);

        $.post(OC.generateUrl('/apps/vdirsyncerui/personal/add/pair'),
            {
                configId: configId.val(),
                referenceConfigId: referenceId.val()
            }
        )
            .then(
                (data) => {
                    vdsuiBusy(vdirsyncerUiPairButton, false);
                    configId.val('');
                    referenceId.val('');
                    addPair(data.data);
                    vdsuiNotify('success', t('vdirsyncerui', 'Pair saved'));
                }
            )
            .catch(
                (response) => {
                    genericErrorHandler(response, vdirsyncerUiPairButton);
                }
            );
    });
}

function genericErrorHandler(response, button) {
    $(".password-loading").remove();
    vdsuiBusy(button, false);
    vdsuiShowRequestError(response);
}

function handleVdirSyncerUIDelete() {
    // Delegated, so rows added later work without re-binding.
    $(document).on('click', '.vdirsyncerui-add-delete', function () {
        const el = $(this);
        const id = el.data("id");
        if (typeof id === 'undefined') {
            return;
        }

        vdsuiConfirm(
            t('vdirsyncerui', 'Remove Resource'),
            t('vdirsyncerui', 'The resource and all corresponding pairs are going to delete. This process is not revertable.', {}),
            this,
            (confirmed) => {
                if (false === confirmed) {
                    return;
                }

                vdsuiClearNotify();
                vdsuiBusy(el, true);
                $.post(OC.generateUrl('/apps/vdirsyncerui/personal/delete'), {id: id})
                    .then((data) => {
                        el.closest('tr').remove();
                        removePairOption(data.data);
                        vdsuiFocusHeading('vdirsyncerui-resources-heading');
                        vdsuiNotify('success', t('vdirsyncerui', 'Resource {id} deleted', {id: id}));
                    })
                    .catch((response) => {
                        genericErrorHandler(response, el);
                    });
            }
        );
    });
}

function handleVdirSyncerUIPairRemove() {
    $(document).on('click', '.vdirsyncerui-pair-remove-pair', function () {
        const el = $(this);
        const id = el.data("id");
        if (typeof id === 'undefined') {
            return;
        }

        vdsuiConfirm(
            t('vdirsyncerui', 'Remove Pair'),
            t('vdirsyncerui', 'The pair is going to delete. This process is not revertable.', {}),
            this,
            (confirmed) => {
                if (false === confirmed) {
                    return;
                }

                vdsuiClearNotify();
                vdsuiBusy(el, true);
                $.post(OC.generateUrl('/apps/vdirsyncerui/personal/pair/delete'), {id: id})
                    .then(() => {
                        el.closest('li').remove();
                        vdsuiFocusHeading('vdirsyncerui-pairs-heading');
                        vdsuiNotify('success', t('vdirsyncerui', 'Pair deleted'));
                    })
                    .catch((response) => {
                        genericErrorHandler(response, el);
                    });
            }
        );
    });
}

/**
 * @param {string} storage
 * @returns {string}
 */
function vdsuiHostOf(storage) {
    try {
        return new URL(storage).host;
    } catch (_) {
        return storage;
    }
}

/**
 * @param {object} VdirSyncerUIConfig
 */
function addTableRow(VdirSyncerUIConfig) {
    const pairObject = $("#vdirsyncerui-pair-pairs");
    const pairs = $.extend({}, pairObject.data('pairs'));

    pairs[VdirSyncerUIConfig.id] = vdsuiHostOf(VdirSyncerUIConfig.storage);
    pairObject.data('pairs', pairs);

    const fingerprint = (VdirSyncerUIConfig.fingerprint === null ? '' : VdirSyncerUIConfig.fingerprint);
    const cell = (extra) => $('<td class="vdirsyncerui-add-configs-table-data">').addClass(extra || '');
    const span = (text) => $('<span>').text(text);

    const row = $('<tr>')
        .append(cell().append($('<span class="icon-user" aria-hidden="true">')))
        .append(cell().append(span(VdirSyncerUIConfig.id)))
        .append(cell('vdsui--wrap').append(span(VdirSyncerUIConfig.storage)))
        .append(cell().append(span(VdirSyncerUIConfig.collection)))
        .append(cell().append(span(VdirSyncerUIConfig.username)))
        .append(cell('vdsui--wrap vdsui--mono').append(span(fingerprint)))
        .append(cell().append(
            $('<button type="button" class="vdsui--icon-button icon-delete vdirsyncerui-add-delete">')
                .attr('data-id', VdirSyncerUIConfig.id)
                .attr('aria-label', t('vdirsyncerui', 'Delete resource {id}', {id: VdirSyncerUIConfig.id}))
        ));

    $("#vdirsyncerui-add-configs-table tbody").append(row);
}

/**
 * @param {object} vdirSyncerUIConfig
 */
function addPairOption(vdirSyncerUIConfig) {
    const text = '(' + vdirSyncerUIConfig.id + ') ' + vdsuiHostOf(vdirSyncerUIConfig.storage) + ' [' + vdirSyncerUIConfig.collection + ']';

    $('#vdirsyncerui-pair-config-id, #vdirsyncerui-pair-reference-config-id')
        .append($('<option>', {
            value: vdirSyncerUIConfig.id,
            text: text
        }));
}

function removePairOption(vdirSyncerUI) {
    $("#vdirsyncerui-pair-config-id option, #vdirsyncerui-pair-reference-config-id option")
        .filter(function () {
            return String($(this).val()) === String(vdirSyncerUI.id);
        })
        .remove();

    $("#vdirsyncerui-pair-actions .actions__item").each(
        (i, v) => {
            const element = $(v);
            if (
                parseInt(element.data("config-id")) === parseInt(vdirSyncerUI.id)
                || parseInt(element.data("reference-id")) === parseInt(vdirSyncerUI.id)
            ) {
                element.remove();
            }
        }
    );
}

/**
 * @param {object} pair
 */
function addPair(pair) {
    const pairs = $("#vdirsyncerui-pair-pairs").data('pairs') || {};
    const configId = parseInt(pair.configId);
    const referenceId = parseInt(pair.reference_config_id);
    const description = (id) => $('<span class="actions__item__description">')
        .text((pairs[id] || '') + ' (' + id + ')');

    const item = $('<li class="actions__item colored more">')
        .attr('data-config-id', configId)
        .attr('data-reference-id', referenceId)
        .append(description(configId))
        .append($('<span class="vdirsyncerui-divider" aria-hidden="true">'))
        .append(description(referenceId))
        .append($('<span class="actions__item__description">').append(
            $('<button type="button" class="vdsui--icon-button icon-delete vdirsyncerui-pair-remove-pair">')
                .attr('data-id', pair.id)
                .attr('aria-label', t('vdirsyncerui', 'Delete pair {a} and {b}', {a: configId, b: referenceId}))
        ));

    $("#vdirsyncerui-pair-actions").append(item);
}
