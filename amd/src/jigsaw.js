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
 * turned by double-clicking or double-tapping them, by dragging the rotate
 * handle on the selected piece, or with the turn buttons. A piece dropped
 * near its own cell, the right way up, snaps into place. Every drop writes
 * the piece's position, "x,y,r" as fractions of the board, to its hidden field.
 *
 * Pieces can also be used from the keyboard: Tab to the puzzle, choose a
 * piece with the arrow keys, pick it up with Enter or Space, move it a cell
 * at a time with the arrow keys (a little at a time with Shift), turn it
 * with R and drop it with Enter or Space, or put it back with Escape.
 * A selected piece can also be put in a cell by clicking the cell. What
 * happens is announced to screen readers, and Reset puts every piece back
 * where it started.
 *
 * Several jigsaws can be on one page; each keeps its own state.
 *
 * @module     qtype_jigsaw/jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import Pending from 'core/pending';

/** How far, in degrees, a piece may be turned from upright and still snap. */
const ROTATION_TOLERANCE = 15;

/** How far, in screen pixels, the pointer must move before a press becomes a drag. */
const DRAG_THRESHOLD = 4;

/** Most milliseconds between two taps on a piece for them to turn it. */
const DOUBLE_TAP_TIME = 400;

/** How long a piece takes to slide or turn into place, in milliseconds. */
const ANIMATION_TIME = 180;

/** How long the outline of a piece that has just snapped stays highlighted, in milliseconds. */
const SNAP_PULSE_TIME = 600;

/** How far a piece moves for an arrow key with Shift, as a fraction of a piece. */
const FINE_STEP = 0.1;

/** Radius of the rotate handle, in screen pixels: a 44 pixel touch target. */
const HANDLE_RADIUS = 22;

const SVGNS = 'http://www.w3.org/2000/svg';

/** Arrow keys and the way each one moves: [x, y]. */
const ARROWS = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]};

const SELECTORS = {
    ANNOUNCE: '[data-region="announce"]',
    HANDLE: '.jigsaw-rotate-handle',
    PIECE: '.jigsaw-piece',
    RESET: '[data-action="reset"]',
    TURN: '[data-action="turn"]',
};

const CLASSES = {
    CARRIED: 'jigsaw-piece-carried',
    DRAGGING: 'jigsaw-piece-dragging',
    JUST_SNAPPED: 'jigsaw-piece-just-snapped',
    HANDLE: 'jigsaw-rotate-handle',
    HANDLE_HIDDEN: 'jigsaw-rotate-handle-hidden',
    SELECTED: 'jigsaw-piece-selected',
    SNAPPED: 'jigsaw-piece-snapped',
};

/**
 * Make an SVG element.
 *
 * @param {string} name
 * @param {Object} attributes
 * @returns {SVGElement}
 */
const svgElement = (name, attributes = {}) => {
    const element = document.createElementNS(SVGNS, name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    return element;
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
        // The piece picked up from the keyboard, and where it was.
        this.carry = null;
        this.liveRegion = root.querySelector(SELECTORS.ANNOUNCE);
        this.scatter = (data.scatter || '').split(';').map((value) => value.split(',').map(parseFloat));

        this.handle = this.allowRotation ? this.makeHandle(data.rotatehandlelabel) : null;

        this.pieces = new Map();
        root.querySelectorAll(SELECTORS.PIECE).forEach((element) => {
            const n = parseInt(element.dataset.piece);
            const input = root.querySelector(`input[data-piece="${n}"]`);
            const [x, y, r] = input.value.split(',').map(parseFloat);
            // Where the piece is drawn, which lags behind x, y and r while it is animated.
            // Students know pieces by a number that does not say where they go.
            const label = parseInt(element.dataset.label) || n + 1;
            const piece = {n, label, element, input, x, y, r, inner: element.querySelector('g'), shown: [x, y, r], animation: null};
            this.pieces.set(n, piece);
            this.updateSnapped(piece);
        });
        // The arrow keys go through the pieces in the order of their numbers.
        this.order = [...this.pieces.values()].sort((a, b) => a.label - b.label);

        this.svg.addEventListener('pointerdown', (e) => this.handlePointerDown(e));
        this.svg.addEventListener('pointermove', (e) => this.handlePointerMove(e));
        this.svg.addEventListener('pointerup', (e) => this.handlePointerUp(e));
        this.svg.addEventListener('pointercancel', (e) => this.handlePointerUp(e));
        this.svg.addEventListener('keydown', (e) => this.handleKeyDown(e));
        this.svg.addEventListener('focusin', (e) => {
            const piece = this.getPiece(e.target);
            if (piece) {
                this.makeTabStop(piece);
                this.select(piece);
            }
        });
        this.svg.addEventListener('focusout', (e) => {
            // Leaving the piece while carrying it drops it where it is.
            if (this.carry && e.target === this.carry.piece.element && !this.carry.raising) {
                this.putDown();
            }
        });
        // The handle is drawn at a fixed size on screen, so redraw it when the puzzle is resized.
        if (this.handle && window.ResizeObserver) {
            new ResizeObserver(() => this.drawHandle()).observe(this.svg);
        }
        root.querySelectorAll(SELECTORS.TURN).forEach((button) => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                if (this.selected) {
                    this.turn(this.selected, parseInt(button.dataset.direction));
                }
            });
        });
        root.querySelectorAll(SELECTORS.RESET).forEach((button) => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                this.reset();
            });
        });
    }

    /**
     * Make the rotate handle: a round grip on a stem from the centre of the
     * selected piece. Dragging it round turns the piece. It is for pointers
     * only; the turn buttons do the same job for everyone.
     *
     * @param {string} label
     * @returns {SVGElement}
     */
    makeHandle(label) {
        const handle = svgElement('g', {'class': `${CLASSES.HANDLE} ${CLASSES.HANDLE_HIDDEN}`, 'aria-hidden': 'true'});
        const title = svgElement('title');
        title.textContent = label || '';
        handle.append(
            title,
            svgElement('line', {'class': 'jigsaw-rotate-stem', 'vector-effect': 'non-scaling-stroke'}),
            svgElement('circle', {'class': 'jigsaw-rotate-grip', 'vector-effect': 'non-scaling-stroke'}),
            svgElement('path', {
                'class': 'jigsaw-rotate-icon',
                'd': 'M0.5,-0.45A0.65,0.65 0 1 0 0.65,0.1M0.62,-0.82L0.5,-0.45L0.12,-0.55',
                'vector-effect': 'non-scaling-stroke',
            })
        );
        this.svg.appendChild(handle);
        return handle;
    }

    /**
     * The middle of a piece, in SVG units. Turning does not move it.
     *
     * @param {Object} piece
     * @returns {number[]} [x, y].
     */
    centre(piece) {
        return [(piece.x + this.pieceWidth / 2) * this.width, (piece.y + this.pieceHeight / 2) * this.height];
    }

    /**
     * Put the rotate handle beyond the top edge of the selected piece, as the
     * piece is turned, or hide it when no piece is selected.
     */
    drawHandle() {
        if (!this.handle) {
            return;
        }
        const piece = this.selected;
        const dragging = this.drag && this.drag.piece === piece && this.drag.moved && this.drag.type === 'move';
        this.handle.classList.toggle(CLASSES.HANDLE_HIDDEN, !piece || dragging);
        if (!piece || dragging) {
            return;
        }
        // Keep the handle HANDLE_RADIUS pixels however big the puzzle is drawn.
        const radius = HANDLE_RADIUS / (this.svg.getScreenCTM()?.a || 1);
        const pieceWidth = this.pieceWidth * this.width;
        const pieceHeight = this.pieceHeight * this.height;
        // Clear of the piece and its tabs whichever way up it is.
        const distance = Math.max(pieceWidth, pieceHeight) / 2 + Math.min(pieceWidth, pieceHeight) * 0.3 + radius;
        const [centreX, centreY] = this.centre(piece);
        let angle = piece.r * Math.PI / 180;
        let handleX = centreX + Math.sin(angle) * distance;
        let handleY = centreY - Math.cos(angle) * distance;
        // Beyond the edge of the puzzle the handle could not be reached, so put it on the other side.
        const view = this.svg.viewBox.baseVal;
        if (handleX - radius < view.x || handleX + radius > view.x + view.width ||
                handleY - radius < view.y || handleY + radius > view.y + view.height) {
            angle += Math.PI;
            handleX = centreX + Math.sin(angle) * distance;
            handleY = centreY - Math.cos(angle) * distance;
        }

        const [stem, grip, icon] = this.handle.querySelectorAll('line, circle, path');
        stem.setAttribute('x1', centreX);
        stem.setAttribute('y1', centreY);
        stem.setAttribute('x2', handleX);
        stem.setAttribute('y2', handleY);
        grip.setAttribute('cx', handleX);
        grip.setAttribute('cy', handleY);
        grip.setAttribute('r', radius);
        icon.setAttribute('transform', `translate(${handleX} ${handleY}) scale(${radius * 0.6})`);
        // Keep it above the pieces.
        this.svg.appendChild(this.handle);
    }

    /**
     * The angle, clockwise from straight up, from the middle of a piece to the pointer.
     *
     * @param {Object} piece
     * @param {PointerEvent} e
     * @returns {number} degrees.
     */
    pointerAngle(piece, e) {
        const point = new DOMPoint(e.clientX, e.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
        const [centreX, centreY] = this.centre(piece);
        return Math.atan2(point.x - centreX, centreY - point.y) * 180 / Math.PI;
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
        if (this.drag || (e.pointerType === 'mouse' && e.button !== 0)) {
            return;
        }
        if (this.handle && this.selected && e.target.closest(SELECTORS.HANDLE)) {
            e.preventDefault();
            this.drag = {
                type: 'rotate',
                piece: this.selected,
                pointerId: e.pointerId,
                startAngle: this.pointerAngle(this.selected, e),
                startRotation: this.selected.r,
            };
            this.selected.element.classList.remove(CLASSES.SNAPPED);
            this.svg.setPointerCapture(e.pointerId);
            return;
        }
        const piece = this.getPiece(e.target);
        if (!piece) {
            const [x, y] = this.toBoard(e);
            if (this.selected && x >= 0 && x < 1 && y >= 0 && y < 1) {
                // Clicking a cell of the board puts the selected piece there.
                e.preventDefault();
                this.placeInCell(this.selected, Math.floor(y * this.numRows), Math.floor(x * this.numCols));
            } else {
                this.select(null);
            }
            return;
        }
        e.preventDefault();
        if (this.carry) {
            this.putDown();
        }
        this.select(piece);
        this.raise(piece);
        const [x, y] = this.toBoard(e);
        this.drag = {
            type: 'move',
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
        if (drag.type === 'rotate') {
            const r = drag.startRotation + this.pointerAngle(drag.piece, e) - drag.startAngle;
            drag.piece.r = (r % 360 + 360) % 360;
            this.draw(drag.piece);
            return;
        }
        if (!drag.moved && Math.hypot(e.clientX - drag.startX, e.clientY - drag.startY) < DRAG_THRESHOLD) {
            return;
        }
        if (!drag.moved) {
            drag.moved = true;
            drag.piece.element.classList.add(CLASSES.DRAGGING);
            drag.piece.element.classList.remove(CLASSES.SNAPPED);
            this.drawHandle();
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
        if (drag.type === 'rotate') {
            // Settle on the nearest step, then snap if it is now in place.
            const piece = drag.piece;
            piece.r = (Math.round(piece.r / this.rotationStep) * this.rotationStep) % 360;
            this.animate(piece);
            this.drop(piece);
            return;
        }
        drag.piece.element.classList.remove(CLASSES.DRAGGING);
        if (drag.moved) {
            this.lastTap = null;
            this.drop(drag.piece);
            this.drawHandle();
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
     * @param {boolean} animated slide there, rather than jump, as for keys and clicks.
     */
    moveTo(piece, x, y, animated = false) {
        piece.x = Math.min(this.maxX - this.pieceWidth, Math.max(this.minX, x));
        piece.y = Math.min(1 - this.pieceHeight, Math.max(0, y));
        if (animated) {
            this.animate(piece);
        } else {
            this.draw(piece);
        }
    }

    /**
     * Snap a piece that is near its place, then save where it is.
     *
     * @param {Object} piece
     */
    drop(piece) {
        const snapped = this.isNearHome(piece);
        if (snapped) {
            [piece.x, piece.y] = this.home(piece);
            piece.r = 0;
            this.animate(piece);
            this.pulse(piece);
            this.announceInPlace(piece);
        }
        this.updateSnapped(piece);
        this.save(piece);
        return snapped;
    }

    /**
     * Put a piece in a cell of the board, from a click or tap on the cell.
     *
     * @param {Object} piece
     * @param {number} row counting from 0.
     * @param {number} col counting from 0.
     */
    placeInCell(piece, row, col) {
        this.raise(piece);
        this.moveTo(piece, col / this.numCols, row / this.numRows, true);
        if (!this.drop(piece)) {
            this.announce('announcedropped', {piece: piece.label, place: this.describePlace(piece)});
        }
    }

    /**
     * Bring a piece to the front: last in the SVG is drawn on top. Moving a
     * focused element loses the focus, so give it back.
     *
     * @param {Object} piece
     */
    raise(piece) {
        const focused = document.activeElement === piece.element;
        if (this.carry) {
            this.carry.raising = true;
        }
        piece.element.parentNode.appendChild(piece.element);
        if (focused) {
            piece.element.focus({preventScroll: true});
        }
        if (this.carry) {
            this.carry.raising = false;
        }
        this.drawHandle();
    }

    /**
     * Keyboard use of the focused piece.
     *
     * @param {KeyboardEvent} e
     */
    handleKeyDown(e) {
        const piece = this.getPiece(e.target);
        if (!piece || e.ctrlKey || e.altKey || e.metaKey) {
            return;
        }
        const handled = this.carry && this.carry.piece === piece
            ? this.handleCarryKey(piece, e)
            : this.handleChooseKey(piece, e);
        if (handled) {
            e.preventDefault();
        }
    }

    /**
     * A key pressed while a piece is picked up: move, turn, drop or put back.
     *
     * @param {Object} piece
     * @param {KeyboardEvent} e
     * @returns {boolean} whether the key was used.
     */
    handleCarryKey(piece, e) {
        if (e.key === 'Enter' || e.key === ' ') {
            this.putDown();
        } else if (e.key === 'Escape') {
            this.cancelCarry();
        } else if (ARROWS[e.key]) {
            this.moveByKey(piece, ...ARROWS[e.key], e.shiftKey);
        } else {
            return this.handleTurnKey(piece, e);
        }
        return true;
    }

    /**
     * A key pressed on a piece that is not picked up: choose another, pick it up or turn it.
     *
     * @param {Object} piece
     * @param {KeyboardEvent} e
     * @returns {boolean} whether the key was used.
     */
    handleChooseKey(piece, e) {
        if (e.key === 'Enter' || e.key === ' ') {
            this.pickUp(piece);
        } else if (ARROWS[e.key]) {
            const [dx, dy] = ARROWS[e.key];
            this.focusPiece(this.order.indexOf(piece) + dx + dy);
        } else if (e.key === 'Home' || e.key === 'End') {
            this.focusPiece(e.key === 'Home' ? 0 : this.order.length - 1);
        } else {
            return this.handleTurnKey(piece, e);
        }
        return true;
    }

    /**
     * R turns a piece clockwise, Shift and R the other way.
     *
     * @param {Object} piece
     * @param {KeyboardEvent} e
     * @returns {boolean} whether the key was used.
     */
    handleTurnKey(piece, e) {
        if ((e.key === 'r' || e.key === 'R') && this.allowRotation) {
            this.turn(piece, e.shiftKey ? -1 : 1);
            return true;
        }
        return false;
    }

    /**
     * Pick up a piece from the keyboard.
     *
     * @param {Object} piece
     */
    pickUp(piece) {
        if (this.carry) {
            this.putDown();
        }
        this.carry = {piece, x: piece.x, y: piece.y, r: piece.r, raising: false};
        this.raise(piece);
        piece.element.classList.add(CLASSES.CARRIED);
        piece.element.setAttribute('aria-pressed', 'true');
        this.announce('announcepickedup', {piece: piece.label, place: this.describePlace(piece)});
    }

    /**
     * Drop the piece picked up from the keyboard where it is.
     */
    putDown() {
        const piece = this.carry.piece;
        this.endCarry();
        if (!this.drop(piece)) {
            this.announce('announcedropped', {piece: piece.label, place: this.describePlace(piece)});
        }
    }

    /**
     * Put the piece picked up from the keyboard back where it was.
     */
    cancelCarry() {
        const {piece, x, y, r} = this.carry;
        this.endCarry();
        [piece.x, piece.y, piece.r] = [x, y, r];
        this.animate(piece);
        this.updateSnapped(piece);
        this.announce('announcecancelled', {piece: piece.label, place: this.describePlace(piece)});
    }

    /**
     * Stop carrying a piece.
     */
    endCarry() {
        const piece = this.carry.piece;
        this.carry = null;
        piece.element.classList.remove(CLASSES.CARRIED);
        piece.element.setAttribute('aria-pressed', 'false');
    }

    /**
     * Move a carried piece with an arrow key: to the next cell, lined up with
     * the cells, or with Shift a little way.
     *
     * @param {Object} piece
     * @param {number} dx -1, 0 or 1.
     * @param {number} dy -1, 0 or 1.
     * @param {boolean} fine
     */
    moveByKey(piece, dx, dy, fine) {
        let x = piece.x;
        let y = piece.y;
        if (fine) {
            x += dx * FINE_STEP * this.pieceWidth;
            y += dy * FINE_STEP * this.pieceHeight;
        } else {
            x = (Math.round(x * this.numCols) + dx) / this.numCols;
            y = (Math.round(y * this.numRows) + dy) / this.numRows;
        }
        this.moveTo(piece, x, y, true);
        piece.element.classList.remove(CLASSES.SNAPPED);
        this.announcePlace(piece);
    }

    /**
     * Move the focus to a piece, by its place in the order of the pieces' numbers.
     *
     * @param {number} index wraps round at either end.
     */
    focusPiece(index) {
        const count = this.order.length;
        const piece = this.order[((index % count) + count) % count];
        this.makeTabStop(piece);
        piece.element.focus({preventScroll: true});
    }

    /**
     * Make a piece the one Tab goes to, so the puzzle is one stop in the tab order.
     *
     * @param {Object} piece
     */
    makeTabStop(piece) {
        this.pieces.forEach((other) => other.element.setAttribute('tabindex', other === piece ? '0' : '-1'));
    }

    /**
     * Put every piece back where it started.
     */
    reset() {
        if (this.carry) {
            this.endCarry();
        }
        this.pieces.forEach((piece) => {
            const start = this.scatter[piece.n];
            if (start && start.length === 3 && start.every(Number.isFinite)) {
                [piece.x, piece.y, piece.r] = start;
                this.animate(piece);
                this.updateSnapped(piece);
                this.save(piece);
            }
        });
        this.drawHandle();
        this.announce('announcereset');
    }

    /**
     * Where a piece is, for announcements: the cell its middle is over, or off the board.
     *
     * @param {Object} piece
     * @returns {Object} the key and parameters of a string.
     */
    describePlace(piece) {
        const middleX = piece.x + this.pieceWidth / 2;
        const middleY = piece.y + this.pieceHeight / 2;
        if (middleX < 0 || middleX >= 1 || middleY < 0 || middleY >= 1) {
            return {key: 'placeoffboard'};
        }
        const row = Math.floor(middleY * this.numRows) + 1;
        const col = Math.floor(middleX * this.numCols) + 1;
        return {key: 'placecell', a: {row, col}};
    }

    /**
     * Announce where a carried piece is.
     *
     * @param {Object} piece
     */
    announcePlace(piece) {
        const place = this.describePlace(piece);
        getString(place.key, 'qtype_jigsaw', place.a).then((text) => this.speak(text)).catch(() => null);
    }

    /**
     * Announce that a piece has snapped into place, and how many are in place.
     *
     * @param {Object} piece
     */
    announceInPlace(piece) {
        const placed = [...this.pieces.values()].filter((other) => other === piece || this.isInPlace(other)).length;
        const [homeX, homeY] = this.home(piece);
        this.announce('announceinplace', {
            piece: piece.label,
            row: Math.round(homeY * this.numRows) + 1,
            col: Math.round(homeX * this.numCols) + 1,
            placed,
            total: this.pieces.size,
        });
    }

    /**
     * Announce a message, filling in a place if it has one.
     *
     * @param {string} key the string.
     * @param {Object} a its parameters; a "place" from describePlace() is put in as text.
     */
    announce(key, a = {}) {
        const place = a.place ? getString(a.place.key, 'qtype_jigsaw', a.place.a) : Promise.resolve('');
        place.then((placetext) => getString(key, 'qtype_jigsaw', {...a, place: placetext}))
            .then((text) => this.speak(text))
            .catch(() => null);
    }

    /**
     * Say something through the live region.
     *
     * @param {string} text
     */
    speak(text) {
        if (!this.liveRegion) {
            return;
        }
        // Clear first, so the same message twice is still read out.
        this.liveRegion.textContent = '';
        setTimeout(() => {
            this.liveRegion.textContent = text;
        }, 50);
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
        this.animate(piece);
        if (this.carry && this.carry.piece === piece) {
            // Carried pieces settle when they are put down.
            piece.element.classList.remove(CLASSES.SNAPPED);
            this.announce('announceturned', {degrees: piece.r});
        } else if (!this.drop(piece)) {
            this.announce('announceturned', {degrees: piece.r});
        }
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
        piece.element.classList.toggle(CLASSES.SNAPPED, this.isInPlace(piece));
    }

    /**
     * Whether a piece is exactly in its own cell, the right way up.
     *
     * @param {Object} piece
     * @returns {boolean}
     */
    isInPlace(piece) {
        const [homeX, homeY] = this.home(piece);
        return Math.abs(piece.x - homeX) < 0.0001 && Math.abs(piece.y - homeY) < 0.0001 &&
            (!this.allowRotation || piece.r === 0);
    }

    /**
     * Make a piece the one the turn buttons and rotate handle act on.
     *
     * @param {Object|null} piece null to select nothing.
     */
    select(piece) {
        if (this.selected) {
            this.selected.element.classList.remove(CLASSES.SELECTED);
        }
        this.selected = piece;
        if (piece) {
            piece.element.classList.add(CLASSES.SELECTED);
        }
        this.root.querySelectorAll(SELECTORS.TURN).forEach((button) => {
            button.disabled = !piece;
        });
        this.drawHandle();
    }

    /**
     * Draw a piece where it is.
     *
     * @param {Object} piece
     */
    draw(piece) {
        this.stopAnimation(piece);
        this.render(piece, piece.x, piece.y, piece.r);
        if (piece === this.selected) {
            this.drawHandle();
        }
    }

    /**
     * Draw a piece at a position, which may be part way through an animation.
     *
     * @param {Object} piece
     * @param {number} x
     * @param {number} y
     * @param {number} r
     */
    render(piece, x, y, r) {
        const [homeX, homeY] = this.home(piece);
        const dx = (x - homeX) * this.width;
        const dy = (y - homeY) * this.height;
        const centreX = (homeX + this.pieceWidth / 2) * this.width;
        const centreY = (homeY + this.pieceHeight / 2) * this.height;
        piece.element.setAttribute('transform', `translate(${dx} ${dy})`);
        piece.inner.setAttribute('transform', `rotate(${r} ${centreX} ${centreY})`);
        piece.shown = [x, y, r];
    }

    /**
     * Slide and turn a piece from where it is drawn to where it now is, or
     * jump there if the user prefers reduced motion.
     *
     * @param {Object} piece
     */
    animate(piece) {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || !window.requestAnimationFrame) {
            this.draw(piece);
            return;
        }
        this.stopAnimation(piece);
        const [fromX, fromY, fromR] = piece.shown;
        // Turn the short way round.
        const turn = ((piece.r - fromR) % 360 + 540) % 360 - 180;
        const pending = new Pending('qtype_jigsaw/animate');
        const start = performance.now();
        const step = (now) => {
            const t = Math.min(1, (now - start) / ANIMATION_TIME);
            if (t >= 1) {
                piece.animation = null;
                this.render(piece, piece.x, piece.y, piece.r);
                pending.resolve();
                return;
            }
            // Ease out: quick at first, settling gently.
            const e = 1 - Math.pow(1 - t, 3);
            this.render(piece, fromX + (piece.x - fromX) * e, fromY + (piece.y - fromY) * e, fromR + turn * e);
            piece.animation.frame = requestAnimationFrame(step);
        };
        piece.animation = {pending, frame: requestAnimationFrame(step)};
        if (piece === this.selected) {
            this.drawHandle();
        }
    }

    /**
     * Stop a piece's animation, leaving it where it is drawn.
     *
     * @param {Object} piece
     */
    stopAnimation(piece) {
        if (piece.animation) {
            cancelAnimationFrame(piece.animation.frame);
            piece.animation.pending.resolve();
            piece.animation = null;
        }
    }

    /**
     * Briefly highlight the outline of a piece that has snapped into place.
     * The highlight is left out by the CSS when the user prefers reduced motion.
     *
     * @param {Object} piece
     */
    pulse(piece) {
        piece.element.classList.remove(CLASSES.JUST_SNAPPED);
        // Restart the CSS animation if it is still running.
        piece.element.getBoundingClientRect();
        piece.element.classList.add(CLASSES.JUST_SNAPPED);
        clearTimeout(piece.pulseTimer);
        piece.pulseTimer = setTimeout(() => piece.element.classList.remove(CLASSES.JUST_SNAPPED), SNAP_PULSE_TIME);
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
