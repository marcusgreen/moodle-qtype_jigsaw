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

namespace qtype_jigsaw\external;

use core_external\external_api;
use qtype_jigsaw\shapes;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/jigsaw/tests/helper.php');

/**
 * Tests for the web service behind the preview in the question form.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_preview::class)]
final class get_preview_test extends \core_external\tests\externallib_testcase {
    /**
     * Call the web service as it is called from the page.
     *
     * @param array $args
     * @return array
     */
    protected function call(array $args): array {
        $result = get_preview::execute(...$args);
        return external_api::clean_returnvalue(get_preview::execute_returns(), $result);
    }

    /**
     * A course with an editing teacher, logged in.
     *
     * @return \context the course context.
     */
    protected function set_up_teacher(): \context {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        return \context_course::instance($course->id);
    }

    public function test_preview_of_picture(): void {
        $context = $this->set_up_teacher();
        $draftitemid = \qtype_jigsaw_test_helper::make_draft_picture();

        $result = $this->call([$context->id, $draftitemid, 2, 3, \qtype_jigsaw_question::STYLE_CLASSIC, 12345]);

        $this->assertSame('', $result['error']);
        $this->assertStringContainsString('/draftfile.php/', $result['imageurl']);
        $this->assertStringEndsWith('/picture.jpg', $result['imageurl']);
        $this->assertEquals(600, $result['width']);
        $this->assertEquals(600, $result['height']);
        // The same outlines as the question will use.
        $shapes = new shapes(2, 3, 600, 600, 12345, \qtype_jigsaw_question::STYLE_CLASSIC);
        $this->assertSame(array_map(fn($n) => ['d' => $shapes->get_path($n)], range(0, 5)), $result['paths']);
    }

    public function test_preview_without_picture(): void {
        $context = $this->set_up_teacher();
        $result = $this->call([$context->id, 0, 2, 2, \qtype_jigsaw_question::STYLE_SQUARE, 1]);

        $this->assertSame('', $result['imageurl']);
        $this->assertCount(4, $result['paths']);
        $this->assertSame('M0,0L300,0L300,300L0,300L0,0Z', $result['paths'][0]['d']);
    }

    public function test_another_users_draft_is_not_used(): void {
        $this->resetAfterTest();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $draftitemid = \qtype_jigsaw_test_helper::make_draft_picture();

        $context = $this->set_up_teacher();
        $result = $this->call([$context->id, $draftitemid, 2, 2, \qtype_jigsaw_question::STYLE_CLASSIC, 1]);
        $this->assertSame('', $result['imageurl']);
    }

    public function test_size_errors(): void {
        $context = $this->set_up_teacher();

        $result = $this->call([$context->id, 0, 7, 7, \qtype_jigsaw_question::STYLE_CLASSIC, 1]);
        $this->assertSame(get_string('errortoomanypieces', 'qtype_jigsaw', 36), $result['error']);
        $this->assertSame([], $result['paths']);

        $result = $this->call([$context->id, 0, 1, 3, \qtype_jigsaw_question::STYLE_CLASSIC, 1]);
        $this->assertSame(get_string('errorsize', 'qtype_jigsaw'), $result['error']);
    }

    public function test_students_cannot_use_it(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));

        $this->expectException(\required_capability_exception::class);
        get_preview::execute(\context_course::instance($course->id)->id, 0, 2, 2, 0, 1);
    }
}
