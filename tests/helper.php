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
 * Test helpers for the jigsaw question type.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/jigsaw/questiontype.php');

/**
 * Test questions for the jigsaw question type.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_jigsaw_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['threebythree'];
    }

    /**
     * Put the fixture picture into a new draft area of the current user.
     *
     * @return int the draft item id.
     */
    public static function make_draft_picture(): int {
        global $CFG, $USER;
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'picture.jpg',
        ], $CFG->dirroot . '/question/type/jigsaw/tests/fixtures/picture.jpg');
        return $draftitemid;
    }

    /**
     * Form data for a 3 x 3 jigsaw of the fixture picture, as from the edit form.
     * Used by the question generator, e.g. the Behat step "the following
     * questions exist" with template "threebythree".
     *
     * @return stdClass
     */
    public function get_jigsaw_question_form_data_threebythree() {
        $fromform = new stdClass();
        $fromform->name = 'Jigsaw 3 x 3';
        $fromform->questiontext = ['text' => '<p>Put the picture back together.</p>', 'format' => FORMAT_HTML];
        $fromform->generalfeedback = ['text' => 'It is a picture.', 'format' => FORMAT_HTML];
        $fromform->defaultmark = 1;
        $fromform->jigsawimage = self::make_draft_picture();
        $fromform->imagealt = 'A test picture';
        $fromform->numrows = 3;
        $fromform->numcols = 3;
        $fromform->piecestyle = qtype_jigsaw_question::STYLE_CLASSIC;
        $fromform->allowrotation = 0;
        $fromform->snaptolerance = '0.2';
        $fromform->showguide = qtype_jigsaw_question::GUIDE_NONE;
        $fromform->gradingmode = qtype_jigsaw_question::GRADING_PARTIAL;
        $fromform->checkpartial = 0;
        $fromform->penalty = 0.3333333;
        $fromform->hint = [
            ['text' => 'First hint', 'format' => FORMAT_HTML],
            ['text' => 'Second hint', 'format' => FORMAT_HTML],
        ];
        $fromform->hintshownumcorrect = [1, 1];
        $fromform->hintclearwrong = [0, 1];
        test_question_maker::set_standard_combined_feedback_form_data($fromform);
        return $fromform;
    }

    /**
     * A 3 x 3 jigsaw question definition, without files, for unit tests.
     *
     * @return qtype_jigsaw_question
     */
    public function make_jigsaw_question_threebythree() {
        question_bank::load_question_definition_classes('jigsaw');
        $question = new qtype_jigsaw_question();
        test_question_maker::initialise_a_question($question);
        $question->name = 'Jigsaw 3 x 3';
        $question->questiontext = 'Put the picture back together.';
        $question->generalfeedback = '';
        $question->qtype = question_bank::get_qtype('jigsaw');
        $question->numrows = 3;
        $question->numcols = 3;
        $question->piecestyle = qtype_jigsaw_question::STYLE_CLASSIC;
        $question->allowrotation = false;
        $question->snaptolerance = 0.2;
        $question->showguide = qtype_jigsaw_question::GUIDE_NONE;
        $question->shapeseed = 12345;
        $question->gradingmode = qtype_jigsaw_question::GRADING_PARTIAL;
        $question->checkpartial = false;
        $question->imagealt = 'A test picture';
        $question->penalty = 0.3333333;
        test_question_maker::set_standard_combined_feedback_fields($question);
        return $question;
    }
}
