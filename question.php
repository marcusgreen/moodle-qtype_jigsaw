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
require_once($CFG->dirroot . '/question/type/jigsaw/questiontype.php');

/**
 * Represents a jigsaw question.
 *
 * Piece n belongs at row intdiv(n, numcols), column n % numcols. Each piece
 * is one response field, "x,y,r": the top left of the piece as a fraction of
 * the board width and height, and its rotation in degrees.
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

    /** How far, in degrees, a piece may be turned from upright and still be correct. */
    const ROTATION_TOLERANCE = 15;
    /** Degrees a piece turns at a time when the site allows free rotation. */
    const FREE_ROTATION_STEP = 15;
    /** Width of each tray beside the board, as a fraction of the board width. */
    const TRAY_WIDTH = 0.5;
    /** Gap between the board and each tray, as a fraction of the board width. */
    const TRAY_GAP = 0.05;
    /** How far a piece may be nudged from its slot in a tray, as a fraction of the space it has. */
    const SCATTER_JITTER = 0.25;
    /** Positions further than this from the board, in board sizes, are clamped. */
    const POSITION_LIMIT = 3;
    /** Allowance for rounding when comparing positions. */
    const EPSILON = 0.0001;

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
    /** @var bool whether Check marks a puzzle that is not finished. */
    public $checkpartial = false;
    /** @var string description of the finished picture. */
    public $imagealt;
    /** @var string the confetti preset thrown when the puzzle is finished, or '' for no confetti. */
    public $confetti = '';
    /** @var string the text or emoji thrown by the text confetti preset. */
    public $confettitext = '';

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

    /** @var array where each piece started, piece number => [x, y, r]. */
    public $scatter = [];

    /**
     * The number of pieces.
     *
     * @return int
     */
    public function get_num_pieces(): int {
        return (int) $this->numrows * (int) $this->numcols;
    }

    /**
     * The name of the response field for a piece.
     *
     * @param int $n the piece number.
     * @return string
     */
    public function field(int $n): string {
        return 'p' . $n;
    }

    /**
     * Build the starting scatter, so the pieces start in the same place each
     * time the attempt is shown, checked, reviewed or regraded.
     *
     * @param question_attempt_step $step the first step of the attempt.
     * @param int $variant which variant of the question to use.
     */
    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        parent::start_attempt($step, $variant);
        $this->scatter = $this->make_scatter();
        $step->set_qt_var('_scatter', implode(';', array_map([$this, 'format_piece'], $this->scatter)));
    }

    /**
     * Restore the scatter saved when the attempt started.
     *
     * @param question_attempt_step $step the first step of the attempt.
     */
    #[\Override]
    public function apply_attempt_state(question_attempt_step $step) {
        parent::apply_attempt_state($step);
        $this->scatter = [];
        $saved = $step->get_qt_var('_scatter');
        if ($saved) {
            foreach (explode(';', $saved) as $n => $value) {
                $piece = $this->parse_piece($value);
                if ($piece !== null) {
                    $this->scatter[$n] = $piece;
                }
            }
        }
    }

    /**
     * Starting positions in the trays to the left and right of the board.
     *
     * Every piece starts off the board, so none starts in its correct cell.
     * Each tray is a grid of slots, spread evenly so that pieces overlap as
     * little as the tray allows. Pieces are dealt to the slots at random and
     * nudged a little so the trays do not look too tidy.
     *
     * @return array piece number => [x, y, r].
     */
    public function make_scatter(): array {
        $width = 1 / $this->numcols;
        $height = 1 / $this->numrows;
        $pieces = range(0, $this->get_num_pieces() - 1);
        shuffle($pieces);

        // Left tray then right tray, each TRAY_WIDTH wide and TRAY_GAP from the board.
        $trays = [-self::TRAY_GAP - self::TRAY_WIDTH, 1 + self::TRAY_GAP];
        $slotcols = max(1, (int) floor(self::TRAY_WIDTH / $width));
        $pertray = (int) ceil(count($pieces) / 2);
        $slotrows = (int) ceil($pertray / $slotcols);
        $stepx = $slotcols > 1 ? (self::TRAY_WIDTH - $width) / ($slotcols - 1) : 0;
        $stepy = $slotrows > 1 ? (1 - $height) / ($slotrows - 1) : 0;
        $jitterx = min($stepx ?: self::TRAY_WIDTH - $width, $width) * self::SCATTER_JITTER;
        $jittery = min($stepy ?: 1 - $height, $height) * self::SCATTER_JITTER;

        // Quarter turns, or with the free rotation setting any of the angles a piece can be turned to.
        $rotationstep = get_config('qtype_jigsaw', 'freerotation') ? self::FREE_ROTATION_STEP : 90;

        $scatter = [];
        foreach ($pieces as $i => $n) {
            $slot = intdiv($i, 2);
            $left = $trays[$i % 2] + ($slotcols > 1 ? ($slot % $slotcols) * $stepx : (self::TRAY_WIDTH - $width) / 2);
            $top = $slotrows > 1 ? intdiv($slot, $slotcols) * $stepy : (1 - $height) / 2;
            $x = $left + (2 * self::random_fraction() - 1) * $jitterx;
            $y = $top + (2 * self::random_fraction() - 1) * $jittery;
            // Keep the nudged piece inside its tray.
            $x = max($trays[$i % 2], min($trays[$i % 2] + self::TRAY_WIDTH - $width, $x));
            $y = max(0, min(1 - $height, $y));
            $r = $this->allowrotation ? $rotationstep * random_int(0, intdiv(360, $rotationstep) - 1) : 0;
            $scatter[$n] = [round($x, 4), round($y, 4), $r];
        }
        ksort($scatter);
        return $scatter;
    }

    /**
     * The numbers students know the pieces by, "Piece 1" and so on.
     *
     * They must not give away where a piece goes, so pieces are numbered in
     * the order they lie at the start: down the left tray, then down the right.
     *
     * @return int[] piece number => its number for students, from 1.
     */
    public function get_piece_labels(): array {
        $pieces = range(0, $this->get_num_pieces() - 1);
        if (count($this->scatter) === count($pieces)) {
            usort($pieces, function (int $a, int $b): int {
                [$ax, $ay] = $this->scatter[$a];
                [$bx, $by] = $this->scatter[$b];
                return [$ax > 0.5, $ay, $ax] <=> [$bx > 0.5, $by, $bx];
            });
        }
        $labels = [];
        foreach ($pieces as $i => $n) {
            $labels[$n] = $i + 1;
        }
        ksort($labels);
        return $labels;
    }

    /**
     * A random number from 0 to 1.
     *
     * @return float
     */
    protected static function random_fraction(): float {
        return random_int(0, 10000) / 10000;
    }

    /**
     * Read a piece position, as "x,y,r", from the response.
     *
     * Anything that is not three numbers is treated as not moved. Positions
     * are clamped near the board and rotation is brought into 0 to 359.
     *
     * @param mixed $value
     * @return array|null [x, y, r], or null if the value is not valid.
     */
    public function parse_piece($value): ?array {
        $number = '-?\d{1,6}(?:\.\d{1,20})?';
        if (!is_string($value) || !preg_match("~^({$number}),({$number}),({$number})$~", trim($value), $matches)) {
            return null;
        }
        $limit = (float) self::POSITION_LIMIT;
        $x = min($limit, max(-$limit, (float) $matches[1]));
        $y = min($limit, max(-$limit, (float) $matches[2]));
        $r = fmod((float) $matches[3], 360);
        if ($r < 0) {
            $r += 360;
        }
        return [$x, $y, $r];
    }

    /**
     * Write a piece position as "x,y,r".
     *
     * @param array $piece [x, y, r].
     * @return string
     */
    public function format_piece(array $piece): string {
        [$x, $y, $r] = $piece;
        return self::format_number($x) . ',' . self::format_number($y) . ',' . self::format_number($r);
    }

    /**
     * A number to at most 4 decimal places, without trailing zeros.
     *
     * @param float $number
     * @return string
     */
    protected static function format_number(float $number): string {
        $formatted = rtrim(rtrim(sprintf('%.4F', $number), '0'), '.');
        return $formatted === '-0' ? '0' : $formatted;
    }

    /**
     * The piece positions in a response.
     *
     * @param array $response
     * @return array piece number => [x, y, r], for valid positions only.
     */
    protected function get_pieces(array $response): array {
        $pieces = [];
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            $piece = $this->parse_piece($response[$this->field($n)] ?? null);
            if ($piece !== null) {
                $pieces[$n] = $piece;
            }
        }
        return $pieces;
    }

    /**
     * Where a piece belongs: the top left of its cell, unrotated.
     *
     * @param int $n the piece number.
     * @return array [x, y, r].
     */
    public function get_correct_position(int $n): array {
        return [($n % $this->numcols) / $this->numcols, intdiv($n, $this->numcols) / $this->numrows, 0];
    }

    /**
     * Whether a piece is in its own cell.
     *
     * The piece must be within the snap tolerance of its cell, measured in
     * piece sizes, and, if rotation is allowed, turned no more than
     * ROTATION_TOLERANCE degrees from upright. The client says nothing about
     * snapping; this is checked from the position alone.
     *
     * @param int $n the piece number.
     * @param array $response
     * @return bool
     */
    public function is_piece_correct(int $n, array $response): bool {
        $piece = $this->parse_piece($response[$this->field($n)] ?? null);
        if ($piece === null) {
            return false;
        }
        [$x, $y, $r] = $piece;
        [$correctx, $correcty] = $this->get_correct_position($n);
        $distance = hypot(($x - $correctx) * $this->numcols, ($y - $correcty) * $this->numrows);
        if ($distance > (float) $this->snaptolerance + self::EPSILON) {
            return false;
        }
        if ($this->allowrotation && min($r, 360 - $r) > self::ROTATION_TOLERANCE) {
            return false;
        }
        return true;
    }

    /**
     * Whether a piece has been moved from where it started.
     *
     * @param int $n the piece number.
     * @param array $response
     * @return bool
     */
    protected function is_piece_moved(int $n, array $response): bool {
        $piece = $this->parse_piece($response[$this->field($n)] ?? null);
        if ($piece === null) {
            return false;
        }
        if (!isset($this->scatter[$n])) {
            return true;
        }
        foreach ($piece as $i => $value) {
            if (abs($value - $this->scatter[$n][$i]) > self::EPSILON) {
                return true;
            }
        }
        return false;
    }

    /**
     * Count the pieces in their own cells.
     *
     * @param array $response
     * @return array [correct pieces, number of pieces].
     */
    public function get_num_parts_right(array $response) {
        $right = 0;
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            $right += (int) $this->is_piece_correct($n, $response);
        }
        return [$right, $this->get_num_pieces()];
    }

    #[\Override]
    public function get_expected_data() {
        $expected = [];
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            $expected[$this->field($n)] = PARAM_RAW_TRIMMED;
        }
        return $expected;
    }

    #[\Override]
    public function get_correct_response() {
        $response = [];
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            $response[$this->field($n)] = $this->format_piece($this->get_correct_position($n));
        }
        return $response;
    }

    #[\Override]
    public function summarise_response(array $response) {
        if (!$this->get_pieces($response)) {
            return null;
        }
        [$right, $total] = $this->get_num_parts_right($response);
        return get_string('summarise', 'qtype_jigsaw', (object) ['right' => $right, 'total' => $total]);
    }

    #[\Override]
    public function classify_response(array $response) {
        $classified = [];
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            if (!$this->is_piece_moved($n, $response)) {
                $classified[$n] = question_classified_response::no_response();
            } else if ($this->is_piece_correct($n, $response)) {
                $classified[$n] = new question_classified_response(1, get_string('correct', 'question'), 1);
            } else {
                $classified[$n] = new question_classified_response(0, get_string('incorrect', 'question'), 0);
            }
        }
        return $classified;
    }

    /**
     * A response is complete when every piece is in its own cell, or with
     * checkpartial, as soon as any piece has moved. Complete responses are
     * marked when Check is pressed, using a try; others are not.
     *
     * @param array $response
     * @return bool
     */
    #[\Override]
    public function is_complete_response(array $response) {
        if ($this->checkpartial) {
            return $this->is_gradable_response($response);
        }
        [$right, $total] = $this->get_num_parts_right($response);
        return $right === $total;
    }

    /**
     * A response can be graded once any piece has moved, so an unfinished
     * puzzle earns credit for the pieces in place when the attempt is submitted.
     *
     * @param array $response
     * @return bool
     */
    #[\Override]
    public function is_gradable_response(array $response) {
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            if ($this->is_piece_moved($n, $response)) {
                return true;
            }
        }
        return false;
    }

    #[\Override]
    public function get_validation_error(array $response) {
        if ($this->is_complete_response($response)) {
            return '';
        }
        if ($this->checkpartial) {
            return get_string('pleasemove', 'qtype_jigsaw');
        }
        [$right, $total] = $this->get_num_parts_right($response);
        if ($right === $total) {
            return '';
        }
        return get_string('pleasecomplete', 'qtype_jigsaw', (object) ['wrong' => $total - $right, 'total' => $total]);
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        foreach (array_keys($this->get_expected_data()) as $field) {
            if (!question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, $field)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Send the pieces that are not in their own cells back to where they started.
     *
     * @param array $response
     * @return array
     */
    #[\Override]
    public function clear_wrong_from_response(array $response) {
        for ($n = 0; $n < $this->get_num_pieces(); $n++) {
            if (!$this->is_piece_correct($n, $response)) {
                if (isset($this->scatter[$n])) {
                    $response[$this->field($n)] = $this->format_piece($this->scatter[$n]);
                } else {
                    unset($response[$this->field($n)]);
                }
            }
        }
        return $response;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->score_response($response);
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    /**
     * The last try scored as in grade_response(), less the question penalty
     * for each earlier try.
     *
     * @param array $responses the response for each try.
     * @param int $totaltries the most tries allowed.
     * @return float
     */
    #[\Override]
    public function compute_final_grade($responses, $totaltries) {
        if (!$responses) {
            return 0.0;
        }
        $fraction = $this->score_response(end($responses)) - $this->penalty * (count($responses) - 1);
        return max(0.0, $fraction);
    }

    /**
     * Score one response: the share of pieces in place, or with all-or-nothing
     * grading, 1 only when every piece is in place.
     *
     * @param array $response
     * @return float
     */
    protected function score_response(array $response): float {
        [$right, $total] = $this->get_num_parts_right($response);
        if ($this->gradingmode == self::GRADING_ALL_OR_NOTHING) {
            return $right === $total ? 1.0 : 0.0;
        }
        return $total ? $right / $total : 0.0;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component == 'qtype_jigsaw' && $filearea == qtype_jigsaw::FILEAREA_IMAGE) {
            return (int) ($args[0] ?? 0) === (int) $this->id;
        }
        if ($component == 'question' && in_array($filearea, ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'])) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        }
        if ($component == 'question' && $filearea == 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
