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
/* Personal accessibility preferences, stored in this browser only. */

(function () {
    const KEYS = {fontsize: 'vdsui.fontsize', motion: 'vdsui.motion', contrast: 'vdsui.contrast'};

    function read(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (_) {
            return null;
        }
    }

    function write(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (_) {
            // storage unavailable: preference only applies for this page view
        }
    }

    function apply(app, prefs) {
        app.setAttribute('data-vdsui-fontsize', prefs.fontsize);
        app.setAttribute('data-vdsui-motion', prefs.motion ? 'reduced' : 'full');
        app.setAttribute('data-vdsui-contrast', prefs.contrast ? 'high' : 'normal');
    }

    window.addEventListener('DOMContentLoaded', function () {
        const app = document.getElementById('vdirsyncerui-app');
        if (null === app) {
            return;
        }

        const storedMotion = read(KEYS.motion);
        const prefs = {
            fontsize: ['100', '115', '130'].includes(read(KEYS.fontsize)) ? read(KEYS.fontsize) : '100',
            motion: storedMotion === null
                ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
                : storedMotion === '1',
            contrast: read(KEYS.contrast) === '1'
        };

        const fontsize = document.getElementById('vdirsyncerui-a11y-fontsize');
        const motion = document.getElementById('vdirsyncerui-a11y-motion');
        const contrast = document.getElementById('vdirsyncerui-a11y-contrast');

        fontsize.value = prefs.fontsize;
        motion.checked = prefs.motion;
        contrast.checked = prefs.contrast;
        apply(app, prefs);

        fontsize.addEventListener('change', function () {
            prefs.fontsize = fontsize.value;
            write(KEYS.fontsize, prefs.fontsize);
            apply(app, prefs);
        });
        motion.addEventListener('change', function () {
            prefs.motion = motion.checked;
            write(KEYS.motion, prefs.motion ? '1' : '0');
            apply(app, prefs);
        });
        contrast.addEventListener('change', function () {
            prefs.contrast = contrast.checked;
            write(KEYS.contrast, prefs.contrast ? '1' : '0');
            apply(app, prefs);
        });
    });
})();
