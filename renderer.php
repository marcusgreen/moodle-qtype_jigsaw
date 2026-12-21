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
 * Jigsaw question renderer class.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Generates the output for jigsaw questions.
 *
 * The puzzle is drawn on the server as one SVG: the board in the middle, the
 * trays either side and each piece clipped from the picture by its outline.
 * Pieces are drawn where the response puts them, or where they started.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_jigsaw_renderer extends qtype_with_combined_feedback_renderer {
    /** Board size used when the picture is missing. */
    const DEFAULT_BOARD_SIZE = 600;

    /**
     * Seconds after grading during which the response counts as just marked,
     * so confetti is thrown. Reviewing later is quiet.
     */
    const JUST_MARKED_WINDOW = 30;


    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_jigsaw_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $picture = $this->get_picture($qa);

        $width = $picture->width ?? self::DEFAULT_BOARD_SIZE;
        $height = $picture->height ?? self::DEFAULT_BOARD_SIZE;
        $shapes = new \qtype_jigsaw\shapes(
            (int) $question->numrows,
            (int) $question->numcols,
            $width,
            $height,
            (int) $question->shapeseed,
            (int) $question->piecestyle
        );

        $idprefix = $qa->get_outer_question_div_unique_id() . '-jigsaw';
        $showcorrectness = $options->readonly && $options->correctness;
        $markradius = min($width / $question->numcols, $height / $question->numrows) * 0.15;

        $labels = $question->get_piece_labels();
        $pieces = [];
        for ($n = 0; $n < $question->get_num_pieces(); $n++) {
            $position = $this->get_piece_position($question, $response, $n);
            [$correctx, $correcty] = $question->get_correct_position($n);
            $piece = [
                'n' => $n,
                'number' => $labels[$n],
                'label' => get_string('piecelabel', 'qtype_jigsaw', $labels[$n]),
                'path' => $shapes->get_path($n),
                'clipid' => $idprefix . '-clip-' . $n,
                'translate' => self::format_number(($position[0] - $correctx) * $width) . ' ' .
                    self::format_number(($position[1] - $correcty) * $height),
                'rotate' => self::format_number($position[2]),
                'centrex' => self::format_number(($correctx + 0.5 / $question->numcols) * $width),
                'centrey' => self::format_number(($correcty + 0.5 / $question->numrows) * $height),
                'fieldname' => $qa->get_qt_field_name($question->field($n)),
                'tabindex' => $labels[$n] === 1 ? 0 : -1,
                'value' => $question->format_piece($position),
            ];
            if ($showcorrectness) {
                $correct = $question->is_piece_correct($n, $response);
                $piece['correct'] = $correct;
                $piece['incorrect'] = !$correct;
                $piece['marklabel'] = get_string($correct ? 'piececorrect' : 'pieceincorrect', 'qtype_jigsaw', $labels[$n]);
            }
            $pieces[] = $piece;
        }

        // The trays either side of the board, with room for tabs all round.
        $overhang = $shapes->get_overhang();
        $traywidth = (qtype_jigsaw_question::TRAY_GAP + qtype_jigsaw_question::TRAY_WIDTH) * $width;
        $viewbox = [-$traywidth - $overhang, -$overhang, $width + 2 * ($traywidth + $overhang), $height + 2 * $overhang];

        $summary = '';
        if ($showcorrectness) {
            $summary = $question->summarise_response($response) ?? '';
        }

        $traysize = qtype_jigsaw_question::TRAY_GAP + qtype_jigsaw_question::TRAY_WIDTH;
        $canmove = !$options->readonly;
        $context = [
            'id' => $idprefix,
            'canmove' => $canmove,
            'canturn' => $canmove && $question->allowrotation,
            'numrows' => (int) $question->numrows,
            'numcols' => (int) $question->numcols,
            'snaptolerance' => (float) $question->snaptolerance,
            'allowrotation' => $question->allowrotation ? 1 : 0,
            'rotationstep' => get_config('qtype_jigsaw', 'freerotation') ? qtype_jigsaw_question::FREE_ROTATION_STEP : 90,
            'minx' => -$traysize,
            'maxx' => 1 + $traysize,
            'scatter' => implode(';', array_map([$question, 'format_piece'], $question->scatter)),
            'questiontext' => $question->format_questiontext($qa),
            'readonly' => $options->readonly,
            'viewbox' => implode(' ', array_map([self::class, 'format_number'], $viewbox)),
            'aspectratio' => self::format_number($viewbox[2]) . ' / ' . self::format_number($viewbox[3]),
            'width' => self::format_number($width),
            'height' => self::format_number($height),
            'imageurl' => $picture ? $picture->url->out(false) : '',
            'imagealt' => $question->imagealt,
            'guidefaint' => $question->showguide == qtype_jigsaw_question::GUIDE_FAINT,
            'guidegrid' => $question->showguide == qtype_jigsaw_question::GUIDE_GRID,
            'markradius' => self::format_number($markradius),
            'markscale' => self::format_number($markradius * 0.6),
            'pieces' => $pieces,
            'summary' => $summary,
            'nopicture' => !$picture,
        ];
        $output = $this->render_from_template('qtype_jigsaw/question', $context);
        if ($canmove) {
            $this->page->requires->js_call_amd('qtype_jigsaw/jigsaw', 'init', [$idprefix]);
        }

        if ($qa->get_state() == question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error($response), 'validationerror');
        }
        $this->throw_confetti($qa, $options);
        return $output;
    }

    /**
     * Throw confetti for a finished puzzle, straight after it is marked, if
     * the question has it turned on and local_confetti is installed.
     * Reviewing the attempt later is quiet.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     */
    protected function throw_confetti(question_attempt $qa, question_display_options $options): void {
        $question = $qa->get_question();
        if (
            $question->confetti === ''
            || !qtype_jigsaw::confetti_available()
            || !$options->correctness
            || $qa->get_state() !== question_state::$gradedright
            || $qa->get_last_step()->get_timecreated() < time() - self::JUST_MARKED_WINDOW
        ) {
            return;
        }
        \local_confetti\api::throw_confetti($question->confetti, $question->confettitext, $this->page);
    }

    /**
     * Where to draw a piece: where the response puts it, else where it started.
     *
     * @param qtype_jigsaw_question $question
     * @param array $response
     * @param int $n the piece number.
     * @return array [x, y, r].
     */
    protected function get_piece_position(qtype_jigsaw_question $question, array $response, int $n): array {
        $position = $question->parse_piece($response[$question->field($n)] ?? null);
        if ($position !== null) {
            return $position;
        }
        if (isset($question->scatter[$n])) {
            return $question->scatter[$n];
        }
        // No saved scatter (an attempt started before the question had one): the left tray.
        return [-qtype_jigsaw_question::TRAY_GAP - 1 / $question->numcols, 0, 0];
    }

    /**
     * The picture's URL and size.
     *
     * @param question_attempt $qa
     * @return stdClass|null url, width and height, or null if there is no picture.
     */
    protected function get_picture(question_attempt $qa): ?stdClass {
        $question = $qa->get_question();
        $files = get_file_storage()->get_area_files(
            $question->contextid,
            'qtype_jigsaw',
            qtype_jigsaw::FILEAREA_IMAGE,
            $question->id,
            'id',
            false
        );
        $file = reset($files);
        if (!$file) {
            return null;
        }
        $info = $file->get_imageinfo();
        return (object) [
            'url' => moodle_url::make_pluginfile_url(
                $question->contextid,
                'qtype_jigsaw',
                qtype_jigsaw::FILEAREA_IMAGE,
                $qa->get_usage_id() . '/' . $qa->get_slot() . '/' . $question->id,
                $file->get_filepath(),
                $file->get_filename()
            ),
            'width' => $info ? (float) $info['width'] : self::DEFAULT_BOARD_SIZE,
            'height' => $info ? (float) $info['height'] : self::DEFAULT_BOARD_SIZE,
        ];
    }

    /**
     * A number for SVG attributes, to 2 decimal places.
     *
     * @param float $number
     * @return string
     */
    protected static function format_number(float $number): string {
        return (string) round($number, 2);
    }

    #[\Override]
    protected function num_parts_correct(question_attempt $qa) {
        [$right] = $qa->get_question()->get_num_parts_right($qa->get_last_qt_data());
        return get_string('numpartscorrect', 'qtype_jigsaw', $right);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        return $this->combined_feedback($qa);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        $picture = $this->get_picture($qa);
        if (!$picture) {
            return '';
        }
        $image = html_writer::empty_tag('img', [
            'src' => $picture->url,
            'alt' => $qa->get_question()->imagealt,
            'class' => 'jigsaw-correct-image img-fluid',
        ]);
        return html_writer::div(get_string('correctanswer', 'qtype_jigsaw'), 'jigsaw-correct-label') . $image;
    }
}
