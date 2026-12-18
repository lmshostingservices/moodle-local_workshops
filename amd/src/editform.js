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
 * Workshop edit form: show the webinar or location sections for the chosen delivery type.
 *
 * Moodle's hideIf() does not always run on admin-layout pages, so the sections are also
 * toggled here: Face-to-Face shows the location section, Webinar the webinar and extra
 * session sections, Hybrid all of them.
 *
 * @module     local_workshops/editform
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const WEBINAR_FIELDS = ['teamslink', 'webinarplatform', 'webinarmeetingid', 'webinarpasscode', 'webinarhelp'];
const LOCATION_FIELDS = ['venue', 'room', 'address'];

/**
 * The wrapper of a form field.
 *
 * @param {string} name Field name.
 * @returns {HTMLElement|null}
 */
const fieldWrapper = (name) => {
    const el = document.getElementById('fitem_id_' + name);
    if (el) {
        return el;
    }
    const input = document.querySelector('[name="' + name + '"]');
    return input ? input.closest('.fitem, .form-group') : null;
};

/**
 * Show or hide sections and fields.
 *
 * @param {Array} sections Fieldset elements.
 * @param {string[]} fields Field names.
 * @param {boolean} show
 */
const setVisible = (sections, fields, show) => {
    sections.concat(fields.map(fieldWrapper)).forEach((el) => {
        if (el) {
            el.classList.toggle('d-none', !show);
        }
    });
};

/**
 * Start watching the delivery type select.
 */
export const init = () => {
    const select = document.querySelector('select[name="deliverytype"]');
    if (!select) {
        return;
    }
    const webinar = [document.getElementById('id_webinarinfo'), document.getElementById('id_sessionsinfo')];
    const location = [document.getElementById('id_locationinfo')];
    const apply = () => {
        setVisible(webinar, WEBINAR_FIELDS, select.value !== 'Face-to-Face');
        setVisible(location, LOCATION_FIELDS, select.value !== 'Webinar');
    };
    select.addEventListener('change', apply);
    apply();
};
