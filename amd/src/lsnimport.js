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
 * Filter and select-all for the Import lesson / KB layout page.
 *
 * @module     mod_mootyper/lsnimport
 * @copyright  2026 AL Rachels <drachels@drachels.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    filter: '#mootyper-import-filter',
    form: '#mootyper-import-form',
    row: '.mootyper-import-row',
    selectall: '.mootyper-import-selectall',
};

/**
 * Get the rows of a table that the filter currently shows.
 *
 * @param {HTMLElement} table
 * @returns {HTMLElement[]}
 */
const visibleRows = (table) => [...table.querySelectorAll(SELECTORS.row)].filter((row) => !row.hidden);

/**
 * Show only the rows whose name starts with one of the comma-separated language prefixes,
 * and refresh the select-all boxes.
 *
 * @param {HTMLElement} form
 * @param {string} text
 */
const applyFilter = (form, text) => {
    const prefixes = text.toLowerCase().split(',').map((prefix) => prefix.trim()).filter((prefix) => prefix !== '');
    form.querySelectorAll(SELECTORS.row).forEach((row) => {
        row.hidden = prefixes.length > 0 && !prefixes.some((prefix) => row.dataset.filter.startsWith(prefix));
    });
    form.querySelectorAll(SELECTORS.selectall).forEach((selectall) => {
        const table = document.getElementById(selectall.dataset.target);
        const boxes = visibleRows(table).map((row) => row.querySelector('input[type="checkbox"]'));
        selectall.checked = boxes.length > 0 && boxes.every((box) => box.checked);
    });
};

/**
 * Set up the filter and the Select all shown checkboxes.
 */
export const init = () => {
    const form = document.querySelector(SELECTORS.form);
    if (!form) {
        return;
    }
    const filter = document.querySelector(SELECTORS.filter);
    filter.addEventListener('input', () => applyFilter(form, filter.value));

    // Enter in the filter box must not submit the import.
    filter.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });

    form.addEventListener('change', (e) => {
        if (e.target.matches(SELECTORS.selectall)) {
            const table = document.getElementById(e.target.dataset.target);
            visibleRows(table).forEach((row) => {
                row.querySelector('input[type="checkbox"]').checked = e.target.checked;
            });
        } else if (e.target.matches(`${SELECTORS.row} input[type="checkbox"]`)) {
            applyFilter(form, filter.value);
        }
    });
};
