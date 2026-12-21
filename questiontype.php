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
 * Question type class for the jigsaw question type.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/jigsaw/question.php');

/**
 * The jigsaw question type.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_jigsaw extends question_type {
    /** File area holding the picture that is cut into pieces (itemid is the question id). */
    const FILEAREA_IMAGE = 'jigsawimage';

    /** Longest side, in pixels, the picture is saved at. */
    const IMAGE_MAX_SIZE = 1200;

    /** Fewest rows or columns of pieces. */
    const MIN_SIZE = 2;

    /** Most rows or columns of pieces. */
    const MAX_SIZE = 8;

    /** Default for the most pieces a question may have (rows x columns). */
    const DEFAULT_MAX_PIECES = 36;

    /** Default snap tolerance, as a fraction of the piece size. */
    const DEFAULT_SNAP_TOLERANCE = '0.2';

    #[\Override]
    public function extra_question_fields() {
        return [
            'question_jigsaw',
            'numrows',
            'numcols',
            'piecestyle',
            'allowrotation',
            'snaptolerance',
            'showguide',
            'shapeseed',
            'gradingmode',
            'checkpartial',
            'imagealt',
            'confetti',
            'confettitext',
        ];
    }

    /**
     * Whether confetti can be thrown: local_confetti, which throws it, is installed.
     *
     * @return bool
     */
    public static function confetti_available(): bool {
        return class_exists(\local_confetti\api::class);
    }

    /**
     * The choices for the number of rows or columns.
     *
     * @return array number => number.
     */
    public static function get_size_options(): array {
        $range = range(self::MIN_SIZE, self::MAX_SIZE);
        return array_combine($range, $range);
    }

    /**
     * The most pieces a question may have, from the site settings.
     *
     * @return int
     */
    public static function get_max_pieces(): int {
        $max = (int) get_config('qtype_jigsaw', 'maxpieces');
        return $max > 0 ? $max : self::DEFAULT_MAX_PIECES;
    }

    /**
     * The choices for the piece style.
     *
     * @return array style => name.
     */
    public static function get_piece_style_options(): array {
        return [
            qtype_jigsaw_question::STYLE_CLASSIC => get_string('piecestyleclassic', 'qtype_jigsaw'),
            qtype_jigsaw_question::STYLE_SQUARE => get_string('piecestylesquare', 'qtype_jigsaw'),
        ];
    }

    /**
     * The choices for the snap tolerance, keyed as by snap_tolerance_key().
     *
     * @return array tolerance => name.
     */
    public static function get_snap_tolerance_options(): array {
        return [
            '0.1' => get_string('snapstrict', 'qtype_jigsaw'),
            '0.2' => get_string('snapnormal', 'qtype_jigsaw'),
            '0.3' => get_string('snapgenerous', 'qtype_jigsaw'),
        ];
    }

    /**
     * The key in get_snap_tolerance_options() for a stored tolerance, such as "0.2000000".
     *
     * @param mixed $tolerance
     * @return string
     */
    public static function snap_tolerance_key($tolerance): string {
        return (string) round((float) $tolerance, 2);
    }

    /**
     * The choices for the guide shown on the board.
     *
     * @return array guide => name.
     */
    public static function get_guide_options(): array {
        return [
            qtype_jigsaw_question::GUIDE_NONE => get_string('guidenone', 'qtype_jigsaw'),
            qtype_jigsaw_question::GUIDE_FAINT => get_string('guidefaint', 'qtype_jigsaw'),
            qtype_jigsaw_question::GUIDE_GRID => get_string('guidegrid', 'qtype_jigsaw'),
        ];
    }

    /**
     * The choices for the grading mode.
     *
     * @return array mode => name.
     */
    public static function get_grading_mode_options(): array {
        return [
            qtype_jigsaw_question::GRADING_PARTIAL => get_string('gradingpartial', 'qtype_jigsaw'),
            qtype_jigsaw_question::GRADING_ALL_OR_NOTHING => get_string('gradingallornothing', 'qtype_jigsaw'),
        ];
    }

    /**
     * Options for the draft area of the picture.
     *
     * @return array
     */
    public static function image_file_options(): array {
        return ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 1, 'accepted_types' => ['web_image']];
    }

    /**
     * A new seed for the tab shapes of the pieces.
     *
     * @return int
     */
    public static function make_shape_seed(): int {
        return random_int(1, 2147483647);
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        get_file_storage()->move_area_files_to_new_context(
            $oldcontextid,
            $newcontextid,
            'qtype_jigsaw',
            self::FILEAREA_IMAGE,
            $questionid
        );
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        get_file_storage()->delete_area_files($contextid, 'qtype_jigsaw', self::FILEAREA_IMAGE, $questionid);
        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    #[\Override]
    protected function make_hint($hint) {
        return question_hint_with_parts::load_from_record($hint);
    }

    #[\Override]
    public function save_question_options($formdata) {
        global $DB;

        // Keep the piece shapes unless asked for new ones, so saving does not
        // change a puzzle students have already seen.
        if (empty($formdata->shapeseed) || !empty($formdata->newshapes)) {
            $formdata->shapeseed = self::make_shape_seed();
        }
        if (isset($formdata->snaptolerance)) {
            $formdata->snaptolerance = (float) $formdata->snaptolerance;
        }
        $formdata->allowrotation = empty($formdata->allowrotation) ? 0 : 1;
        $formdata->checkpartial = empty($formdata->checkpartial) ? 0 : 1;
        // Questions made without the form, for example by a generator, have no confetti.
        $formdata->confetti = clean_param($formdata->confetti ?? '', PARAM_ALPHANUMEXT);
        $formdata->confettitext = core_text::substr(trim($formdata->confettitext ?? ''), 0, 255);
        if (self::confetti_available() && !\local_confetti\api::is_preset($formdata->confetti)) {
            $formdata->confetti = '';
        }

        parent::save_question_options($formdata);

        $options = $DB->get_record('question_jigsaw', ['questionid' => $formdata->id], '*', MUST_EXIST);
        $options = $this->save_combined_feedback_helper($options, $formdata, $formdata->context, true);
        $DB->update_record('question_jigsaw', $options);

        $this->save_hints($formdata, true);

        if (isset($formdata->jigsawimage)) {
            file_save_draft_area_files(
                $formdata->jigsawimage,
                $formdata->context->id,
                'qtype_jigsaw',
                self::FILEAREA_IMAGE,
                $formdata->id,
                self::image_file_options()
            );
        }
    }

    #[\Override]
    public function get_question_options($question) {
        global $DB;
        // All the fields, including the combined feedback.
        $question->options = $DB->get_record('question_jigsaw', ['questionid' => $question->id], '*', MUST_EXIST);
        return parent::get_question_options($question);
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $question->allowrotation = (bool) $question->allowrotation;
        $question->checkpartial = (bool) $question->checkpartial;
        $question->snaptolerance = (float) $question->snaptolerance;
        $this->initialise_combined_feedback($question, $questiondata, true);
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    /**
     * For response analysis, each piece is a part that is either in place or not.
     *
     * @param stdClass $questiondata
     * @return array piece number => [class => question_possible_response].
     */
    #[\Override]
    public function get_possible_responses($questiondata) {
        $responses = [];
        $count = (int) $questiondata->options->numrows * (int) $questiondata->options->numcols;
        for ($n = 0; $n < $count; $n++) {
            $responses[$n] = [
                1 => new question_possible_response(get_string('correct', 'question'), 1),
                0 => new question_possible_response(get_string('incorrect', 'question'), 0),
                null => question_possible_response::no_response(),
            ];
        }
        return $responses;
    }

    /**
     * Import a jigsaw question from Moodle XML.
     *
     * Returns the same data as the edit form, with the picture in a draft
     * area, so save_question_options() saves it.
     *
     * @param array $data the question XML, as parsed by xmlize().
     * @param stdClass $question not used.
     * @param qformat_xml $format the importer.
     * @param mixed $extra not used.
     * @return stdClass|false the question data, or false if this is not a jigsaw question.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (!isset($data['@']['type']) || $data['@']['type'] != $this->name()) {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = $this->name();

        $defaults = [
            'numrows' => 3,
            'numcols' => 3,
            'piecestyle' => qtype_jigsaw_question::STYLE_CLASSIC,
            'allowrotation' => 0,
            'snaptolerance' => self::DEFAULT_SNAP_TOLERANCE,
            'showguide' => qtype_jigsaw_question::GUIDE_NONE,
            'shapeseed' => 0,
            'gradingmode' => qtype_jigsaw_question::GRADING_PARTIAL,
            'checkpartial' => 0,
        ];
        foreach ($defaults as $field => $default) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], $default);
        }
        $question->imagealt = $format->getpath($data, ['#', 'imagealt', 0, '#', 'text', 0, '#'], '', true);
        // Files from before jigsaws had confetti get none, as they had then.
        $question->confetti = $format->getpath($data, ['#', 'confetti', 0, '#'], '');
        $question->confettitext = $format->getpath($data, ['#', 'confettitext', 0, '#'], '', true);

        $filexml = $format->getpath($data, ['#', 'jigsawimage', 0, '#', 'file'], []);
        if ($filexml) {
            $question->jigsawimage = $format->import_files_as_draft($filexml);
        }

        $format->import_combined_feedback($question, $data, true);
        $format->import_hints($question, $data, true, false, $format->get_format($question->questiontextformat));

        return $question;
    }

    /**
     * Export a jigsaw question to Moodle XML, including its picture.
     *
     * @param stdClass $question the question data.
     * @param qformat_xml $format the exporter.
     * @param mixed $extra not used.
     * @return string the XML for the question type specific part.
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $options = $question->options;
        $output = '';
        $fields = ['numrows', 'numcols', 'piecestyle', 'allowrotation', 'snaptolerance', 'showguide', 'shapeseed', 'gradingmode',
            'checkpartial', 'confetti', 'confettitext'];
        foreach ($fields as $field) {
            $output .= "    <{$field}>" . s($options->$field) . "</{$field}>\n";
        }
        $output .= "    <imagealt>\n" . $format->writetext($options->imagealt ?? '', 3) . "    </imagealt>\n";

        $files = get_file_storage()->get_area_files($question->contextid, 'qtype_jigsaw', self::FILEAREA_IMAGE, $question->id);
        if ($image = $format->write_files($files)) {
            $output .= "    <jigsawimage>\n      {$image}    </jigsawimage>\n";
        }

        $output .= $format->write_combined_feedback($options, $question->id, $question->contextid);
        return $output;
    }
}
