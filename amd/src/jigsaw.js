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
 * Moving and turning the pieces of a jigsaw question.
 *
 * The server draws the puzzle as an SVG in the coordinates of the picture,
 * with each piece moved from its own cell by translate and turned about the
 * cell centre by rotate. Pieces are dragged with a mouse, finger or pen and
 * turned by double-clicking or double-tapping them, or with the turn buttons. A piece dropped
 * near its own cell, the right way up, snaps into place. Every drop writes
 * the piece's position, "x,y,r" as fractions of the board, to its hidden field.
 *
 * Several jigsaws can be on one page; each keeps its own state.
 *
 * @module     qtype_jigsaw/jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** How far, in degrees, a piece may be turned from upright and still snap. */
const ROTATION_TOLERANCE = 15;

/** How far, in screen pixels, the pointer must move before a press becomes a drag. */
const DRAG_THRESHOLD = 4;

/** Most milliseconds between two taps on a piece for them to turn it. */
const DOUBLE_TAP_TIME = 400;

const SELECTORS = {
    PIECE: '.jigsaw-piece',
    TURN: '[data-action="turn"]',
};

const CLASSES = {
    DRAGGING: 'jigsaw-piece-dragging',
    SELECTED: 'jigsaw-piece-selected',
    SNAPPED: 'jigsaw-piece-snapped',
};

/**
 * Format a number as the server does: at most 4 decimal places, no trailing zeros.
 *
 * @param {number} number
 * @returns {string}
 */
const formatNumber = (number) => {
    const formatted = String(Number(number.toFixed(4)));
    return formatted === '-0' ? '0' : formatted;
};

/**
 * One jigsaw on the page.
 */
class Jigsaw {
    /**
     * Read the puzzle from its markup and start listening.
     *
     * @param {HTMLElement} root the .jigsaw-question element.
     */
    constructor(root) {
        const data = root.dataset;
        this.root = root;
        this.svg = root.querySelector('svg');
        this.numRows = parseInt(data.numrows);
        this.numCols = parseInt(data.numcols);
        this.width = parseFloat(data.width);
        this.height = parseFloat(data.height);
        this.tolerance = parseFloat(data.snaptolerance);
        this.allowRotation = data.allowrotation === '1';
        this.rotationStep = parseFloat(data.rotationstep) || 90;
        this.minX = parseFloat(data.minx);
        this.maxX = parseFloat(data.maxx);
        this.selected = null;
        this.drag = null;
        this.lastTap = null;

        this.pieces = new Map();
        root.querySelectorAll(SELECTORS.PIECE).forEach((element) => {
            const n = parseInt(element.dataset.piece);
            const input = root.querySelector(`input[data-piece="${n}"]`);
            const [x, y, r] = input.value.split(',').map(parseFloat);
            const piece = {n, element, input, x, y, r, inner: element.querySelector('g')};
            this.pieces.set(n, piece);
            this.updateSnapped(piece);
        });

        this.svg.addEventListener('pointerdown', (e) => this.handlePointerDown(e));
        this.svg.addEventListener('pointermove', (e) => this.handlePointerMove(e));
        this.svg.addEventListener('pointerup', (e) => this.handlePointerUp(e));
        this.svg.addEventListener('pointercancel', (e) => this.handlePointerUp(e));
        root.querySelectorAll(SELECTORS.TURN).forEach((button) => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                if (this.selected) {
                    this.turn(this.selected, parseInt(button.dataset.direction));
                }
            });
        });
    }

    /**
     * The piece an element belongs to.
     *
     * @param {Element} target
     * @returns {Object|null}
     */
    getPiece(target) {
        const element = target.closest(SELECTORS.PIECE);
        return element && this.root.contains(element) ? this.pieces.get(parseInt(element.dataset.piece)) : null;
    }

    /**
     * The width of a piece, as a fraction of the board width.
     *
     * @returns {number}
     */
    get pieceWidth() {
        return 1 / this.numCols;
    }

    /**
     * The height of a piece, as a fraction of the board height.
     *
     * @returns {number}
     */
    get pieceHeight() {
        return 1 / this.numRows;
    }

    /**
     * Where a piece belongs: the top left of its cell.
     *
     * @param {Object} piece
     * @returns {number[]} [x, y].
     */
    home(piece) {
        return [(piece.n % this.numCols) / this.numCols, Math.floor(piece.n / this.numCols) / this.numRows];
    }

    /**
     * A pointer position in board fractions.
     *
     * @param {PointerEvent} e
     * @returns {number[]} [x, y].
     */
    toBoard(e) {
        const point = new DOMPoint(e.clientX, e.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
        return [point.x / this.width, point.y / this.height];
    }

    /**
     * Start pressing a piece: select it and bring it to the front.
     *
     * @param {PointerEvent} e
     */
    handlePointerDown(e) {
        const piece = this.getPiece(e.target);
        if (!piece || this.drag || (e.pointerType === 'mouse' && e.button !== 0)) {
            return;
        }
        e.preventDefault();
        this.select(piece);
        // Last in the SVG is drawn on top.
        piece.element.parentNode.appendChild(piece.element);
        const [x, y] = this.toBoard(e);
        this.drag = {
            piece,
            pointerId: e.pointerId,
            startX: e.clientX,
            startY: e.clientY,
            offsetX: piece.x - x,
            offsetY: piece.y - y,
            moved: false,
        };
        this.svg.setPointerCapture(e.pointerId);
    }

    /**
     * Move the piece being dragged.
     *
     * @param {PointerEvent} e
     */
    handlePointerMove(e) {
        const drag = this.drag;
        if (!drag || e.pointerId !== drag.pointerId) {
            return;
        }
        if (!drag.moved && Math.hypot(e.clientX - drag.startX, e.clientY - drag.startY) < DRAG_THRESHOLD) {
            return;
        }
        if (!drag.moved) {
            drag.moved = true;
            drag.piece.element.classList.add(CLASSES.DRAGGING);
            drag.piece.element.classList.remove(CLASSES.SNAPPED);
        }
        const [x, y] = this.toBoard(e);
        this.moveTo(drag.piece, x + drag.offsetX, y + drag.offsetY);
    }

    /**
     * Drop the piece being dragged, snapping it if it is near its place.
     *
     * @param {PointerEvent} e
     */
    handlePointerUp(e) {
        const drag = this.drag;
        if (!drag || e.pointerId !== drag.pointerId) {
            return;
        }
        this.drag = null;
        if (this.svg.hasPointerCapture(e.pointerId)) {
            this.svg.releasePointerCapture(e.pointerId);
        }
        drag.piece.element.classList.remove(CLASSES.DRAGGING);
        if (drag.moved) {
            this.lastTap = null;
            this.drop(drag.piece);
            return;
        }
        // Two quick taps or clicks on the same piece turn it; Shift turns it the other way.
        // The browser's dblclick is not used: bringing the piece to the front on the first
        // press stops it firing, and it is not sent for touch.
        const now = Date.now();
        if (this.lastTap && this.lastTap.piece === drag.piece && now - this.lastTap.time < DOUBLE_TAP_TIME) {
            this.lastTap = null;
            this.turn(drag.piece, e.shiftKey ? -1 : 1);
        } else {
            this.lastTap = {piece: drag.piece, time: now};
        }
    }

    /**
     * Put a piece at a position, kept within the board and trays.
     *
     * @param {Object} piece
     * @param {number} x
     * @param {number} y
     */
    moveTo(piece, x, y) {
        piece.x = Math.min(this.maxX - this.pieceWidth, Math.max(this.minX, x));
        piece.y = Math.min(1 - this.pieceHeight, Math.max(0, y));
        this.draw(piece);
    }

    /**
     * Snap a piece that is near its place, then save where it is.
     *
     * @param {Object} piece
     */
    drop(piece) {
        if (this.isNearHome(piece)) {
            [piece.x, piece.y] = this.home(piece);
            piece.r = 0;
            this.draw(piece);
        }
        this.updateSnapped(piece);
        this.save(piece);
    }

    /**
     * Turn a piece one step.
     *
     * @param {Object} piece
     * @param {number} direction 1 for clockwise, -1 for anticlockwise.
     */
    turn(piece, direction) {
        if (!this.allowRotation) {
            return;
        }
        piece.r = ((piece.r + direction * this.rotationStep) % 360 + 360) % 360;
        this.draw(piece);
        this.drop(piece);
    }

    /**
     * Whether a piece is near enough its own cell, and upright enough, to snap.
     * The same test the server uses for grading.
     *
     * @param {Object} piece
     * @returns {boolean}
     */
    isNearHome(piece) {
        const [homeX, homeY] = this.home(piece);
        const distance = Math.hypot((piece.x - homeX) * this.numCols, (piece.y - homeY) * this.numRows);
        if (distance > this.tolerance) {
            return false;
        }
        return !this.allowRotation || Math.min(piece.r, 360 - piece.r) <= ROTATION_TOLERANCE;
    }

    /**
     * Mark a piece as in place, or not.
     *
     * @param {Object} piece
     */
    updateSnapped(piece) {
        const [homeX, homeY] = this.home(piece);
        const inPlace = Math.abs(piece.x - homeX) < 0.0001 && Math.abs(piece.y - homeY) < 0.0001 &&
            (!this.allowRotation || piece.r === 0);
        piece.element.classList.toggle(CLASSES.SNAPPED, inPlace);
    }

    /**
     * Make a piece the one the turn buttons act on.
     *
     * @param {Object} piece
     */
    select(piece) {
        if (this.selected) {
            this.selected.element.classList.remove(CLASSES.SELECTED);
        }
        this.selected = piece;
        piece.element.classList.add(CLASSES.SELECTED);
        this.root.querySelectorAll(SELECTORS.TURN).forEach((button) => {
            button.disabled = false;
        });
    }

    /**
     * Draw a piece where it is.
     *
     * @param {Object} piece
     */
    draw(piece) {
        const [homeX, homeY] = this.home(piece);
        const dx = (piece.x - homeX) * this.width;
        const dy = (piece.y - homeY) * this.height;
        const centreX = (homeX + this.pieceWidth / 2) * this.width;
        const centreY = (homeY + this.pieceHeight / 2) * this.height;
        piece.element.setAttribute('transform', `translate(${dx} ${dy})`);
        piece.inner.setAttribute('transform', `rotate(${piece.r} ${centreX} ${centreY})`);
    }

    /**
     * Write a piece's position to its hidden field, and tell the form it changed.
     *
     * @param {Object} piece
     */
    save(piece) {
        const value = [piece.x, piece.y, piece.r].map(formatNumber).join(',');
        if (piece.input.value !== value) {
            piece.input.value = value;
            piece.input.dispatchEvent(new Event('change', {bubbles: true}));
        }
    }
}

/**
 * Set up a jigsaw question.
 *
 * @param {string} rootId the id of the .jigsaw-question element.
 */
export const init = (rootId) => {
    const root = document.getElementById(rootId);
    if (root && !root.dataset.initialised) {
        root.dataset.initialised = '1';
        new Jigsaw(root);
    }
};
