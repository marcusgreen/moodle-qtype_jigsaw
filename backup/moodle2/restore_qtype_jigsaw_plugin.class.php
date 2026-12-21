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
 * Restore of jigsaw questions.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores jigsaw questions.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_jigsaw_plugin extends restore_qtype_plugin {
    /**
     * Returns the paths to be handled by the plugin at question level.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('jigsaw', $this->get_pathfor('/jigsaw')),
        ];
    }

    /**
     * Process the qtype/jigsaw element, the question options.
     *
     * @param array $data the options from the backup.
     */
    public function process_jigsaw($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;

        // Only add options when the restore creates the question.
        $oldquestionid = $this->get_old_parentid('question');
        if ($this->get_mappingid('question_created', $oldquestionid)) {
            $data->questionid = $this->get_new_parentid('question');
            // Backups from before confetti was set for each question have none.
            $data->confetti = $data->confetti ?? '';
            $data->confettitext = $data->confettitext ?? '';
            $newitemid = $DB->insert_record('question_jigsaw', $data);
            $this->set_mapping('question_jigsaw', $oldid, $newitemid);
        }
    }

    /**
     * Return the contents of this qtype to be processed by the links decoder.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content(
                'question_jigsaw',
                ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'],
                'question_jigsaw'
            ),
        ];
    }
}
