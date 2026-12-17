<?php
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
 * Jigsaw question definition class.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * Represents a jigsaw question.
 *
 * Piece n belongs at row intdiv(n, numcols), column n % numcols.
 * Grading is added in a later step; for now nothing is answered.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_jigsaw_question extends question_graded_automatically_with_countback {
    /** Piece style: classic jigsaw pieces with tabs. */
    const STYLE_CLASSIC = 0;
    /** Piece style: plain square tiles. */
    const STYLE_SQUARE = 1;

    /** Guide on the board: none. */
    const GUIDE_NONE = 0;
    /** Guide on the board: the picture, faint. */
    const GUIDE_FAINT = 1;
    /** Guide on the board: the outline of the cells. */
    const GUIDE_GRID = 2;

    /** Grading: a share of the mark for each correct piece. */
    const GRADING_PARTIAL = 0;
    /** Grading: full marks only when every piece is correct. */
    const GRADING_ALL_OR_NOTHING = 1;

    /** @var int number of rows of pieces. */
    public $numrows;
    /** @var int number of columns of pieces. */
    public $numcols;
    /** @var int one of the STYLE_ constants. */
    public $piecestyle;
    /** @var bool whether pieces may be rotated. */
    public $allowrotation;
    /** @var float how near the correct cell a piece must be, as a fraction of the piece size. */
    public $snaptolerance;
    /** @var int one of the GUIDE_ constants. */
    public $showguide;
    /** @var int seed for the tab shapes. */
    public $shapeseed;
    /** @var int one of the GRADING_ constants. */
    public $gradingmode;
    /** @var string description of the finished picture. */
    public $imagealt;

    /** @var string feedback for a correct response. */
    public $correctfeedback;
    /** @var int format of $correctfeedback. */
    public $correctfeedbackformat;
    /** @var string feedback for a partially correct response. */
    public $partiallycorrectfeedback;
    /** @var int format of $partiallycorrectfeedback. */
    public $partiallycorrectfeedbackformat;
    /** @var string feedback for an incorrect response. */
    public $incorrectfeedback;
    /** @var int format of $incorrectfeedback. */
    public $incorrectfeedbackformat;
    /** @var bool whether to show the number of correct pieces in the feedback. */
    public $shownumcorrect;

    /**
     * The number of pieces.
     *
     * @return int
     */
    public function get_num_pieces(): int {
        return (int) $this->numrows * (int) $this->numcols;
    }

    #[\Override]
    public function get_expected_data() {
        return [];
    }

    #[\Override]
    public function get_correct_response() {
        return [];
    }

    #[\Override]
    public function summarise_response(array $response) {
        return null;
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return false;
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return false;
    }

    #[\Override]
    public function get_validation_error(array $response) {
        return '';
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        return true;
    }

    #[\Override]
    public function grade_response(array $response) {
        return [0, question_state::graded_state_for_fraction(0)];
    }

    #[\Override]
    public function compute_final_grade($responses, $totaltries) {
        return 0;
    }
}
