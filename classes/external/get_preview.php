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
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_jigsaw;
use qtype_jigsaw\shapes;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/jigsaw/questiontype.php');

/**
 * The cut of a jigsaw, for the preview in the question form.
 *
 * Returns the picture in the user's draft area and the outlines of the pieces,
 * worked out by the same code as the question, so the preview shows exactly
 * the pieces students will get.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_preview extends external_api {
    /** Board size used when there is no picture yet. */
    const DEFAULT_SIZE = 600;

    /**
     * Parameters for execute().
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question being edited'),
            'draftitemid' => new external_value(PARAM_INT, 'Draft item id of the picture, 0 if none'),
            'numrows' => new external_value(PARAM_INT, 'Rows of pieces'),
            'numcols' => new external_value(PARAM_INT, 'Columns of pieces'),
            'piecestyle' => new external_value(PARAM_INT, 'Piece style'),
            'shapeseed' => new external_value(PARAM_INT, 'Seed for the tab shapes'),
        ]);
    }

    /**
     * Work out the preview.
     *
     * @param int $contextid
     * @param int $draftitemid
     * @param int $numrows
     * @param int $numcols
     * @param int $piecestyle
     * @param int $shapeseed
     * @return array see execute_returns().
     */
    public static function execute(
        int $contextid,
        int $draftitemid,
        int $numrows,
        int $numcols,
        int $piecestyle,
        int $shapeseed
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'draftitemid' => $draftitemid,
            'numrows' => $numrows,
            'numcols' => $numcols,
            'piecestyle' => $piecestyle,
            'shapeseed' => $shapeseed,
        ]);
        $context = \context::instance_by_id($params['contextid']);
        self::validate_context($context);
        $capabilities = ['moodle/question:add', 'moodle/question:editmine', 'moodle/question:editall'];
        if (!has_any_capability($capabilities, $context)) {
            throw new \required_capability_exception($context, 'moodle/question:add', 'nopermissions', '');
        }

        $result = ['imageurl' => '', 'width' => self::DEFAULT_SIZE, 'height' => self::DEFAULT_SIZE, 'paths' => [], 'error' => ''];

        // The picture, from the user's own draft area only.
        if ($params['draftitemid'] > 0) {
            $files = get_file_storage()->get_area_files(
                \context_user::instance($USER->id)->id,
                'user',
                'draft',
                $params['draftitemid'],
                'id',
                false
            );
            $file = reset($files);
            if ($file && ($info = $file->get_imageinfo())) {
                $result['imageurl'] = \moodle_url::make_draftfile_url(
                    $params['draftitemid'],
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false);
                $result['width'] = (float) $info['width'];
                $result['height'] = (float) $info['height'];
            }
        }

        $sizes = qtype_jigsaw::get_size_options();
        $maxpieces = qtype_jigsaw::get_max_pieces();
        if (!isset($sizes[$params['numrows']]) || !isset($sizes[$params['numcols']])) {
            $result['error'] = get_string('errorsize', 'qtype_jigsaw');
            return $result;
        }
        if ($params['numrows'] * $params['numcols'] > $maxpieces) {
            $result['error'] = get_string('errortoomanypieces', 'qtype_jigsaw', $maxpieces);
            return $result;
        }
        $style = array_key_exists($params['piecestyle'], qtype_jigsaw::get_piece_style_options())
            ? $params['piecestyle'] : \qtype_jigsaw_question::STYLE_CLASSIC;

        $shapes = new shapes(
            $params['numrows'],
            $params['numcols'],
            $result['width'],
            $result['height'],
            $params['shapeseed'],
            $style
        );
        for ($n = 0; $n < $params['numrows'] * $params['numcols']; $n++) {
            $result['paths'][] = ['d' => $shapes->get_path($n)];
        }
        return $result;
    }

    /**
     * Return value of execute().
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'imageurl' => new external_value(PARAM_URL, 'The picture, or empty if there is none'),
            'width' => new external_value(PARAM_FLOAT, 'Width of the board'),
            'height' => new external_value(PARAM_FLOAT, 'Height of the board'),
            'paths' => new external_multiple_structure(new external_single_structure([
                'd' => new external_value(PARAM_RAW, 'SVG path data for a piece'),
            ])),
            'error' => new external_value(PARAM_TEXT, 'Why there is no preview, if there is not'),
        ]);
    }
}
