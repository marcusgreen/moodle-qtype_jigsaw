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
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/jigsaw/tests/helper.php');

/**
 * Unit tests for the jigsaw question type class.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw::class)]
final class questiontype_test extends \advanced_testcase {
    /**
     * Create a 3 x 3 question.
     *
     * @param array $overrides form data to change.
     * @return array the question and its category.
     */
    protected function create_question(array $overrides = []): array {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = $generator->create_question('jigsaw', 'threebythree', ['category' => $category->id] + $overrides);
        return [$question, $category];
    }

    /**
     * The names of the files in the picture file area.
     *
     * @param int $contextid
     * @param int $questionid
     * @return string[]
     */
    protected function get_picture_names(int $contextid, int $questionid): array {
        $files = get_file_storage()->get_area_files(
            $contextid,
            'qtype_jigsaw',
            \qtype_jigsaw::FILEAREA_IMAGE,
            $questionid,
            'id',
            false
        );
        return array_values(array_map(fn($file) => $file->get_filename(), $files));
    }

    /**
     * Export a question to Moodle XML.
     *
     * @param int $questionid
     * @return string the XML for the question, inside <quiz>.
     */
    protected function export_question(int $questionid): string {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $questiondata = \question_bank::load_question_data($questionid);
        $exporter = new \qformat_xml();
        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n" . $exporter->writequestion($questiondata) . "</quiz>\n";
    }

    public function test_name(): void {
        $qtype = \question_bank::get_qtype('jigsaw');
        $this->assertInstanceOf(\qtype_jigsaw::class, $qtype);
        $this->assertSame('jigsaw', $qtype->name());
    }

    public function test_random_guess_score(): void {
        $this->assertSame(0, \question_bank::get_qtype('jigsaw')->get_random_guess_score(new \stdClass()));
    }

    public function test_save_and_load(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question(['numrows' => 2, 'numcols' => 4, 'allowrotation' => 1,
            'snaptolerance' => '0.3', 'showguide' => \qtype_jigsaw_question::GUIDE_FAINT]);

        $data = \question_bank::load_question_data($question->id);
        $this->assertEquals(2, $data->options->numrows);
        $this->assertEquals(4, $data->options->numcols);
        $this->assertEquals(1, $data->options->allowrotation);
        $this->assertEquals(0.3, (float) $data->options->snaptolerance);
        $this->assertEquals(\qtype_jigsaw_question::GUIDE_FAINT, $data->options->showguide);
        $this->assertGreaterThan(0, $data->options->shapeseed);
        $this->assertSame('A test picture', $data->options->imagealt);
        $this->assertSame(\test_question_maker::STANDARD_OVERALL_CORRECT_FEEDBACK, $data->options->correctfeedback);
        $this->assertCount(2, $data->hints);
        $this->assertSame(['picture.jpg'], $this->get_picture_names($category->contextid, $question->id));

        $definition = \question_bank::load_question($question->id);
        $this->assertInstanceOf(\qtype_jigsaw_question::class, $definition);
        $this->assertSame(8, $definition->get_num_pieces());
        $this->assertTrue($definition->allowrotation);
        $this->assertSame(0.3, $definition->snaptolerance);
    }

    public function test_confetti_saved(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$none] = $this->create_question();
        [$own] = $this->create_question(['confetti' => 'text', 'confettitext' => ' Ho ho ho ']);

        $this->assertSame('', $DB->get_field('question_jigsaw', 'confetti', ['questionid' => $none->id]));
        $loaded = \question_bank::load_question($own->id);
        $this->assertSame('text', $loaded->confetti);
        $this->assertSame('Ho ho ho', $loaded->confettitext);
    }

    public function test_unknown_confetti_preset_is_not_saved(): void {
        global $DB;
        if (!\qtype_jigsaw::confetti_available()) {
            $this->markTestSkipped('local_confetti is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question(['confetti' => 'glitterbomb']);
        $this->assertSame('', $DB->get_field('question_jigsaw', 'confetti', ['questionid' => $question->id]));
    }

    public function test_import_of_old_xml_has_no_confetti(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question(['confetti' => 'snow']);
        // XML from before jigsaws had confetti.
        $xml = preg_replace('~\s*<confetti(text)?>[^<]*</confetti(text)?>~', '', $this->export_question($question->id));
        $this->assertStringNotContainsString('<confetti>', $xml);

        [$imported] = (new \qformat_xml())->readquestions(explode("\n", $xml));
        $this->assertSame('jigsaw', $imported->qtype);
        $this->assertSame('', $imported->confetti);
        $this->assertSame('', $imported->confettitext);
    }

    public function test_shape_seed_kept_unless_new_shapes_asked_for(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question();
        $qtype = \question_bank::get_qtype('jigsaw');
        $seed = (int) $DB->get_field('question_jigsaw', 'shapeseed', ['questionid' => $question->id]);

        $formdata = (new \qtype_jigsaw_test_helper())->get_jigsaw_question_form_data_threebythree();
        $formdata->id = $question->id;
        $formdata->context = \context::instance_by_id($category->contextid);
        $formdata->shapeseed = $seed;
        $qtype->save_question_options($formdata);
        $this->assertEquals($seed, $DB->get_field('question_jigsaw', 'shapeseed', ['questionid' => $question->id]));

        $formdata->newshapes = 1;
        $qtype->save_question_options($formdata);
        $this->assertNotEquals($seed, $DB->get_field('question_jigsaw', 'shapeseed', ['questionid' => $question->id]));
        $this->assertEquals(1, $DB->count_records('question_jigsaw', ['questionid' => $question->id]));
    }

    public function test_move_files(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question();
        $newcategory = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question_category();

        \question_bank::get_qtype('jigsaw')->move_files($question->id, $category->contextid, $newcategory->contextid);
        $this->assertSame([], $this->get_picture_names($category->contextid, $question->id));
        $this->assertSame(['picture.jpg'], $this->get_picture_names($newcategory->contextid, $question->id));
    }

    public function test_delete_question_removes_files_and_options(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question();

        question_delete_question($question->id);
        $this->assertFalse($DB->record_exists('question_jigsaw', ['questionid' => $question->id]));
        $this->assertSame([], $this->get_picture_names($category->contextid, $question->id));
    }

    public function test_xml_round_trip(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question(['numcols' => 4, 'gradingmode' => \qtype_jigsaw_question::GRADING_ALL_OR_NOTHING,
            'confetti' => 'text', 'confettitext' => '⭐']);
        $xml = $this->export_question($question->id);
        $this->assertStringContainsString('<numcols>4</numcols>', $xml);
        $this->assertStringContainsString('<confetti>text</confetti>', $xml);
        $this->assertStringContainsString('<confettitext>⭐</confettitext>', $xml);
        $this->assertStringContainsString('<jigsawimage>', $xml);
        $xmlfile = make_request_directory() . '/question.xml';
        file_put_contents($xmlfile, $xml);

        $course = $this->getDataGenerator()->create_course();
        $qbank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $context = \context_module::instance($qbank->cmid);
        $importer = new \qformat_xml();
        $importer->setContexts([$context]);
        $importer->setCourse($course);
        $importer->setCategory(question_get_default_category($context->id, true));
        $importer->setFilename($xmlfile);
        $importer->setRealfilename('question.xml');
        $importer->setMatchgrades('error');
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        $this->assertTrue($importer->importprocess());

        $newid = (int) $DB->get_field_sql('SELECT MAX(id) FROM {question} WHERE qtype = ?', ['jigsaw']);
        $this->assertNotEquals($question->id, $newid);
        $new = \question_bank::load_question_data($newid);
        $old = \question_bank::load_question_data($question->id);
        foreach (
            ['numrows', 'numcols', 'piecestyle', 'allowrotation', 'snaptolerance', 'showguide', 'shapeseed',
                'gradingmode', 'checkpartial', 'imagealt', 'partiallycorrectfeedback', 'shownumcorrect', 'confetti',
                'confettitext'] as $field
        ) {
            $this->assertEquals($old->options->$field, $new->options->$field, $field);
        }
        $this->assertCount(2, $new->hints);
        $this->assertSame(['picture.jpg'], $this->get_picture_names($context->id, $newid));

        // A second export of the imported question gives the same XML, apart from the question id.
        $this->assertEquals(
            preg_replace('~<!-- question: \d+  -->~', '', $xml),
            preg_replace('~<!-- question: \d+  -->~', '', $this->export_question($newid))
        );
    }
}
