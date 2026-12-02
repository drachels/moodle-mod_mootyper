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
 * Draft MooTyper exercise text with the site's AI provider.
 *
 * @module     mod_mootyper/aigenerate
 * @copyright  2026 AL Rachels <drachels@drachels.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import CustomEvents from 'core/custom_interaction_events';
import Notification from 'core/notification';
import Policy from 'core_ai/policy';
import PolicyModal from 'core_ai/policymodal';
import {getString} from 'core/str';

const SELECTORS = {
    button: '#mootyper-ai-generate',
    request: '#mootyper-ai-request',
    status: '#mootyper-ai-status',
    text: '#texttotype',
};

/**
 * Ask the AI provider for text and put it in the exercise field.
 *
 * @param {number} cmid MooTyper course module id.
 */
const generate = async(cmid) => {
    const button = document.querySelector(SELECTORS.button);
    const request = document.querySelector(SELECTORS.request);
    const status = document.querySelector(SELECTORS.status);
    const textarea = document.querySelector(SELECTORS.text);

    if (!request.value.trim()) {
        request.focus();
        return;
    }
    if (textarea.value.trim()) {
        try {
            await Notification.saveCancelPromise(
                getString('aigeneratebutton', 'mod_mootyper'),
                getString('aigeneratereplace', 'mod_mootyper'),
                getString('aigeneratebutton', 'mod_mootyper'),
            );
        } catch {
            return;
        }
    }

    button.disabled = true;
    status.textContent = await getString('aigenerating', 'mod_mootyper');
    try {
        const result = await Ajax.call([{
            methodname: 'mod_mootyper_generate_exercise_text',
            args: {cmid, request: request.value},
        }])[0];
        if (result.success) {
            textarea.value = result.text;
            textarea.dispatchEvent(new Event('input', {bubbles: true}));
            status.textContent = await getString('aigeneratereview', 'mod_mootyper');
            textarea.focus();
        } else {
            status.textContent = await getString('aigeneratefailed', 'mod_mootyper', result.errormessage);
        }
    } catch (error) {
        status.textContent = '';
        Notification.exception(error);
    } finally {
        button.disabled = false;
    }
};

/**
 * Show the AI policy first if this user has not accepted it.
 *
 * @param {number} cmid MooTyper course module id.
 * @param {number} userid Current user id.
 */
const handleClick = async(cmid, userid) => {
    if (await Policy.getPolicyStatus(userid)) {
        await generate(cmid);
        return;
    }
    const policyModal = await PolicyModal.create();
    policyModal.getModal().on(CustomEvents.events.activate, policyModal.getActionSelector('save'), () => {
        generate(cmid);
    });
};

/**
 * Set up the Generate with AI button.
 *
 * @param {number} cmid MooTyper course module id.
 * @param {number} userid Current user id.
 */
export const init = (cmid, userid) => {
    const button = document.querySelector(SELECTORS.button);
    const request = document.querySelector(SELECTORS.request);
    if (!button || !request) {
        return;
    }
    button.addEventListener('click', (event) => {
        event.preventDefault();
        handleClick(cmid, userid).catch(Notification.exception);
    });
    // Enter in the request box would otherwise submit the whole exercise form.
    request.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            button.click();
        }
    });
};
