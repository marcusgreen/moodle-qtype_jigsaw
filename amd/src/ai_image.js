/**
 * This file is part of Moodle - http://moodle.org/
 *
 * Moodle is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Moodle is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * Generate the picture of a jigsaw question with AI.
 *
 * The teacher describes the picture and presses Generate. The image editor's
 * web service makes it and puts it in the editor's draft area, at the size
 * jigsaw pictures are kept at. If the description of the picture is empty,
 * the teacher's description goes there, to be checked. With the core AI
 * subsystem, its AI policy is shown first if the teacher has not accepted it.
 *
 * @module     qtype_jigsaw/ai_image
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {add as addToast} from 'core/toast';
import {getString} from 'core/str';
import CustomEvents from 'core/custom_interaction_events';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Policy from 'core_ai/policy';
import PolicyModal from 'core_ai/policymodal';
import {showSavedImage} from 'local_imageeditor/editor';

/**
 * Set up the AI picture row of the form.
 *
 * @param {String} formid the id of the question form.
 * @param {Number} contextid the context the question is in.
 * @param {String} backend the AI system: core_ai_subsystem or local_ai_manager.
 * @param {Number} maxsize the longest side to keep the picture at, in pixels.
 */
export const init = (formid, contextid, backend, maxsize) => {
    const form = document.getElementById(formid);
    const prompt = form?.querySelector('#id_aiprompt');
    const button = form?.querySelector('#id_aigenerate');
    const target = form?.querySelector('#fitem_id_jigsawimage .imagehandler_wrapper');
    if (!prompt || !button || !target) {
        return;
    }

    const generate = async() => {
        const pending = new Pending('qtype_jigsaw/ai_image:generate');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = await getString('aigenerating', 'qtype_jigsaw');
        try {
            const result = await fetchMany([{
                methodname: 'local_imageeditor_generate_image',
                args: {
                    contextid: contextid,
                    prompttext: prompt.value,
                    draftitemid: Number(target.getAttribute('data-draftitemid')),
                    maxsize: maxsize,
                },
            }])[0];
            if (result.success) {
                showSavedImage(target, result.fileurl);
                const alt = form.querySelector('#id_imagealt');
                if (alt && !alt.value.trim()) {
                    alt.value = prompt.value.trim();
                }
                target.scrollIntoView({block: 'nearest', behavior: 'smooth'});
                addToast(await getString('aigenerated', 'qtype_jigsaw'));
            } else {
                const fallback = await getString('aigeneratefailed', 'qtype_jigsaw');
                addToast(result.error || fallback, {type: 'danger'});
            }
        } catch (error) {
            Notification.exception(error);
        } finally {
            button.disabled = false;
            button.textContent = label;
            pending.resolve();
        }
    };

    button.addEventListener('click', async(e) => {
        e.preventDefault();
        if (!prompt.value.trim()) {
            prompt.focus();
            addToast(await getString('aipromptrequired', 'qtype_jigsaw'), {type: 'warning'});
            return;
        }
        // Core AI asks for its policy first. local_ai_manager has its own rules.
        if (backend === 'core_ai_subsystem' && !await Policy.getPolicyStatus(M.cfg.userId)) {
            // Generate once the policy is accepted.
            const policyModal = await PolicyModal.create();
            policyModal.getModal().on(CustomEvents.events.activate, policyModal.getActionSelector('save'), generate);
            return;
        }
        generate();
    });

    // Enter in the description generates, rather than saving the question.
    prompt.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            button.click();
        }
    });
};
