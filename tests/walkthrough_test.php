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

namespace qtype_jigsaw;

use question_hint_with_parts;
use question_state;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/jigsaw/tests/helper.php');

/**
 * Walkthrough tests for the jigsaw question type in the main behaviours.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw\shapes::class)]
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    /** @var \qtype_jigsaw_question the question being attempted. */
    protected $question;

    /**
     * Start an attempt at the 3 x 3 question.
     *
     * @param string $behaviour
     * @param array $properties question properties to change.
     */
    protected function start(string $behaviour, array $properties = []): void {
        $this->question = test_question_maker::make_question('jigsaw', 'threebythree');
        foreach ($properties as $name => $value) {
            $this->question->$name = $value;
        }
        $this->start_attempt_at_question($this->question, $behaviour, 1);
    }

    /**
     * Every piece where it started, with the first $count pieces in place.
     *
     * @param int $count
     * @return array
     */
    protected function response_with_pieces_in_place(int $count): array {
        $response = [];
        foreach ($this->question->scatter as $n => $piece) {
            $response['p' . $n] = $this->question->format_piece($piece);
        }
        $correct = $this->question->get_correct_response();
        for ($n = 0; $n < $count; $n++) {
            $response['p' . $n] = $correct['p' . $n];
        }
        return $response;
    }

    public function test_deferred_feedback_unfinished_puzzle_gets_partial_credit(): void {
        $this->start('deferredfeedback');
        $this->check_current_state(question_state::$todo);

        $this->process_submission($this->response_with_pieces_in_place(3));
        // Not finished, so shown as an incomplete answer, but it is graded at the end.
        $this->check_current_state(question_state::$invalid);

        $this->finish();
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(1 / 3);
        $this->assertSame(
            '3 of 9 pieces placed correctly',
            $this->quba->get_response_summary($this->slot)
        );
    }

    public function test_deferred_feedback_finished_puzzle(): void {
        $this->start('deferredfeedback');
        $this->process_submission($this->response_with_pieces_in_place(9));
        $this->check_current_state(question_state::$complete);

        $this->finish();
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1);
    }

    public function test_deferred_feedback_untouched_puzzle_is_not_answered(): void {
        $this->start('deferredfeedback');
        // The page posts every piece, so an untouched puzzle sends the scatter back.
        $this->process_submission($this->response_with_pieces_in_place(0));
        $this->check_current_state(question_state::$todo);

        $this->finish();
        $this->check_current_state(question_state::$gaveup);
        $this->check_current_mark(null);
    }

    public function test_deferred_feedback_all_or_nothing(): void {
        $this->start('deferredfeedback', ['gradingmode' => \qtype_jigsaw_question::GRADING_ALL_OR_NOTHING]);
        $this->process_submission($this->response_with_pieces_in_place(8));
        $this->finish();
        $this->check_current_state(question_state::$gradedwrong);
        $this->check_current_mark(0);
    }

    public function test_interactive_check_unfinished_puzzle_does_not_use_a_try(): void {
        $this->start('interactive');
        $this->question->hints = [];

        // Check with the puzzle unfinished: the student is told how many pieces
        // are still out of place, and keeps all their tries.
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(5));
        $this->check_current_state(question_state::$invalid);
        $this->check_current_mark(null);

        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(9));
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1);
    }

    public function test_interactive_unfinished_puzzle_graded_when_attempt_submitted(): void {
        $this->start('interactive');
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(6));
        $this->check_current_state(question_state::$invalid);

        $this->finish();
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(2 / 3);
    }

    public function test_immediate_feedback_unfinished_puzzle(): void {
        $this->start('immediatefeedback');
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(4));
        $this->check_current_state(question_state::$invalid);

        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(9));
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1);
    }

    public function test_attempt_shows_pieces_and_fields(): void {
        $this->start('deferredfeedback');
        $html = $this->quba->render_question($this->slot, $this->displayoptions);

        $this->assertSame(9, substr_count($html, 'class="jigsaw-piece"'));
        $this->assertStringContainsString('Piece 9', $html);
        // A hidden field for each piece, holding where it starts.
        $response = $this->response_with_pieces_in_place(0);
        foreach ($response as $field => $value) {
            $this->assertMatchesRegularExpression(
                '~<input type="hidden" name="[^"]*_' . $field . '" value="' . preg_quote($value, '~') . '"~',
                $html
            );
        }
        // The test question has no picture.
        $this->assertStringContainsString(get_string('nopicture', 'qtype_jigsaw'), $html);
    }

    public function test_attempt_shows_moved_pieces_where_they_were_left(): void {
        $this->start('deferredfeedback');
        $this->process_submission(['p4' => '0.5,0.5,0'] + $this->response_with_pieces_in_place(0));
        $html = $this->quba->render_question($this->slot, $this->displayoptions);

        // Piece 4 belongs at 200, 200 on a 600 x 600 board, so it is 100, 100 from home.
        $this->assertMatchesRegularExpression('~data-piece="4" data-label="\d+" transform="translate\(100 100\)"~', $html);
    }

    public function test_review_marks_each_piece(): void {
        $this->start('deferredfeedback');
        $this->process_submission($this->response_with_pieces_in_place(3));
        $this->finish();
        $this->displayoptions->readonly = true;
        $html = $this->quba->render_question($this->slot, $this->displayoptions);

        $this->assertSame(3, substr_count($html, 'jigsaw-piece-correct'));
        $this->assertSame(6, substr_count($html, 'jigsaw-piece-incorrect'));
        // Marks use the numbers students know the pieces by.
        $labels = $this->question->get_piece_labels();
        $this->assertStringContainsString(get_string('piececorrect', 'qtype_jigsaw', $labels[0]), $html);
        $this->assertStringContainsString(get_string('pieceincorrect', 'qtype_jigsaw', $labels[8]), $html);
        $this->assertStringContainsString('3 of 9 pieces placed correctly', $html);
        $this->assertStringNotContainsString('type="hidden" name="' . $this->quba->get_field_prefix($this->slot) . 'p0', $html);
        $this->assertStringContainsString('Parts, but only parts, of your response are correct.', $html);
        $this->assertStringContainsString(get_string('numpartscorrect', 'qtype_jigsaw', 3), $html);
    }

    public function test_interactive_check_shows_how_many_are_left(): void {
        $this->start('interactive');
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(5));
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString(
            get_string('pleasecomplete', 'qtype_jigsaw', (object) ['wrong' => 4, 'total' => 9]),
            $html
        );
    }

    public function test_attempt_has_settings_for_the_javascript(): void {
        $this->resetAfterTest();
        set_config('freerotation', 1, 'qtype_jigsaw');
        $this->start('deferredfeedback', ['allowrotation' => true, 'snaptolerance' => 0.3]);
        $html = $this->quba->render_question($this->slot, $this->displayoptions);

        $this->assertStringContainsString('data-numrows="3" data-numcols="3"', $html);
        $this->assertStringContainsString('data-snaptolerance="0.3" data-allowrotation="1" data-rotationstep="15"', $html);
        $this->assertStringContainsString('data-minx="-0.55" data-maxx="1.55"', $html);
        $this->assertStringContainsString(get_string('turnleft', 'qtype_jigsaw'), $html);
        $this->assertStringContainsString(get_string('turnright', 'qtype_jigsaw'), $html);
    }

    public function test_no_turn_buttons_without_rotation_or_in_review(): void {
        $this->start('deferredfeedback');
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('data-allowrotation="0" data-rotationstep="90"', $html);
        $this->assertStringNotContainsString(get_string('turnleft', 'qtype_jigsaw'), $html);

        $this->question->allowrotation = true;
        $this->finish();
        $this->displayoptions->readonly = true;
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringNotContainsString(get_string('turnleft', 'qtype_jigsaw'), $html);
        $this->assertStringContainsString('jigsaw-readonly', $html);
    }

    public function test_attempt_is_usable_from_the_keyboard(): void {
        $this->start('deferredfeedback');
        $html = $this->quba->render_question($this->slot, $this->displayoptions);

        // One tab stop for the puzzle: the first piece. Each piece is a labelled button.
        $this->assertSame(1, substr_count($html, 'tabindex="0" role="button"'));
        $this->assertSame(8, substr_count($html, 'tabindex="-1" role="button"'));
        $this->assertStringContainsString('aria-label="Piece 1" aria-pressed="false"', $html);
        $this->assertStringContainsString(get_string('keyboardhelp', 'qtype_jigsaw'), $html);
        $this->assertStringContainsString('aria-live="polite" data-region="announce"', $html);
        $this->assertStringContainsString('data-action="reset"', $html);
        // Reset needs to know where the pieces started.
        $scatter = implode(';', array_map([$this->question, 'format_piece'], $this->question->scatter));
        $this->assertStringContainsString('data-scatter="' . $scatter . '"', $html);
    }

    public function test_review_pieces_are_not_buttons(): void {
        $this->start('deferredfeedback');
        $this->process_submission($this->response_with_pieces_in_place(2));
        $this->finish();
        $this->displayoptions->readonly = true;
        $html = $this->quba->render_question($this->slot, $this->displayoptions);

        $this->assertStringNotContainsString('role="button"', $html);
        $this->assertStringNotContainsString('data-action="reset"', $html);
        $this->assertStringNotContainsString('data-region="announce"', $html);
    }

    /**
     * Start an interactive attempt where Check marks unfinished puzzles, with two hints.
     *
     * @param bool $clearwrong whether the first hint sends wrong pieces back.
     */
    protected function start_checking_partial(bool $clearwrong = false): void {
        $this->start('interactive', ['checkpartial' => true, 'hints' => [
            new question_hint_with_parts(1, 'First hint', FORMAT_HTML, true, $clearwrong),
            new question_hint_with_parts(2, 'Second hint', FORMAT_HTML, true, false),
        ]]);
    }

    public function test_interactive_check_partial_uses_tries_hints_and_penalty(): void {
        $this->start_checking_partial();

        // Nothing moved: Check asks for a move and does not use a try.
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(0));
        $this->check_current_state(question_state::$invalid);

        // Three pieces in place: Check marks it, shows the first hint and how many are right.
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(3));
        $this->check_current_state(question_state::$todo);
        $this->check_current_mark(null);
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('First hint', $html);
        $this->assertStringContainsString(get_string('numpartscorrect', 'qtype_jigsaw', 3), $html);

        // Try again and finish the puzzle: full marks less one penalty.
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(9));
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1 - 0.3333333);
    }

    public function test_interactive_check_partial_out_of_tries(): void {
        $this->start_checking_partial();
        foreach ([3, 4] as $count) {
            $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place($count));
            $this->process_submission(['-tryagain' => 1]);
        }
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(6));
        // Last of three tries: 6 of 9 less two penalties.
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(max(0, 6 / 9 - 2 * 0.3333333));
    }

    public function test_interactive_hint_sends_wrong_pieces_back(): void {
        $this->start_checking_partial(true);
        $response = $this->response_with_pieces_in_place(2);
        // Piece 9 in piece 3's cell: wrong.
        $response['p8'] = $this->question->get_correct_response()['p2'];
        $this->process_submission(['-submit' => 1] + $response);

        // The page after Check holds the cleared response in hidden fields, which Try again posts.
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $prefix = preg_quote($this->quba->get_field_prefix($this->slot), '~');
        $field = fn($name, $value) => '~<input type="hidden" name="' . $prefix . $name
            . '" value="' . preg_quote($value, '~') . '"~';
        $this->assertMatchesRegularExpression($field('p0', $response['p0']), $html);
        $this->assertMatchesRegularExpression($field('p1', $response['p1']), $html);
        $this->assertMatchesRegularExpression($field('p8', $this->question->format_piece($this->question->scatter[8])), $html);
    }

    /**
     * Render the current question and return the JavaScript the page will run.
     *
     * @return string
     */
    protected function render_and_get_page_js(): string {
        global $PAGE;
        $PAGE->set_url('/question/type/jigsaw/test.php');
        $this->quba->render_question($this->slot, $this->displayoptions);
        return $PAGE->requires->get_end_code();
    }

    /**
     * Skip the test if local_confetti, which throws the confetti, is not installed.
     */
    protected function require_local_confetti(): void {
        if (!\qtype_jigsaw::confetti_available()) {
            $this->markTestSkipped('local_confetti is not installed.');
        }
    }

    /**
     * Finish the puzzle with Check in interactive mode.
     *
     * @param array $properties question properties to change.
     */
    protected function finish_with_check(array $properties): void {
        $this->require_local_confetti();
        $this->start('interactive', $properties);
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(9));
        $this->check_current_state(question_state::$gradedright);
    }

    public function test_confetti_thrown_when_puzzle_finished(): void {
        $this->resetAfterTest();
        $this->finish_with_check(['confetti' => 'snow']);
        $js = $this->render_and_get_page_js();
        $this->assertStringContainsString('local_confetti/confetti', $js);
        $this->assertStringContainsString('snow', $js);
    }

    public function test_confetti_text_comes_from_the_question(): void {
        $this->resetAfterTest();
        $this->finish_with_check(['confetti' => 'text', 'confettitext' => 'Ho ho ho']);
        $this->assertStringContainsString('Ho ho ho', $this->render_and_get_page_js());
    }

    public function test_no_confetti_when_question_has_none(): void {
        $this->resetAfterTest();
        $this->finish_with_check(['confetti' => '']);
        $this->assertStringNotContainsString('local_confetti/confetti', $this->render_and_get_page_js());
    }

    public function test_no_confetti_for_unfinished_puzzle(): void {
        $this->resetAfterTest();
        $this->require_local_confetti();
        $this->start('interactive', ['confetti' => 'snow']);
        $this->process_submission(['-submit' => 1] + $this->response_with_pieces_in_place(5));
        $this->assertStringNotContainsString('local_confetti/confetti', $this->render_and_get_page_js());
    }

    public function test_no_confetti_when_reviewed_later(): void {
        $this->resetAfterTest();
        $this->finish_with_check(['confetti' => 'snow']);
        $step = $this->quba->get_question_attempt($this->slot)->get_last_step();
        $timecreated = new \ReflectionProperty(\question_attempt_step::class, 'timecreated');
        $timecreated->setValue($step, time() - \qtype_jigsaw_renderer::JUST_MARKED_WINDOW - 1);
        $this->assertStringNotContainsString('local_confetti/confetti', $this->render_and_get_page_js());
    }

    public function test_no_confetti_when_correctness_hidden(): void {
        $this->resetAfterTest();
        $this->finish_with_check(['confetti' => 'snow']);
        $this->displayoptions->correctness = \question_display_options::HIDDEN;
        $this->assertStringNotContainsString('local_confetti/confetti', $this->render_and_get_page_js());
    }
}
