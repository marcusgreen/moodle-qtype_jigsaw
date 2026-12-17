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
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Check that the example questions in examples/ import.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw::class)]
final class examples_test extends \advanced_testcase {
    public function test_examples_import(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $qbank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $context = \context_module::instance($qbank->cmid);
        $importer = new \qformat_xml();
        $importer->setContexts([$context]);
        $importer->setCourse($course);
        $importer->setCategory(question_get_default_category($context->id, true));
        $importer->setCatfromfile(false);
        $importer->setFilename($CFG->dirroot . '/question/type/jigsaw/examples/jigsaw_examples.xml');
        $importer->setRealfilename('jigsaw_examples.xml');
        $importer->setMatchgrades('error');
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        $this->assertTrue($importer->importprocess());

        $ids = $DB->get_records_menu('question', ['qtype' => 'jigsaw'], 'id', 'name, id');
        $this->assertSame(['Farm (3 x 3)', 'Farm (4 x 4, turning pieces)', 'Number square'], array_keys($ids));

        $farm = \question_bank::load_question_data($ids['Farm (4 x 4, turning pieces)']);
        $this->assertEquals(4, $farm->options->numrows);
        $this->assertEquals(1, $farm->options->allowrotation);
        $this->assertEquals(1, $farm->options->checkpartial);
        $this->assertEquals(424242, $farm->options->shapeseed);
        $this->assertCount(2, $farm->hints);
        $this->assertStringStartsWith('A farm on a sunny day', $farm->options->imagealt);

        $numbers = \question_bank::load_question_data($ids['Number square']);
        $this->assertEquals(\qtype_jigsaw_question::STYLE_SQUARE, $numbers->options->piecestyle);
        $this->assertEquals(\qtype_jigsaw_question::GRADING_ALL_OR_NOTHING, $numbers->options->gradingmode);

        // Each has its picture, at the size it was drawn.
        $expected = ['Farm (3 x 3)' => [960, 640], 'Farm (4 x 4, turning pieces)' => [960, 640], 'Number square' => [800, 800]];
        foreach ($ids as $name => $id) {
            $files = get_file_storage()->get_area_files($context->id, 'qtype_jigsaw', 'jigsawimage', $id, 'id', false);
            $this->assertCount(1, $files, $name);
            $info = reset($files)->get_imageinfo();
            $this->assertSame($expected[$name], [$info['width'], $info['height']], $name);
        }
    }
}
