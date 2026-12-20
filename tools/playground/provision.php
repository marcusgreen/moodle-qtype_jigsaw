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
 * Sets up the Moodle Playground demo quiz: imports the example questions and
 * adds them to the quiz "Try a jigsaw" in the course JIGSAW01.
 *
 * Not run directly: build.php puts everything after the marker below into the
 * runPhpCode step of blueprint.json, where the playground runs it after the
 * course, question bank and quiz have been made.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
// phpcs:disable moodle.Files.RequireLogin.Missing

// Blueprint code starts here.
if (!defined('CLI_SCRIPT')) {
    define('CLI_SCRIPT', true);
}
require('/www/moodle/config.php');
require_once($CFG->dirroot . '/lib/questionlib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/mod/quiz/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
try {
    global $DB, $USER;
    $USER = get_admin();

    $course = $DB->get_record('course', ['shortname' => 'JIGSAW01'], '*', MUST_EXIST);
    $qbanks = $DB->get_records('qbank', ['course' => $course->id]);
    if (count($qbanks) !== 1) {
        throw new \RuntimeException('Expected one question bank in JIGSAW01, found ' . count($qbanks) . '.');
    }
    $qbankcm = get_coursemodule_from_instance('qbank', reset($qbanks)->id, $course->id, false, MUST_EXIST);
    $qbankcontext = context_module::instance($qbankcm->id);
    $category = question_get_default_category($qbankcontext->id, true);

    // The example questions, with their pictures, ship with the plugin.
    $names = ['Farm (3 x 3)', 'Farm (4 x 4, turning pieces)', 'Number square'];
    $existing = $DB->get_records_sql_menu(
        "SELECT q.name, q.id
           FROM {question} q
           JOIN {question_versions} qv ON qv.questionid = q.id
           JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
          WHERE qbe.questioncategoryid = ? AND q.qtype = 'jigsaw'",
        [$category->id]
    );
    if (count(array_intersect($names, array_keys($existing))) < count($names)) {
        $format = new qformat_xml();
        $format->setCategory($category);
        $format->setContexts([$qbankcontext]);
        $format->setCourse($course);
        $format->setFilename($CFG->dirroot . '/question/type/jigsaw/examples/jigsaw_examples.xml');
        $format->setRealfilename('jigsaw_examples.xml');
        $format->setMatchgrades('error');
        $format->setCatfromfile(false);
        $format->setContextfromfile(false);
        $format->setStoponerror(true);
        $format->set_display_progress(false);
        ob_start();
        try {
            $imported = $format->importpreprocess() && $format->importprocess() && $format->importpostprocess();
        } finally {
            ob_end_clean();
        }
        if (!$imported) {
            throw new \RuntimeException('The jigsaw example questions could not be imported.');
        }
        $existing = $DB->get_records_sql_menu(
            "SELECT q.name, q.id
               FROM {question} q
               JOIN {question_versions} qv ON qv.questionid = q.id
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              WHERE qbe.questioncategoryid = ? AND q.qtype = 'jigsaw'",
            [$category->id]
        );
    }

    $quiz = $DB->get_record('quiz', ['course' => $course->id, 'name' => 'Try a jigsaw'], '*', MUST_EXIST);
    $quizcm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
    $quiz->cmid = $quizcm->id;
    $quiz->cmidnumber = $quizcm->idnumber ?? '';
    if ((int) $quiz->cmid !== 2) {
        throw new \RuntimeException("The quiz must be course module 2 for the landing page, but is {$quiz->cmid}.");
    }

    // The addModule step does not make the first quiz section, which attempts need.
    if (!$DB->record_exists('quiz_sections', ['quizid' => $quiz->id])) {
        $DB->insert_record('quiz_sections', (object) ['quizid' => $quiz->id, 'firstslot' => 1, 'heading' => '',
            'shufflequestions' => 0]);
    }

    // One question per page, in order, each worth 1 mark.
    if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
        foreach ($names as $page => $name) {
            if (empty($existing[$name])) {
                throw new \RuntimeException("The example question '{$name}' is missing.");
            }
            quiz_add_quiz_question((int) $existing[$name], $quiz, $page + 1, 1);
        }
    }

    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    $quiz = $DB->get_record('quiz', ['id' => $quiz->id]);
    $quiz->cmid = $quizcm->id;
    $quiz->cmidnumber = $quizcm->idnumber ?? '';
    quiz_update_grades($quiz);

    echo "Provisioned quiz 'Try a jigsaw' with " . count($names) . " jigsaw questions at cmid={$quiz->cmid}.\n";
} catch (\Throwable $e) {
    fwrite(STDERR, 'Jigsaw quiz provisioning failed: ' . $e->getMessage() . "\n");
}
