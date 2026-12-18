<?php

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

use OCA\VdirSyncerUI\Db\Config\VdirSyncerUIConfig;
use OCA\VdirSyncerUI\Db\Pair\VdirSyncerUIConfigPair;
use OCP\IL10N;

/**
 * @var VdirSyncerUIConfig[]   $vdirsyncerUiConfigs
 * @var VdirSyncerUIConfigPair $mapping
 * @var IL10N                  $l
 */
$names = [];

foreach ($vdirsyncerUiConfigs as $vdirsyncerUiConfig) {
    $parsed = parse_url($vdirsyncerUiConfig->getStorage());
    $names[$vdirsyncerUiConfig->getId()] = $parsed['host'] ?? ($parsed['path'] ?? '');
}

?>
<div class="app" id="vdirsyncerui-app">
    <div class="app-content section">
        <h2 class="inlineblock" id="vdirsyncerui-heading"><?php p($l->t('vdirsyncer UI Configuration')); ?></h2>

        <?php /* Live regions: always present in the DOM so screen readers register them. */ ?>
        <div id="vdirsyncerui-status" class="hidden-visually" role="status" aria-live="polite" aria-atomic="true"></div>
        <div id="vdirsyncerui-feedback" class="vdsui--feedback" hidden></div>

        <section class="section" aria-labelledby="vdirsyncerui-resources-heading">
            <h2 id="vdirsyncerui-resources-heading"><?php p($l->t('Existing Resources')); ?></h2>
            <p class="vdirsyncerui-add-hint hidden-when-empty">
                <?php p($l->t('CalDav-Resources in your account')); ?>
            </p>
            <table id="vdirsyncerui-add-configs-table">
                <caption class="hidden-visually"><?php p($l->t('CalDav-Resources in your account')); ?></caption>
                <thead>
                <tr>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><span class="hidden-visually"><?php p($l->t('Type')); ?></span></th>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><?php p($l->t('ID')); ?></th>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><?php p($l->t('Storage')); ?></th>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><?php p($l->t('Collection')); ?></th>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><?php p($l->t('Username')); ?></th>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><?php p($l->t('Fingerprint')); ?></th>
                    <th scope="col" class="vdirsyncerui-add-configs-table-header"><span class="hidden-visually"><?php p($l->t('Actions')); ?></span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($vdirsyncerUiConfigs as $vdirsyncerUiConfig) { ?>
                    <tr>
                        <td class="vdirsyncerui-add-configs-table-data">
                            <span class="icon-user" aria-hidden="true"></span>
                        </td>
                        <td class="vdirsyncerui-add-configs-table-data">
                            <span><?php p($vdirsyncerUiConfig->getId()); ?></span>
                        </td>
                        <td class="vdirsyncerui-add-configs-table-data vdsui--wrap">
                            <span><?php p($vdirsyncerUiConfig->getStorage()); ?></span>
                        </td>
                        <td class="vdirsyncerui-add-configs-table-data">
                            <span><?php p($vdirsyncerUiConfig->getCollection()); ?></span>
                        </td>
                        <td class="vdirsyncerui-add-configs-table-data">
                            <span><?php p($vdirsyncerUiConfig->getUsername()); ?></span>
                        </td>
                        <td class="vdirsyncerui-add-configs-table-data vdsui--wrap vdsui--mono">
                            <span><?php p($vdirsyncerUiConfig->getFingerprint()); ?></span>
                        </td>
                        <td class="vdirsyncerui-add-configs-table-data">
                            <button type="button"
                                    class="vdsui--icon-button icon-delete vdirsyncerui-add-delete"
                                    data-id="<?php p($vdirsyncerUiConfig->getId()); ?>"
                                    aria-label="<?php p($l->t('Delete resource %s', [$vdirsyncerUiConfig->getId()])); ?>"
                            ></button>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <div class="hidden" id="vdirsyncerui-pair-pairs"
                 data-pairs="<?php p(json_encode($names)); ?>"></div>
            <div class="vdirsyncerui-setting-box">
                <form id="vdirsyncerui-add-form" method="POST" novalidate aria-labelledby="vdirsyncerui-add-form-heading">
                    <h3 id="vdirsyncerui-add-form-heading"><?php p($l->t('Add resource')); ?></h3>
                    <p class="vdirsyncerui-add-hint"><?php p($l->t('Fields marked with * are required.')); ?></p>

                    <label for="vdirsyncerui-add-storage"><?php p($l->t('Storage')); ?> <span aria-hidden="true">*</span></label>
                    <input
                            type="url"
                            id="vdirsyncerui-add-storage"
                            name="vdirsyncerui-add-storage"
                            required
                            aria-required="true"
                            aria-describedby="vdirsyncerui-add-storage-error"
                            placeholder="https://"
                            value=""
                            autocomplete="off"
                            autocapitalize="none"
                    />
                    <p class="vdsui--field-error" id="vdirsyncerui-add-storage-error" hidden></p>

                    <label for="vdirsyncerui-add-collection"><?php p($l->t('Collection')); ?> <span aria-hidden="true">*</span></label>
                    <input
                            type="text"
                            id="vdirsyncerui-add-collection"
                            name="vdirsyncerui-add-collection"
                            required
                            aria-required="true"
                            aria-describedby="vdirsyncerui-add-collection-error"
                            value=""
                            autocomplete="off"
                            autocapitalize="none"
                    />
                    <p class="vdsui--field-error" id="vdirsyncerui-add-collection-error" hidden></p>

                    <label for="vdirsyncerui-add-username"><?php p($l->t('Username')); ?> <span aria-hidden="true">*</span></label>
                    <input
                            type="text"
                            id="vdirsyncerui-add-username"
                            name="vdirsyncerui-add-username"
                            required
                            aria-required="true"
                            aria-describedby="vdirsyncerui-add-username-error"
                            value=""
                            autocomplete="username"
                            autocapitalize="none"
                    />
                    <p class="vdsui--field-error" id="vdirsyncerui-add-username-error" hidden></p>

                    <label for="vdirsyncerui-add-password"><?php p($l->t('Password')); ?> <span aria-hidden="true">*</span></label>
                    <input
                            type="password"
                            id="vdirsyncerui-add-password"
                            name="vdirsyncerui-add-password"
                            required
                            aria-required="true"
                            aria-describedby="vdirsyncerui-add-password-error"
                            value=""
                            autocomplete="current-password"
                            autocapitalize="none"
                    />
                    <p class="vdsui--field-error" id="vdirsyncerui-add-password-error" hidden></p>

                    <label for="vdirsyncerui-add-ssc-fp"><?php p($l->t('Self Signed Certificate')); ?></label>
                    <input
                            type="text"
                            id="vdirsyncerui-add-ssc-fp"
                            name="vdirsyncerui-add-ssc-fp"
                            aria-describedby="vdirsyncerui-add-ssc-fp-hint vdirsyncerui-add-ssc-fp-error"
                            placeholder="<?php p($l->t('Self Signed SSL Certificate SHA256 Fingerprint')); ?>"
                            value=""
                            autocomplete="off"
                            autocapitalize="none"
                    />
                    <p class="vdsui--field-error" id="vdirsyncerui-add-ssc-fp-error" hidden></p>
                    <p id="vdirsyncerui-add-ssc-fp-hint" class="vdsui--hint">
                        <?= $l->t('Please place the SHA256 Fingerprint colon separated, for instance: 94:FD:7A:CB:50:75:A4:69:82:0A:F8:23:DF:07:FC:69:3E:CD:90:CA. Please consult the <a href="http://vdirsyncer.pimutils.org/en/stable/ssl-tutorial.html" target="_blank" rel="noopener noreferrer">vdirsyncer documentation</a> for further information') ?>
                        <span class="hidden-visually"><?php p($l->t('(opens in a new tab)')); ?></span>
                    </p>
                    <div class="clear"></div>

                    <input id="vdirsyncerui-add-button" type="submit" value="<?php p($l->t('Save')); ?>"/>
                    <span id="vdirsyncerui-add-msg" class="msg success hidden" aria-hidden="true"><?php p($l->t('Saved')); ?></span>
                </form>
            </div>
        </section>
        <section class="section" aria-labelledby="vdirsyncerui-pairs-heading">
            <h2 id="vdirsyncerui-pairs-heading"><?php p($l->t('Existing Pairs')); ?></h2>
            <p class="vdirsyncerui-pair-hint"><?php p($l->t('The following CalDav Resources are syncronised bidirectionally')); ?></p>
            <ul class="actions" id="vdirsyncerui-pair-actions">
                <?php
                foreach ($vdirsyncerUiConfigs as $vdirsyncerUiConfig) {
                    foreach ($vdirsyncerUiConfig->getPairs() as $mapping) { ?>
                        <li class="actions__item colored more"
                            data-config-id="<?php p($mapping->getConfigId()); ?>"
                            data-reference-id="<?php p($mapping->getReferenceConfigId()); ?>">
                            <span class="actions__item__description">
                                <?php p(($names[$mapping->getConfigId()] ?? '') . ' (' . $mapping->getConfigId() . ')'); ?>
                            </span>
                            <span class="vdirsyncerui-divider" aria-hidden="true"></span>
                            <span class="actions__item__description">
                                <?php p(($names[$mapping->getReferenceConfigId()] ?? '') . ' (' . $mapping->getReferenceConfigId() . ')'); ?>
                            </span>
                            <span class="actions__item__description">
                                <button type="button"
                                        class="vdsui--icon-button icon-delete vdirsyncerui-pair-remove-pair"
                                        data-id="<?php p($mapping->getId()); ?>"
                                        aria-label="<?php p($l->t('Delete pair %1$s and %2$s', [$mapping->getConfigId(), $mapping->getReferenceConfigId()])); ?>"
                                ></button>
                            </span>
                        </li>
                    <?php }
                }
                ?>
            </ul>
            <div class="vdirsyncerui-setting-box">
                <form id="vdirsyncerui-pair-form" method="POST" novalidate aria-labelledby="vdirsyncerui-pair-form-heading">
                    <h3 id="vdirsyncerui-pair-form-heading"><?php p($l->t('Add pair')); ?></h3>

                    <label for="vdirsyncerui-pair-config-id"><?php p($l->t('Config ID')); ?> <span aria-hidden="true">*</span></label>
                    <select
                            id="vdirsyncerui-pair-config-id"
                            name="vdirsyncerui-pair-config-id"
                            required
                            aria-required="true"
                            aria-describedby="vdirsyncerui-pair-config-id-error"
                    >
                        <option value=""><?php p($l->t('Config ID')); ?></option>
                        <?php foreach ($vdirsyncerUiConfigs as $vdirsyncerUiConfig) { ?>
                            <option value="<?php p($vdirsyncerUiConfig->getId()); ?>"><?php
                                p('(' . $vdirsyncerUiConfig->getId() . ') ' . ($names[$vdirsyncerUiConfig->getId()] ?? '') . ' [' . $vdirsyncerUiConfig->getCollection() . ']'); ?></option>
                        <?php } ?>
                    </select>
                    <p class="vdsui--field-error" id="vdirsyncerui-pair-config-id-error" hidden></p>

                    <label for="vdirsyncerui-pair-reference-config-id"><?php p($l->t('Reference Config ID')); ?> <span aria-hidden="true">*</span></label>
                    <select
                            id="vdirsyncerui-pair-reference-config-id"
                            name="vdirsyncerui-pair-reference-config-id"
                            required
                            aria-required="true"
                            aria-describedby="vdirsyncerui-pair-reference-config-id-error"
                    >
                        <option value=""><?php p($l->t('Reference Config ID')); ?></option>
                        <?php foreach ($vdirsyncerUiConfigs as $vdirsyncerUiConfig) { ?>
                            <option value="<?php p($vdirsyncerUiConfig->getId()); ?>"><?php
                                p('(' . $vdirsyncerUiConfig->getId() . ') ' . ($names[$vdirsyncerUiConfig->getId()] ?? '') . ' [' . $vdirsyncerUiConfig->getCollection() . ']'); ?></option>
                        <?php } ?>
                    </select>
                    <p class="vdsui--field-error" id="vdirsyncerui-pair-reference-config-id-error" hidden></p>

                    <input id="vdirsyncerui-pair-button" type="submit" value="<?php p($l->t('Save')); ?>"/>
                    <span id="vdirsyncerui-pair-msg" class="msg success hidden" aria-hidden="true"><?php p($l->t('Saved')); ?></span>
                </form>
            </div>
        </section>

        <section class="section" aria-labelledby="vdirsyncerui-a11y-heading">
            <h2 id="vdirsyncerui-a11y-heading"><?php p($l->t('Accessibility')); ?></h2>
            <p class="vdirsyncerui-add-hint"><?php p($l->t('These settings are stored in this browser only.')); ?></p>
            <label for="vdirsyncerui-a11y-fontsize"><?php p($l->t('Font size')); ?></label>
            <select id="vdirsyncerui-a11y-fontsize">
                <option value="100">100 %</option>
                <option value="115">115 %</option>
                <option value="130">130 %</option>
            </select>
            <p>
                <input type="checkbox" class="checkbox" id="vdirsyncerui-a11y-motion">
                <label for="vdirsyncerui-a11y-motion"><?php p($l->t('Reduce animations')); ?></label>
            </p>
            <p>
                <input type="checkbox" class="checkbox" id="vdirsyncerui-a11y-contrast">
                <label for="vdirsyncerui-a11y-contrast"><?php p($l->t('High contrast')); ?></label>
            </p>
            <p class="vdsui--hint"><?php p($l->t('Tip: Ctrl+Enter submits the form you are in.')); ?></p>
        </section>

        <dialog id="vdirsyncerui-dialog" class="vdsui--dialog" aria-labelledby="vdirsyncerui-dialog-title" aria-describedby="vdirsyncerui-dialog-text">
            <form method="dialog">
                <h3 id="vdirsyncerui-dialog-title"></h3>
                <p id="vdirsyncerui-dialog-text"></p>
                <div class="vdsui--dialog-actions">
                    <button type="submit" value="cancel" id="vdirsyncerui-dialog-cancel"><?php p($l->t('Cancel')); ?></button>
                    <button type="submit" value="confirm" id="vdirsyncerui-dialog-confirm" class="primary"><?php p($l->t('Delete')); ?></button>
                </div>
            </form>
        </dialog>

        <div class="vdsui--container">
            <div class="vdsui--us--logo" aria-hidden="true">
            </div>
            <div class="vdsui--text">
                <p>
                    vdirsyncer UI is a service by <a class="vdsui--link" href="https://ucar-solutions.de/"
                                                     target="_blank" rel="noopener noreferrer">Ucar Solutions UG
                        (haftungsbeschränkt)<span class="hidden-visually"> <?php p($l->t('(opens in a new tab)')); ?></span></a>
                </p>
            </div>
        </div>
    </div>
</div>
