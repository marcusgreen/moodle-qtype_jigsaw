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

use question_attempt_step;
use question_classified_response;
use question_state;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/jigsaw/tests/helper.php');

/**
 * Unit tests for the jigsaw question definition: positions, grading and state.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw_question::class)]
final class question_test extends \advanced_testcase {
    /**
     * A 3 x 3 question with a known scatter.
     *
     * @param array $properties properties to change, such as allowrotation.
     * @return \qtype_jigsaw_question
     */
    protected function make_question(array $properties = []): \qtype_jigsaw_question {
        $question = test_question_maker::make_question('jigsaw', 'threebythree');
        foreach ($properties as $name => $value) {
            $question->$name = $value;
        }
        $question->start_attempt(new question_attempt_step(), 1);
        return $question;
    }

    /**
     * A response with every piece where it started, then some pieces moved.
     *
     * @param \qtype_jigsaw_question $question
     * @param array $moved piece number => "x,y,r".
     * @return array
     */
    protected function make_response(\qtype_jigsaw_question $question, array $moved = []): array {
        $response = [];
        foreach ($question->scatter as $n => $piece) {
            $response['p' . $n] = $question->format_piece($piece);
        }
        foreach ($moved as $n => $value) {
            $response['p' . $n] = $value;
        }
        return $response;
    }

    /**
     * A response with the first few pieces in place and the rest where they started.
     *
     * @param \qtype_jigsaw_question $question
     * @param int $count how many pieces to put in place.
     * @return array
     */
    protected function make_partial_response(\qtype_jigsaw_question $question, int $count): array {
        $correct = $question->get_correct_response();
        return $this->make_response($question, array_combine(
            range(0, $count - 1),
            array_slice(array_values($correct), 0, $count)
        ));
    }

    public function test_expected_data(): void {
        $question = $this->make_question();
        $expected = $question->get_expected_data();
        $this->assertCount(9, $expected);
        $this->assertSame(PARAM_RAW_TRIMMED, $expected['p0']);
        $this->assertArrayHasKey('p8', $expected);
    }

    public function test_correct_response(): void {
        $question = $this->make_question();
        $correct = $question->get_correct_response();
        $this->assertSame('0,0,0', $correct['p0']);
        $this->assertSame('0.3333,0,0', $correct['p1']);
        $this->assertSame('0.6667,0.6667,0', $correct['p8']);

        $this->assertTrue($question->is_complete_response($correct));
        $this->assertSame('', $question->get_validation_error($correct));
        $this->assertEquals([1, question_state::$gradedright], $question->grade_response($correct));
    }

    public function test_scatter_starts_off_the_board(): void {
        $question = $this->make_question(['numrows' => 4, 'numcols' => 5]);
        $this->assertCount(20, $question->scatter);
        foreach ($question->scatter as $n => [$x, $y, $r]) {
            $onleft = $x >= -\qtype_jigsaw_question::TRAY_GAP - \qtype_jigsaw_question::TRAY_WIDTH
                && $x + 0.2 <= -\qtype_jigsaw_question::TRAY_GAP + 0.0001;
            $onright = $x >= 1 + \qtype_jigsaw_question::TRAY_GAP
                && $x + 0.2 <= 1 + \qtype_jigsaw_question::TRAY_GAP + \qtype_jigsaw_question::TRAY_WIDTH + 0.0001;
            $this->assertTrue($onleft || $onright, "Piece $n at x = $x is not in a tray.");
            $this->assertGreaterThanOrEqual(0, $y);
            $this->assertLessThanOrEqual(0.75, $y);
            $this->assertEquals(0, $r);
        }
        // Nothing starts in place, so an untouched puzzle cannot be graded.
        $response = $this->make_response($question);
        $this->assertSame([0, 20], $question->get_num_parts_right($response));
        $this->assertFalse($question->is_gradable_response($response));
    }

    public function test_scatter_rotation(): void {
        $question = $this->make_question(['allowrotation' => true]);
        foreach ($question->scatter as [, , $r]) {
            $this->assertContainsEquals($r, [0, 90, 180, 270]);
        }
    }

    public function test_scatter_free_rotation(): void {
        $this->resetAfterTest();
        set_config('freerotation', 1, 'qtype_jigsaw');
        $question = $this->make_question(['allowrotation' => true, 'numrows' => 6, 'numcols' => 6]);
        $angles = array_unique(array_column($question->scatter, 2));
        foreach ($angles as $r) {
            $this->assertSame(0, $r % 15);
            $this->assertLessThan(360, $r);
        }
        // 36 pieces at 24 possible angles: more than the four quarter turns.
        $this->assertGreaterThan(4, count($angles));
    }

    public function test_scatter_saved_with_attempt(): void {
        $question = test_question_maker::make_question('jigsaw', 'threebythree');
        $step = new question_attempt_step();
        $question->start_attempt($step, 1);
        $scatter = $question->scatter;
        $this->assertCount(9, explode(';', $step->get_qt_var('_scatter')));

        $reloaded = test_question_maker::make_question('jigsaw', 'threebythree');
        $reloaded->apply_attempt_state($step);
        $this->assertEqualsWithDelta($scatter, $reloaded->scatter, 0.00001);
    }

    public function test_parse_piece(): void {
        $question = $this->make_question();
        $this->assertSame([0.25, -0.5, 90.0], $question->parse_piece('0.25,-0.5,90'));
        $this->assertSame([3.0, -3.0, 0.0], $question->parse_piece('100,-100,0'));
        $this->assertSame([0.0, 0.0, 270.0], $question->parse_piece('0,0,-90'));
        $this->assertSame([0.0, 0.0, 30.0], $question->parse_piece(' 0,0,750 '));
        foreach (['', 'abc', '1,2', '1,2,3,4', '1e5,0,0', '0, 0,0', 'NaN,0,0', '.5,0,0', null, ['0,0,0']] as $bad) {
            $this->assertNull($question->parse_piece($bad), var_export($bad, true));
        }
    }

    /**
     * Piece 4, the middle of a 3 x 3 puzzle, belongs at 1/3, 1/3.
     *
     * @return array
     */
    public static function piece_position_provider(): array {
        $third = 1 / 3;
        return [
            'exact' => ['0.3333,0.3333,0', false, true],
            'just inside tolerance across' => [($third + 0.19 / 3) . ",$third,0", false, true],
            'just outside tolerance across' => [($third + 0.21 / 3) . ",$third,0", false, false],
            'inside tolerance diagonally' => [($third + 0.1 / 3) . ',' . ($third - 0.1 / 3) . ',0', false, true],
            'outside tolerance diagonally' => [($third + 0.15 / 3) . ',' . ($third + 0.15 / 3) . ',0', false, false],
            'in the cell beside' => ['0.6667,0.3333,0', false, false],
            'in the tray' => ['-0.4,0.3333,0', false, false],
            'rotation ignored when not allowed' => ['0.3333,0.3333,90', false, true],
            'turned a quarter' => ['0.3333,0.3333,90', true, false],
            'upside down' => ['0.3333,0.3333,180', true, false],
            'turned a little clockwise' => ['0.3333,0.3333,15', true, true],
            'turned a little anticlockwise' => ['0.3333,0.3333,345', true, true],
            'turned too far' => ['0.3333,0.3333,20', true, false],
            'not valid' => ['middle', false, false],
        ];
    }

    /**
     * Test where a piece counts as in place.
     *
     * @param string $value the position of piece 4.
     * @param bool $allowrotation
     * @param bool $expected whether the piece is in place.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('piece_position_provider')]
    public function test_is_piece_correct(string $value, bool $allowrotation, bool $expected): void {
        $question = $this->make_question(['allowrotation' => $allowrotation]);
        $this->assertSame($expected, $question->is_piece_correct(4, ['p4' => $value]));
    }

    public function test_snap_tolerance_from_question(): void {
        $question = $this->make_question(['snaptolerance' => 0.3]);
        $this->assertTrue($question->is_piece_correct(4, ['p4' => (1 / 3 + 0.25 / 3) . ',0.3333,0']));
        $question->snaptolerance = 0.1;
        $this->assertFalse($question->is_piece_correct(4, ['p4' => (1 / 3 + 0.15 / 3) . ',0.3333,0']));
    }

    public function test_partial_grading(): void {
        $question = $this->make_question();
        $response = $this->make_partial_response($question, 3);

        $this->assertSame([3, 9], $question->get_num_parts_right($response));
        [$fraction, $state] = $question->grade_response($response);
        $this->assertEqualsWithDelta(1 / 3, $fraction, 0.0000001);
        $this->assertEquals(question_state::$gradedpartial, $state);

        $this->assertFalse($question->is_complete_response($response));
        $this->assertTrue($question->is_gradable_response($response));
        $this->assertSame(
            get_string('pleasecomplete', 'qtype_jigsaw', (object) ['wrong' => 6, 'total' => 9]),
            $question->get_validation_error($response)
        );
        $this->assertSame('3 of 9 pieces placed correctly', $question->summarise_response($response));
    }

    public function test_all_or_nothing_grading(): void {
        $question = $this->make_question(['gradingmode' => \qtype_jigsaw_question::GRADING_ALL_OR_NOTHING]);
        $this->assertEquals(
            [0, question_state::$gradedwrong],
            $question->grade_response($this->make_partial_response($question, 8))
        );
        $this->assertEquals(
            [1, question_state::$gradedright],
            $question->grade_response($question->get_correct_response())
        );
    }

    public function test_moved_but_wrong_is_gradable(): void {
        $question = $this->make_question();
        $response = $this->make_response($question, [0 => '0.6667,0.6667,0']);
        $this->assertTrue($question->is_gradable_response($response));
        $this->assertEquals([0, question_state::$gradedwrong], $question->grade_response($response));
    }

    public function test_empty_and_invalid_responses(): void {
        $question = $this->make_question();
        foreach ([[], ['p0' => 'junk'], ['p0' => '']] as $response) {
            $this->assertFalse($question->is_gradable_response($response));
            $this->assertFalse($question->is_complete_response($response));
            $this->assertNull($question->summarise_response($response));
        }
    }

    public function test_is_same_response(): void {
        $question = $this->make_question();
        $response = $this->make_partial_response($question, 2);
        $this->assertTrue($question->is_same_response($response, $response));
        $this->assertFalse($question->is_same_response($response, ['p0' => '0.1,0,0'] + $response));
        $this->assertTrue($question->is_same_response([], ['other' => 'x']));
    }

    public function test_clear_wrong_from_response(): void {
        $question = $this->make_question();
        $response = $this->make_partial_response($question, 2);
        $response['p5'] = '0,0,0';

        $cleared = $question->clear_wrong_from_response($response);
        $this->assertSame($response['p0'], $cleared['p0']);
        $this->assertSame($response['p1'], $cleared['p1']);
        $this->assertSame($question->format_piece($question->scatter[5]), $cleared['p5']);
    }

    public function test_compute_final_grade(): void {
        $question = $this->make_question();
        $correct = $question->get_correct_response();
        $partial = $this->make_partial_response($question, 3);

        $this->assertEquals(0, $question->compute_final_grade([], 3));
        $this->assertEquals(1, $question->compute_final_grade([$correct], 3));
        $this->assertEqualsWithDelta(1 - 0.3333333, $question->compute_final_grade([$partial, $correct], 3), 0.000001);
        $this->assertEquals(0, $question->compute_final_grade([$partial, $partial, $partial], 3));
    }

    public function test_classify_response(): void {
        $question = $this->make_question();
        $response = $this->make_partial_response($question, 1);
        $response['p1'] = '0.6667,0,0';

        $classified = $question->classify_response($response);
        $this->assertCount(9, $classified);
        $this->assertEquals(new question_classified_response(1, get_string('correct', 'question'), 1), $classified[0]);
        $this->assertEquals(new question_classified_response(0, get_string('incorrect', 'question'), 0), $classified[1]);
        $this->assertEquals(question_classified_response::no_response(), $classified[2]);
    }

    public function test_check_partial_makes_unfinished_puzzles_complete(): void {
        $question = $this->make_question(['checkpartial' => true]);
        $untouched = $this->make_response($question);
        $partial = $this->make_partial_response($question, 3);

        $this->assertFalse($question->is_complete_response($untouched));
        $this->assertSame(get_string('pleasemove', 'qtype_jigsaw'), $question->get_validation_error($untouched));
        $this->assertTrue($question->is_complete_response($partial));
        $this->assertSame('', $question->get_validation_error($partial));
        // Grading is the same either way.
        $this->assertEqualsWithDelta(1 / 3, $question->grade_response($partial)[0], 0.0000001);
    }

    public function test_piece_labels_do_not_give_away_the_answer(): void {
        $question = $this->make_question();
        $labels = $question->get_piece_labels();

        $this->assertSame(range(0, 8), array_keys($labels));
        $this->assertEqualsCanonicalizing(range(1, 9), array_values($labels));
        // Numbered down the left tray, then down the right.
        $bylabel = array_flip($labels);
        ksort($bylabel);
        $previous = null;
        foreach ($bylabel as $n) {
            [$x, $y] = $question->scatter[$n];
            $key = [$x > 0.5, $y, $x];
            if ($previous !== null) {
                $this->assertGreaterThanOrEqual(0, $key <=> $previous);
            }
            $previous = $key;
        }
    }

    public function test_piece_labels_without_scatter(): void {
        $question = test_question_maker::make_question('jigsaw', 'threebythree');
        $this->assertSame(array_combine(range(0, 8), range(1, 9)), $question->get_piece_labels());
    }
}
