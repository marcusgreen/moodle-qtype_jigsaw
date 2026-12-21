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
 * Backup of jigsaw questions.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Provides the information to back up jigsaw questions.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_jigsaw_plugin extends backup_qtype_plugin {
    /**
     * Returns the qtype information to attach to the question element.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'jigsaw');

        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        // The fields are in table order, so the restore identity hash
        // matches the data from get_question_options().
        $options = new backup_nested_element('jigsaw', ['id'], [
            'numrows', 'numcols', 'piecestyle', 'allowrotation', 'snaptolerance',
            'showguide', 'shapeseed', 'gradingmode', 'checkpartial', 'imagealt',
            'correctfeedback', 'correctfeedbackformat',
            'partiallycorrectfeedback', 'partiallycorrectfeedbackformat',
            'incorrectfeedback', 'incorrectfeedbackformat',
            'shownumcorrect', 'confetti', 'confettitext',
        ]);
        $pluginwrapper->add_child($options);
        $options->set_source_table('question_jigsaw', ['questionid' => backup::VAR_PARENTID]);

        return $plugin;
    }

    /**
     * Returns the plugin's file areas, as filearea => mapping name.
     * The picture uses the question id as item id.
     *
     * @return array
     */
    public static function get_qtype_fileareas() {
        return [
            'jigsawimage' => 'question_created',
        ];
    }
}
