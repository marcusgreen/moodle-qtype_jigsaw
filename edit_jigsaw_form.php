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
 * Editing form for the jigsaw question type.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/jigsaw/questiontype.php');

\local_imageeditor\imageeditor::register_form_element();

/**
 * Jigsaw editing form: the picture, how it is cut and how it is graded.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_jigsaw_edit_form extends question_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        global $PAGE;
        $config = get_config('qtype_jigsaw');

        $mform->addElement('header', 'imageheader', get_string('imageheader', 'qtype_jigsaw'));
        $mform->setExpanded('imageheader');
        $mform->addElement(
            \local_imageeditor\imageeditor::ELEMENT_TYPE,
            'jigsawimage',
            get_string('jigsawimage', 'qtype_jigsaw'),
            null,
            [
                'component' => 'qtype_jigsaw',
                'filearea' => qtype_jigsaw::FILEAREA_IMAGE,
                'contextid' => $this->context->id,
                'maxsize' => qtype_jigsaw::IMAGE_MAX_SIZE,
            ]
        );
        $mform->addHelpButton('jigsawimage', 'jigsawimage', 'qtype_jigsaw');

        $mform->addElement('textarea', 'imagealt', get_string('imagealt', 'qtype_jigsaw'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('imagealt', PARAM_TEXT);
        $mform->addRule('imagealt', null, 'required', null, 'client');
        $mform->addHelpButton('imagealt', 'imagealt', 'qtype_jigsaw');

        $mform->addElement('header', 'puzzleheader', get_string('puzzleheader', 'qtype_jigsaw'));
        $mform->setExpanded('puzzleheader');

        $sizes = qtype_jigsaw::get_size_options();
        $mform->addGroup([
            $mform->createElement('select', 'numrows', get_string('numrows', 'qtype_jigsaw'), $sizes),
            $mform->createElement('static', 'by', '', get_string('rowsbycols', 'qtype_jigsaw')),
            $mform->createElement('select', 'numcols', get_string('numcols', 'qtype_jigsaw'), $sizes),
        ], 'sizegroup', get_string('puzzlesize', 'qtype_jigsaw'), ' ', false);
        $mform->setDefault('numrows', $config->numrows ?? 3);
        $mform->setDefault('numcols', $config->numcols ?? 3);
        $mform->addHelpButton('sizegroup', 'puzzlesize', 'qtype_jigsaw', '', false, qtype_jigsaw::get_max_pieces());

        $mform->addElement(
            'select',
            'piecestyle',
            get_string('piecestyle', 'qtype_jigsaw'),
            qtype_jigsaw::get_piece_style_options()
        );
        $mform->setDefault('piecestyle', $config->piecestyle ?? qtype_jigsaw_question::STYLE_CLASSIC);

        $mform->addElement('advcheckbox', 'allowrotation', get_string('allowrotation', 'qtype_jigsaw'));
        $mform->setDefault('allowrotation', $config->allowrotation ?? 0);
        $rotationhelp = empty($config->freerotation) ? 'allowrotation' : 'allowfreerotation';
        $mform->addHelpButton('allowrotation', $rotationhelp, 'qtype_jigsaw');

        $mform->addElement(
            'select',
            'snaptolerance',
            get_string('snaptolerance', 'qtype_jigsaw'),
            qtype_jigsaw::get_snap_tolerance_options()
        );
        $mform->setDefault('snaptolerance', $config->snaptolerance ?? qtype_jigsaw::DEFAULT_SNAP_TOLERANCE);
        $mform->addHelpButton('snaptolerance', 'snaptolerance', 'qtype_jigsaw');

        $mform->addElement('select', 'showguide', get_string('showguide', 'qtype_jigsaw'), qtype_jigsaw::get_guide_options());
        $mform->addHelpButton('showguide', 'showguide', 'qtype_jigsaw');

        // The preview is drawn by JavaScript, which also shows the button.
        $preview = html_writer::div(
            get_string('previewnojs', 'qtype_jigsaw'),
            'jigsaw-preview',
            ['data-region' => 'jigsaw-preview']
        ) . html_writer::tag('button', get_string('changeshapes', 'qtype_jigsaw'), [
                'type' => 'button',
                'class' => 'btn btn-secondary mt-2 d-none',
                'data-action' => 'changeshapes',
            ]);
        $mform->addElement('static', 'jigsawpreview', get_string('preview', 'qtype_jigsaw'), $preview);
        $mform->addHelpButton('jigsawpreview', 'preview', 'qtype_jigsaw');
        $PAGE->requires->js_call_amd('qtype_jigsaw/preview', 'init', [$this->context->id]);

        // The seed keeps the piece shapes the same each time the question is saved.
        $mform->addElement('hidden', 'shapeseed');
        $mform->setType('shapeseed', PARAM_INT);
        if (!empty($this->question->id)) {
            $mform->addElement('advcheckbox', 'newshapes', get_string('newshapes', 'qtype_jigsaw'));
            $mform->addHelpButton('newshapes', 'newshapes', 'qtype_jigsaw');
        }

        $mform->addElement(
            'select',
            'gradingmode',
            get_string('gradingmode', 'qtype_jigsaw'),
            qtype_jigsaw::get_grading_mode_options()
        );
        $mform->addHelpButton('gradingmode', 'gradingmode', 'qtype_jigsaw');

        $mform->addElement('advcheckbox', 'checkpartial', get_string('checkpartial', 'qtype_jigsaw'));
        $mform->setDefault('checkpartial', $config->checkpartial ?? 0);
        $mform->addHelpButton('checkpartial', 'checkpartial', 'qtype_jigsaw');

        $this->add_combined_feedback_fields(true);
        $this->add_interactive_settings(true, true);
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_combined_feedback($question, true);
        $question = $this->data_preprocessing_hints($question, true, true);

        // A new question gets its shapes now, so the preview shows the pieces it will be saved with.
        if (empty($question->shapeseed)) {
            $question->shapeseed = qtype_jigsaw::make_shape_seed();
        }

        if (isset($question->snaptolerance)) {
            $question->snaptolerance = qtype_jigsaw::snap_tolerance_key($question->snaptolerance);
        }

        $draftitemid = file_get_submitted_draft_itemid('jigsawimage');
        file_prepare_draft_area(
            $draftitemid,
            $this->context->id,
            'qtype_jigsaw',
            qtype_jigsaw::FILEAREA_IMAGE,
            $question->id ?? null,
            qtype_jigsaw::image_file_options()
        );
        $question->jigsawimage = $draftitemid;
        return $question;
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $draftitemid = (int) ($data['jigsawimage'] ?? 0);
        if (!$draftitemid || !file_get_draft_area_info($draftitemid)['filecount']) {
            $errors['jigsawimage'] = get_string('errornoimage', 'qtype_jigsaw');
        }

        if (trim($data['imagealt'] ?? '') === '') {
            $errors['imagealt'] = get_string('required');
        }

        $sizes = qtype_jigsaw::get_size_options();
        $numrows = (int) ($data['numrows'] ?? 0);
        $numcols = (int) ($data['numcols'] ?? 0);
        $maxpieces = qtype_jigsaw::get_max_pieces();
        if (!isset($sizes[$numrows]) || !isset($sizes[$numcols])) {
            $errors['sizegroup'] = get_string('errorsize', 'qtype_jigsaw');
        } else if ($numrows * $numcols > $maxpieces) {
            $errors['sizegroup'] = get_string('errortoomanypieces', 'qtype_jigsaw', $maxpieces);
        }

        if (!array_key_exists((string) ($data['snaptolerance'] ?? ''), qtype_jigsaw::get_snap_tolerance_options())) {
            $errors['snaptolerance'] = get_string('required');
        }

        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'jigsaw';
    }
}
