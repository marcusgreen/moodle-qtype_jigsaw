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

namespace qtype_jigsaw\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/jigsaw/edit_jigsaw_form.php');
require_once($CFG->dirroot . '/question/type/jigsaw/tests/helper.php');

/**
 * Unit tests for the jigsaw edit form.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_jigsaw_edit_form::class)]
final class edit_form_test extends \advanced_testcase {
    /**
     * Make a form for a new question in a new question bank.
     *
     * @param bool $editing make the form for an existing question.
     * @return array the form and the question category.
     */
    protected function get_form(bool $editing = false): array {
        global $PAGE, $USER;
        $this->setAdminUser();
        $this->resetAfterTest();

        $course = self::getDataGenerator()->create_course();
        $qbank = self::getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $bankcontext = \context_module::instance($qbank->cmid);
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $PAGE->set_context($bankcontext);
        $category = question_get_default_category($bankcontext->id, true);

        $question = new \stdClass();
        if ($editing) {
            $question->id = self::getDataGenerator()->get_plugin_generator('core_question')
                ->create_question('jigsaw', 'threebythree', ['category' => $category->id])->id;
        }
        $question->qtype = 'jigsaw';
        $question->contextid = $bankcontext->id;
        $question->createdby = $USER->id;
        $question->category = $category->id;
        $question->beingcopied = false;
        $question->formoptions = new \stdClass();
        $question->formoptions->canedit = true;
        $question->formoptions->canmove = true;
        $question->formoptions->cansaveasnew = false;
        $question->formoptions->movecontext = false;
        $question->formoptions->repeatelements = true;
        $question->formoptions->mustbeusable = false;

        $form = new \qtype_jigsaw_edit_form(
            new \moodle_url('/'),
            $question,
            $category,
            new \core_question\local\bank\question_edit_contexts($bankcontext)
        );
        return [$form, $category];
    }

    /**
     * Data that passes the jigsaw validation.
     *
     * @param \stdClass $category
     * @return array
     */
    protected function get_valid_data(\stdClass $category): array {
        return [
            'category' => $category->id . ',' . $category->contextid,
            'name' => 'Jigsaw',
            'questiontext' => ['text' => 'Put the picture together.', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'jigsawimage' => \qtype_jigsaw_test_helper::make_draft_picture(),
            'imagealt' => 'A test picture',
            'numrows' => 3,
            'numcols' => 4,
            'snaptolerance' => '0.2',
        ];
    }

    /**
     * The jigsaw validation errors only.
     *
     * @param \qtype_jigsaw_edit_form $form
     * @param array $data
     * @return array
     */
    protected function get_jigsaw_errors(\qtype_jigsaw_edit_form $form, array $data): array {
        $errors = $form->validation($data, []);
        return array_intersect_key($errors, array_flip(['jigsawimage', 'imagealt', 'sizegroup', 'snaptolerance']));
    }

    public function test_fields_render(): void {
        [$form] = $this->get_form();
        $html = $form->render();

        $this->assertStringContainsString('data-maxsize="' . \qtype_jigsaw::IMAGE_MAX_SIZE . '"', $html);
        $names = ['imagealt', 'numrows', 'numcols', 'piecestyle', 'allowrotation', 'snaptolerance', 'showguide',
            'shapeseed', 'gradingmode', 'checkpartial', 'correctfeedback', 'hint[0]'];
        foreach ($names as $name) {
            $this->assertStringContainsString('name="' . $name, $html, $name);
        }
        // New questions get their shapes when saved, so there is nothing to reshuffle.
        $this->assertStringNotContainsString('name="newshapes"', $html);
    }

    public function test_newshapes_shown_when_editing(): void {
        [$form] = $this->get_form(true);
        $this->assertStringContainsString('name="newshapes"', $form->render());
    }

    public function test_valid_data(): void {
        [$form, $category] = $this->get_form();
        $this->assertSame([], $this->get_jigsaw_errors($form, $this->get_valid_data($category)));
    }

    public function test_missing_picture_and_alt(): void {
        [$form, $category] = $this->get_form();
        $data = ['jigsawimage' => file_get_unused_draft_itemid(), 'imagealt' => '  '] + $this->get_valid_data($category);

        $errors = $this->get_jigsaw_errors($form, $data);
        $this->assertSame(get_string('errornoimage', 'qtype_jigsaw'), $errors['jigsawimage']);
        $this->assertSame(get_string('required'), $errors['imagealt']);
    }

    public function test_too_many_pieces(): void {
        [$form, $category] = $this->get_form();
        $data = ['numrows' => 7, 'numcols' => 7] + $this->get_valid_data($category);

        $errors = $this->get_jigsaw_errors($form, $data);
        $this->assertSame(get_string('errortoomanypieces', 'qtype_jigsaw', 36), $errors['sizegroup']);

        // The limit comes from the site setting.
        set_config('maxpieces', 49, 'qtype_jigsaw');
        $this->assertArrayNotHasKey('sizegroup', $this->get_jigsaw_errors($form, $data));
    }

    public function test_invalid_size_and_tolerance(): void {
        [$form, $category] = $this->get_form();
        $data = ['numrows' => 1, 'snaptolerance' => '0.9'] + $this->get_valid_data($category);

        $errors = $this->get_jigsaw_errors($form, $data);
        $this->assertSame(get_string('errorsize', 'qtype_jigsaw'), $errors['sizegroup']);
        $this->assertSame(get_string('required'), $errors['snaptolerance']);
    }

    public function test_new_question_gets_shapes_and_preview(): void {
        [$form] = $this->get_form();
        $form->set_data((object) ['qtype' => 'jigsaw']);
        $html = $form->render();

        // The seed is chosen now, so the preview shows the pieces that will be saved.
        $this->assertMatchesRegularExpression('~name="shapeseed" type="hidden" value="[1-9]\d*"~', $html);
        $this->assertStringContainsString('data-region="jigsaw-preview"', $html);
        $this->assertStringContainsString('data-action="changeshapes"', $html);
    }
}
