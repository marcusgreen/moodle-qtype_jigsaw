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
 * Upgrade steps for the jigsaw question type.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the jigsaw question type.
 *
 * @param int $oldversion the version being upgraded from.
 * @return bool
 */
function xmldb_qtype_jigsaw_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026121709) {
        // Whether Check marks a puzzle that is not finished.
        $table = new xmldb_table('question_jigsaw');
        $field = new xmldb_field('checkpartial', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'gradingmode');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026121709, 'qtype', 'jigsaw');
    }

    if ($oldversion < 2026122100) {
        // Confetti for a finished puzzle. Existing questions have none, as before.
        $table = new xmldb_table('question_jigsaw');
        $field = new xmldb_field('confetti', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null, 'shownumcorrect');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('confettitext', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'confetti');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026122100, 'qtype', 'jigsaw');
    }

    if ($oldversion < 2026122101) {
        // Confetti comes from local_confetti now, so it has no site settings here.
        foreach (['confetti', 'confettipreset', 'confettitext'] as $name) {
            unset_config($name, 'qtype_jigsaw');
        }
        upgrade_plugin_savepoint(true, 2026122101, 'qtype', 'jigsaw');
    }

    return true;
}
