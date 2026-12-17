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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/jigsaw/questiontype.php');

/**
 * Unit tests for the jigsaw question type class.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw::class)]
final class questiontype_test extends \advanced_testcase {
    public function test_name(): void {
        $qtype = \question_bank::get_qtype('jigsaw');
        $this->assertInstanceOf(\qtype_jigsaw::class, $qtype);
        $this->assertSame('jigsaw', $qtype->name());
    }

    public function test_random_guess_score(): void {
        $this->assertSame(0, \question_bank::get_qtype('jigsaw')->get_random_guess_score(new \stdClass()));
    }
}
