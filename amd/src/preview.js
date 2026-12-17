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
 * Live preview of the cut in the jigsaw question form.
 *
 * The outlines come from the server, from the same code as the question, so
 * the preview shows the pieces students will get. It is redrawn when the
 * picture is saved in the image editor or the size or piece style changes.
 * "Change the shapes" picks a new seed for the tabs; it replaces the
 * "New shapes" checkbox, which is there for browsers without JavaScript.
 *
 * @module     qtype_jigsaw/preview
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';

/** Milliseconds to wait for changes to settle before asking for a new preview. */
const DELAY = 250;

const SELECTORS = {
    CHANGE_SHAPES: '[data-action="changeshapes"]',
    CURRENT_IMAGE: '[data-currentimage]',
    IMAGE_ITEM: '#fitem_id_jigsawimage',
    NEW_SHAPES_ITEM: '#fitem_id_newshapes',
    PREVIEW: '[data-region="jigsaw-preview"]',
};

/**
 * A new seed for the tab shapes, as qtype_jigsaw::make_shape_seed().
 *
 * @returns {number} from 1 to 2147483647.
 */
const makeSeed = () => {
    const values = new Uint32Array(1);
    window.crypto.getRandomValues(values);
    return (values[0] % 2147483647) + 1;
};

/**
 * Set up the preview.
 *
 * @param {number} contextId the context of the question being edited.
 */
export const init = (contextId) => {
    const region = document.querySelector(SELECTORS.PREVIEW);
    if (!region || region.dataset.initialised) {
        return;
    }
    region.dataset.initialised = '1';
    const form = region.closest('form');
    const field = (name) => form.elements.namedItem(name);
    let timer = null;
    let latest = 0;

    const refresh = () => {
        const request = ++latest;
        const pending = new Pending('qtype_jigsaw/preview');
        // A native promise: the jQuery one from core/ajax has no finally().
        Promise.resolve(Ajax.call([{
            methodname: 'qtype_jigsaw_get_preview',
            args: {
                contextid: contextId,
                draftitemid: parseInt(field('jigsawimage')?.value) || 0,
                numrows: parseInt(field('numrows').value),
                numcols: parseInt(field('numcols').value),
                piecestyle: parseInt(field('piecestyle').value),
                shapeseed: parseInt(field('shapeseed').value) || 0,
            },
        }])[0])
        .then((preview) => Templates.renderForPromise('qtype_jigsaw/preview', {...preview, count: preview.paths.length}))
        .then(({html, js}) => {
            // Only show the answer to the latest request.
            if (request === latest) {
                Templates.replaceNodeContents(region, html, js);
            }
            return null;
        })
        .catch(Notification.exception)
        .finally(() => pending.resolve());
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, DELAY);
    };

    ['numrows', 'numcols', 'piecestyle'].forEach((name) => field(name)?.addEventListener('change', schedule));

    // The image editor sets data-currentimage once a picture has been saved to the draft area.
    const imageItem = document.querySelector(SELECTORS.IMAGE_ITEM);
    if (imageItem) {
        new MutationObserver(schedule).observe(imageItem, {
            subtree: true,
            attributes: true,
            attributeFilter: ['data-currentimage'],
        });
        // Clearing the picture does not change that attribute, so listen for the editor's event too.
        imageItem.addEventListener('local_imageeditor:imagechanged', schedule, true);
    }

    // With JavaScript, the button replaces the checkbox, and changes the seed straight away.
    const button = form.querySelector(SELECTORS.CHANGE_SHAPES);
    const newShapes = document.querySelector(SELECTORS.NEW_SHAPES_ITEM);
    if (newShapes) {
        newShapes.hidden = true;
        const checkbox = newShapes.querySelector('input[type="checkbox"]');
        if (checkbox) {
            checkbox.checked = false;
        }
    }
    if (button) {
        button.classList.remove('d-none');
        button.addEventListener('click', (e) => {
            e.preventDefault();
            field('shapeseed').value = makeSeed();
            refresh();
        });
    }

    refresh();
};
