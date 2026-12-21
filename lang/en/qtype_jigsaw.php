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
 * Strings for component 'qtype_jigsaw', language 'en'.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aieditoroff'] = 'Generating the picture with AI is not shown because generating images is turned off in the {$a} settings.';
$string['aigenerate'] = 'Generate';
$string['aigenerated'] = 'Picture generated. Check it, and crop or edit it in the image editor if you need to.';
$string['aigeneratefailed'] = 'The picture could not be generated. Try again, or change the description.';
$string['aigenerating'] = 'Generating…';
$string['aiimage'] = 'Generate the picture with AI';
$string['aiimage_desc'] = 'Let teachers generate the picture for a jigsaw question with AI, from a description. Generating images must also be turned on, and an AI system chosen, in the {$a} settings.';
$string['aiimage_help'] = 'Describe the picture you want, then press Generate. It replaces any picture already in the image editor, and you can crop, rotate or undo it there like an uploaded picture. If the description of the picture is empty, your description is put there, so check it. Pictures are made by the site\'s AI provider, so check them before you use them.';
$string['aiprompt'] = 'Describe the picture';
$string['aipromptplaceholder'] = 'For example: a farm with a red barn, an apple tree and a sunny sky';
$string['aipromptrequired'] = 'Describe the picture you want first.';
$string['aistatusadminonly'] = 'Only site administrators see this.';
$string['allowfreerotation'] = 'Rotate pieces';
$string['allowfreerotation_help'] = 'Pieces start turned at any angle, and students must turn them the right way up. A piece counts as the right way up when it is within 15° of upright.';
$string['allowrotation'] = 'Rotate pieces';
$string['allowrotation_help'] = 'Pieces start turned by a quarter, half or three-quarter turn, and students must turn them the right way up.';
$string['allowrotation_setting'] = 'Default for new questions: whether pieces start turned and must be turned the right way up.';
$string['announcecancelled'] = 'Piece {$a->piece} put back. {$a->place}.';
$string['announcedropped'] = 'Piece {$a->piece} dropped. {$a->place}.';
$string['announceinplace'] = 'Piece {$a->piece} is in place, in row {$a->row}, column {$a->col}. {$a->placed} of {$a->total} pieces in place.';
$string['announcepickedup'] = 'Piece {$a->piece} picked up. {$a->place}.';
$string['announcereset'] = 'All the pieces are back where they started.';
$string['announceturned'] = 'Turned to {$a->degrees} degrees.';
$string['boardlabel'] = 'Jigsaw puzzle';
$string['changeshapes'] = 'Change the shapes';
$string['checkpartial'] = 'Check unfinished puzzles';
$string['checkpartial_help'] = 'Without this, Check does nothing until every piece is in its correct place: it only says how many pieces are still out of place, and does not use a try. So in interactive mode the penalty and hints are never used, and a finished puzzle always gets full marks.

With this, Check marks the puzzle as it is, as soon as any piece has moved. Each Check uses a try, the hints are shown, and the penalty applies to later tries.';
$string['checkpartial_setting'] = 'Default for new questions: whether Check marks a puzzle that is not finished, so that tries, hints and penalties are used.';
$string['confetti'] = 'Throw confetti';
$string['confetti_help'] = 'Confetti to throw when a student finishes this puzzle with every piece in place. It is thrown once, straight after the puzzle is marked, and not for students whose device asks for reduced motion. Fireworks and School pride last 15 seconds. This needs the Confetti plugin (local_confetti).';
$string['confettinone'] = 'No confetti';
$string['confettitext'] = 'Confetti text';
$string['confettitext_help'] = 'The text or emoji to throw, for example ⭐ or Well done! If it is empty, ordinary confetti is thrown.';
$string['correctanswer'] = 'The completed picture:';
$string['errornoimage'] = 'Add a picture to cut into pieces.';
$string['errorsize'] = 'Choose the number of rows and columns.';
$string['errortoomanypieces'] = 'A puzzle can have at most {$a} pieces. Choose fewer rows or columns.';
$string['freerotation'] = 'Free rotation';
$string['freerotation_desc'] = 'If ticked, questions that rotate pieces turn them to any angle, instead of in quarter turns.';
$string['gradingallornothing'] = 'All or nothing';
$string['gradingmode'] = 'Grading';
$string['gradingmode_help'] = 'Partial credit gives a share of the mark for each piece in its correct place. All or nothing gives the mark only when every piece is in its correct place.';
$string['gradingpartial'] = 'Partial credit';
$string['guidefaint'] = 'Faint picture';
$string['guidegrid'] = 'Outline of the pieces';
$string['guidenone'] = 'None';
$string['imagealt'] = 'Description of the picture';
$string['imagealt_help'] = 'Describe the finished picture for students who use a screen reader. It is also shown with the correct answer.';
$string['imageheader'] = 'Picture';
$string['jigsawimage'] = 'Picture';
$string['jigsawimage_help'] = 'The picture that is cut into pieces. Upload or drop an image, then crop, rotate or flip it if needed. It is saved at up to 1200 pixels on its longest side.';
$string['keyboardhelp'] = 'Use the arrow keys to choose a piece. Press Enter or Space to pick it up, the arrow keys to move it a cell at a time, or a little at a time with Shift, and Enter or Space to drop it. Escape puts it back where it was.';
$string['keyboardhelprotate'] = 'Use the arrow keys to choose a piece. Press Enter or Space to pick it up, the arrow keys to move it a cell at a time, or a little at a time with Shift, R to turn it, or Shift and R to turn it the other way, and Enter or Space to drop it. Escape puts it back where it was.';
$string['maxpieces'] = 'Most pieces';
$string['maxpieces_setting'] = 'The most pieces (rows × columns) a jigsaw question may have.';
$string['newshapes'] = 'New piece shapes';
$string['newshapes_help'] = 'Tick to cut the picture into differently shaped pieces when you save. Leave it unticked to keep the current shapes.';
$string['nopicture'] = 'The picture for this question is missing.';
$string['numcols'] = 'Columns';
$string['numcols_setting'] = 'Default number of columns of pieces for new questions.';
$string['numpartscorrect'] = 'You have placed {$a} pieces correctly.';
$string['numrows'] = 'Rows';
$string['numrows_setting'] = 'Default number of rows of pieces for new questions.';
$string['piececorrect'] = 'Piece {$a}: in the correct place';
$string['pieceincorrect'] = 'Piece {$a}: not in the correct place';
$string['piecelabel'] = 'Piece {$a}';
$string['piecestyle'] = 'Piece style';
$string['piecestyle_setting'] = 'Default piece style for new questions.';
$string['piecestyleclassic'] = 'Jigsaw pieces';
$string['piecestylesquare'] = 'Square tiles';
$string['placecell'] = 'Row {$a->row}, column {$a->col}';
$string['placehelp'] = 'Drag the pieces onto the board, or choose a piece and then click where it goes.';
$string['placeoffboard'] = 'Off the board';
$string['pleasecomplete'] = 'Put every piece in its correct place. {$a->wrong} of {$a->total} pieces are not in place yet.';
$string['pleasemove'] = 'Move at least one piece before checking.';
$string['pluginname'] = 'Jigsaw';
$string['pluginname_help'] = 'Students put a picture back together by dragging its jigsaw pieces into place on a board, and turning them if needed.';
$string['pluginname_link'] = 'question/type/jigsaw';
$string['pluginnameadding'] = 'Adding a jigsaw question';
$string['pluginnameediting'] = 'Editing a jigsaw question';
$string['pluginnamesummary'] = 'A picture is cut into jigsaw pieces and scattered. Students drag, and optionally rotate, the pieces into the right places on a board. A piece snaps into place when it is dropped near its correct position.';
$string['preview'] = 'Preview';
$string['preview_help'] = 'How the picture will be cut. Change the rows, columns or piece style to see a different cut, or use Change the shapes for new tabs on the pieces.';
$string['previewlabel'] = 'The picture cut into {$a} pieces';
$string['previewnojs'] = 'The preview needs JavaScript.';
$string['previewnopicture'] = 'Add a picture to see how it will be cut.';
$string['privacy:metadata'] = 'The jigsaw question type does not store any personal data.';
$string['puzzleheader'] = 'Puzzle';
$string['puzzlesize'] = 'Pieces';
$string['puzzlesize_help'] = 'The number of rows and columns the picture is cut into. A puzzle can have at most {$a} pieces.';
$string['reset'] = 'Reset';
$string['rotatehandle'] = 'Drag round to turn the piece';
$string['rowsbycols'] = 'rows by';
$string['showguide'] = 'Guide on the board';
$string['showguide_help'] = 'What the board shows to help students: nothing, a faint copy of the picture, or the outline of where the pieces go.';
$string['snapgenerous'] = 'Generous';
$string['snapnormal'] = 'Normal';
$string['snapstrict'] = 'Strict';
$string['snaptolerance'] = 'Snap distance';
$string['snaptolerance_help'] = 'How near its correct place a piece must be dropped to snap into place and count as correct. Strict is a tenth of a piece, Normal a fifth, Generous almost a third.';
$string['snaptolerance_setting'] = 'Default snap distance for new questions.';
$string['summarise'] = '{$a->right} of {$a->total} pieces placed correctly';
$string['turnhelp'] = 'To turn a piece, choose it and use the turn buttons or drag the round handle above it, or double-click or double-tap it.';
$string['turnleft'] = 'Turn left';
$string['turnright'] = 'Turn right';
