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
 * Admin settings for the jigsaw question type: defaults for new questions.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($ADMIN->fulltree) {
    require_once($CFG->dirroot . '/question/type/jigsaw/questiontype.php');

    $sizes = qtype_jigsaw::get_size_options();
    $settings->add(new admin_setting_configselect(
        'qtype_jigsaw/numrows',
        new lang_string('numrows', 'qtype_jigsaw'),
        new lang_string('numrows_setting', 'qtype_jigsaw'),
        3,
        $sizes
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_jigsaw/numcols',
        new lang_string('numcols', 'qtype_jigsaw'),
        new lang_string('numcols_setting', 'qtype_jigsaw'),
        3,
        $sizes
    ));

    $maxpieces = [];
    foreach ([4, 9, 16, 25, 36, 49, 64] as $count) {
        $maxpieces[$count] = $count;
    }
    $settings->add(new admin_setting_configselect(
        'qtype_jigsaw/maxpieces',
        new lang_string('maxpieces', 'qtype_jigsaw'),
        new lang_string('maxpieces_setting', 'qtype_jigsaw'),
        qtype_jigsaw::DEFAULT_MAX_PIECES,
        $maxpieces
    ));

    $settings->add(new admin_setting_configselect(
        'qtype_jigsaw/piecestyle',
        new lang_string('piecestyle', 'qtype_jigsaw'),
        new lang_string('piecestyle_setting', 'qtype_jigsaw'),
        qtype_jigsaw_question::STYLE_CLASSIC,
        qtype_jigsaw::get_piece_style_options()
    ));

    $settings->add(new admin_setting_configselect(
        'qtype_jigsaw/snaptolerance',
        new lang_string('snaptolerance', 'qtype_jigsaw'),
        new lang_string('snaptolerance_setting', 'qtype_jigsaw'),
        qtype_jigsaw::DEFAULT_SNAP_TOLERANCE,
        qtype_jigsaw::get_snap_tolerance_options()
    ));

    $settings->add(new admin_setting_configcheckbox(
        'qtype_jigsaw/allowrotation',
        new lang_string('allowrotation', 'qtype_jigsaw'),
        new lang_string('allowrotation_setting', 'qtype_jigsaw'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'qtype_jigsaw/checkpartial',
        new lang_string('checkpartial', 'qtype_jigsaw'),
        new lang_string('checkpartial_setting', 'qtype_jigsaw'),
        0
    ));

    // Generating the picture with AI also needs the image editor to allow it.
    $editorsettings = html_writer::link(
        new moodle_url('/admin/settings.php', ['section' => 'local_imageeditor']),
        get_string('pluginname', 'local_imageeditor')
    );
    $settings->add(new admin_setting_configcheckbox(
        'qtype_jigsaw/aiimage',
        new lang_string('aiimage', 'qtype_jigsaw'),
        new lang_string('aiimage_desc', 'qtype_jigsaw', $editorsettings),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'qtype_jigsaw/freerotation',
        new lang_string('freerotation', 'qtype_jigsaw'),
        new lang_string('freerotation_desc', 'qtype_jigsaw'),
        0
    ));
}
