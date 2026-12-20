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
 * Builds blueprint.json, which sets up the Moodle Playground demo.
 *
 * Run from the plugin folder, without Moodle: php tools/playground/build.php
 * The PHP that imports the example questions is kept in provision.php, so it
 * can be read and checked as PHP, and is copied into the blueprint.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
// phpcs:disable moodle.Files.RequireLogin.Missing

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$dir = __DIR__;
$provision = file_get_contents($dir . '/provision.php');
$marker = "// Blueprint code starts here.\n";
$code = substr($provision, strpos($provision, $marker) + strlen($marker));
$repo = 'https://github.com/marcusgreen';

$blueprint = [
    '$schema' => 'https://ateeducacion.github.io/moodle-playground/assets/blueprints/blueprint-schema.json',
    'preferredVersions' => ['php' => '8.3', 'moodle' => '5.0'],
    'landingPage' => '/mod/quiz/view.php?id=2',
    'constants' => ['ADMIN_USER' => 'admin', 'ADMIN_PASS' => 'test', 'ADMIN_EMAIL' => 'admin@example.com'],
    'steps' => [
        ['step' => 'installMoodle', 'options' => [
            'adminUser' => '{{ADMIN_USER}}',
            'adminPass' => '{{ADMIN_PASS}}',
            'adminEmail' => '{{ADMIN_EMAIL}}',
            'siteName' => 'Jigsaw Question Type Demo',
            'locale' => 'en',
            'timezone' => 'Europe/London',
        ]],
        ['step' => 'login', 'username' => '{{ADMIN_USER}}'],
        // The image editor first: the jigsaw question type needs it.
        ['step' => 'installMoodlePlugin', 'pluginType' => 'local', 'pluginName' => 'imageeditor',
            'url' => "$repo/moodle-local_imageeditor/archive/refs/heads/main.zip"],
        ['step' => 'installMoodlePlugin', 'pluginType' => 'qtype', 'pluginName' => 'jigsaw',
            'url' => "$repo/moodle-qtype_jigsaw/archive/refs/heads/main.zip"],
        ['step' => 'createCategory', 'name' => 'Demo courses'],
        ['step' => 'createCourse', 'fullname' => 'Jigsaw Demo Course', 'shortname' => 'JIGSAW01', 'category' => 'Demo courses',
            'summary' => 'A quiz of jigsaw questions to try as a student: drag, turn and snap the pieces into place.'],
        ['step' => 'createUser', 'username' => 'student', 'password' => 'test', 'email' => 'student@example.com',
            'firstname' => 'Demo', 'lastname' => 'Student'],
        ['step' => 'enrolUser', 'username' => '{{ADMIN_USER}}', 'course' => 'JIGSAW01', 'role' => 'editingteacher'],
        ['step' => 'enrolUser', 'username' => 'student', 'course' => 'JIGSAW01', 'role' => 'student'],
        ['step' => 'addModule', 'module' => 'qbank', 'course' => 'JIGSAW01', 'section' => 0,
            'name' => 'Jigsaw Question Bank', 'intro' => '<p>Question bank for the jigsaw demo.</p>',
            'type' => 'system', 'visible' => 0],
        ['step' => 'addModule', 'module' => 'quiz', 'course' => 'JIGSAW01', 'section' => 1, 'name' => 'Try a jigsaw',
            'intro' => '<p>Three jigsaw questions: drag the pieces onto the board, turn them if needed, and press Check. '
                . 'You can also use the keyboard: Tab to a puzzle, pick a piece up with Enter and move it with the arrow keys.</p>',
            'preferredbehaviour' => 'interactive', 'browsersecurity' => '-', 'password' => '', 'subnet' => '',
            'grade' => 3, 'questionsperpage' => 1, 'attempts' => 0, 'shuffleanswers' => 0,
            'reviewattempt' => 69904, 'reviewcorrectness' => 69904, 'reviewmaxmarks' => 69904, 'reviewmarks' => 69904,
            'reviewspecificfeedback' => 69904, 'reviewgeneralfeedback' => 69904, 'reviewrightanswer' => 69904,
            'reviewoverallfeedback' => 4368],
        ['step' => 'runPhpCode', 'code' => $code],
        // Visitors try the quiz as a student, not as the admin.
        ['step' => 'login', 'username' => 'student'],
        ['step' => 'setLandingPage', 'path' => '/mod/quiz/view.php?id=2'],
    ],
];

$out = dirname($dir, 2) . '/blueprint.json';
file_put_contents($out, json_encode($blueprint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
echo "Wrote $out\n";
