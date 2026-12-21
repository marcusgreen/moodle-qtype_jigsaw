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

        $this->definition_ai_image($mform);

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

        $this->definition_confetti($mform);

        $this->add_combined_feedback_fields(true);
        $this->add_interactive_settings(true, true);
    }

    /**
     * The confetti thrown when the puzzle is finished, with a preview. Only
     * offered when local_confetti, which throws it, is installed. Otherwise
     * the saved choice is kept, so it is not lost if local_confetti is
     * removed for a while.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_confetti($mform): void {
        if (!qtype_jigsaw::confetti_available()) {
            $mform->addElement('hidden', 'confetti', '');
            $mform->setType('confetti', PARAM_ALPHANUMEXT);
            $mform->addElement('hidden', 'confettitext', '');
            $mform->setType('confettitext', PARAM_TEXT);
            return;
        }
        $api = \local_confetti\api::class;

        $options = ['' => get_string('confettinone', 'qtype_jigsaw')] + $api::get_presets();
        $mform->addElement('select', 'confetti', get_string('confetti', 'qtype_jigsaw'), $options);
        $mform->addHelpButton('confetti', 'confetti', 'qtype_jigsaw');
        $mform->setDefault('confetti', '');

        $mform->addElement('text', 'confettitext', get_string('confettitext', 'qtype_jigsaw'), ['size' => 10]);
        $mform->setType('confettitext', PARAM_TEXT);
        $mform->addHelpButton('confettitext', 'confettitext', 'qtype_jigsaw');
        $mform->hideIf('confettitext', 'confetti', 'neq', 'text');

        $button = $api::get_preview_button('confetti', 'confettitext', 'id_confettipreview');
        $mform->addElement('static', 'confettipreview', '', $button);
        $mform->hideIf('confettipreview', 'confetti', 'eq', '');
    }

    /**
     * A row to generate the picture with AI, if the site allows it: what to
     * draw, and a button. ai_image.js does the generating, through the image
     * editor; nothing here is saved.
     *
     * The row is only there when the jigsaw setting is on and the image editor
     * can generate images here. When the jigsaw setting is on but the image
     * editor cannot, site admins are told why.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_ai_image($mform): void {
        global $PAGE, $USER;
        if (!get_config('qtype_jigsaw', 'aiimage')) {
            return;
        }
        $imageeditor = \local_imageeditor\imageeditor::class;
        $status = $imageeditor::get_ai_status($this->context);
        if (!$status->available) {
            if (is_siteadmin() && $status->reason) {
                if ($status->reason === $imageeditor::AI_SETTING_OFF) {
                    // Turned on here, but not in the image editor, which does the generating.
                    $url = new moodle_url('/admin/settings.php', ['section' => 'local_imageeditor']);
                    $link = html_writer::link($url, get_string('pluginname', 'local_imageeditor'));
                    $message = get_string('aieditoroff', 'qtype_jigsaw', $link);
                } else {
                    $url = new moodle_url('/admin/settings.php', ['section' => 'aiprovider']);
                    $link = html_writer::link($url, get_string('aiproviders', 'core_ai'));
                    $message = $status->message ?? get_string('aistatus_' . $status->reason, 'local_imageeditor', $link);
                }
                $message .= ' ' . get_string('aistatusadminonly', 'qtype_jigsaw');
                $label = get_string('aiimage', 'qtype_jigsaw');
                $mform->addElement('static', 'aiimagestatus', $label, html_writer::div($message, 'text-muted'));
            }
            return;
        }

        $group = [
            $mform->createElement('text', 'aiprompt', get_string('aiprompt', 'qtype_jigsaw'), [
                'size' => 40,
                'maxlength' => 1000,
                'placeholder' => get_string('aipromptplaceholder', 'qtype_jigsaw'),
                'aria-label' => get_string('aiprompt', 'qtype_jigsaw'),
            ]),
            $mform->createElement(
                'button',
                'aigenerate',
                get_string('aigenerate', 'qtype_jigsaw'),
                $status->disabled ? ['disabled' => 'disabled'] : []
            ),
        ];
        $mform->addGroup($group, 'aiimagegroup', get_string('aiimage', 'qtype_jigsaw'), ' ', false);
        $mform->setType('aiprompt', PARAM_TEXT);
        $mform->addHelpButton('aiimagegroup', 'aiimage', 'qtype_jigsaw');
        if ($status->disabled) {
            $mform->addElement('static', 'aiimagelimit', '', html_writer::div(format_string($status->disabled), 'text-danger'));
        }
        $backend = \local_imageeditor\ai\backend::get();
        if ($backend instanceof \local_imageeditor\ai\local_ai_manager) {
            // The data sharing notice and quota of local_ai_manager.
            $widgets = html_writer::div('', '', ['data-qtype-jigsaw' => 'aiinfobox']) .
                html_writer::div('', '', ['data-qtype-jigsaw' => 'aiquota']);
            $mform->addElement('static', 'aiimageinfo', '', $widgets);
            $infobox = [$imageeditor::COMPONENT, $USER->id, '[data-qtype-jigsaw="aiinfobox"]', ['imggen']];
            $PAGE->requires->js_call_amd('local_ai_manager/infobox', 'renderInfoBox', $infobox);
            $quota = ['[data-qtype-jigsaw="aiquota"]', ['imggen']];
            $PAGE->requires->js_call_amd('local_ai_manager/userquota', 'renderUserQuota', $quota);
        }
        $PAGE->requires->js_call_amd('qtype_jigsaw/ai_image', 'init', [
            $mform->getAttribute('id'),
            $this->context->id,
            $backend->get_name(),
            qtype_jigsaw::IMAGE_MAX_SIZE,
        ]);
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
