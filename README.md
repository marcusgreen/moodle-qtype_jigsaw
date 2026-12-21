# Jigsaw Moodle Question Type

[![Moodle Support](https://img.shields.io/badge/Moodle-%3E%3D%204.5-blue)](https://github.com/marcusgreen/moodle-qtype_jigsaw)

*by Marcus Green*

A Moodle question type where a picture is cut into jigsaw pieces and scattered. Students drag the pieces onto a board, and turn them the right way up if the question asks for it. A piece dropped near its place snaps into it. The mark depends on how many pieces end up in their own places.

![A jigsaw question being answered](docs/images/attempt.png)

User documentation, with screenshots: [docs/userdocs.md](docs/userdocs.md)

## Try in Moodle Playground

Click the badge to try the question type in [Moodle Playground](https://moodle-playground.com), a full Moodle site running in your browser with nothing to install. It opens a quiz, "Try a jigsaw", with the three [example questions](examples/jigsaw_examples.xml), logged in as a student. Nothing is saved: closing the tab removes the site.

<a href="https://moodle-playground.com/?blueprint-url=https://raw.githubusercontent.com/marcusgreen/moodle-qtype_jigsaw/refs/heads/main/blueprint.json" target="_blank" rel="noopener"><img src="https://raw.githubusercontent.com/ateeducacion/action-moodle-playground-pr-preview/refs/heads/main/assets/playground-preview-button.svg" alt="Preview in Moodle Playground" width="200"></a>

The demo logins are `student` / `test` and `admin` / `test`. The site is set up by [blueprint.json](blueprint.json).

> **Status:** alpha. Expect changes before a stable release.

## Requirements

- Moodle 4.5 or later.
- [`local_imageeditor`](https://github.com/marcusgreen/moodle-local_imageeditor) version 2026121700 or later, which provides the image editor in the question form.
- Optional: an AI provider that can generate images, to generate pictures with AI.
- Optional: [`local_confetti`](https://github.com/marcusgreen/moodle-local_confetti) version 2026122100 or later, to throw confetti when a puzzle is finished.

## Installation

Install `local_imageeditor` first. Then place the files in `question/type/jigsaw` and go to *Site administration > Notifications*.

## Features

### For teachers

- **One picture**, added with the image editor: upload or drop it, then crop, rotate or flip it. It is kept at up to 1200 pixels on its longest side.
- **Optionally, generate the picture with AI** from a description, if the site turns it on. It uses the image editor's AI support (the core AI subsystem or `local_ai_manager`).
- **2 to 8 rows and columns** of pieces, up to a site limit (36 pieces by default).
- **Jigsaw pieces** with tabs, or **square tiles**.
- **Rotation**: pieces can start turned round, so students must turn them the right way up. Quarter turns by default, or 15° steps with the site's free rotation setting.
- **Snap distance**: strict, normal or generous.
- **A guide on the board**: none, a faint copy of the picture, or the outline of the pieces.
- **A live preview** of the cut in the form, with a button for new tab shapes. The shapes stay the same each time the question is saved.
- **Partial credit** for each piece in place, or **all or nothing**.
- **Check unfinished puzzles**: choose whether Check in interactive mode marks a partly solved puzzle, so tries, hints and penalties are used, or waits until the puzzle is finished.
- **Confetti** when a student finishes the puzzle, in a style chosen for each question, if the optional [Confetti plugin](https://github.com/marcusgreen/moodle-local_confetti) (`local_confetti`) is installed.
- Combined feedback, hints that show how many pieces are in place and send the rest back to the trays, Moodle XML import and export, and backup and restore.

### For students

- Drag pieces with a mouse, finger or pen, or choose a piece and click where it goes.
- Turn pieces with a handle, with buttons, or by double-clicking or double-tapping.
- Everything works from the keyboard as well, with moves announced to screen readers.
- Pieces snap into place and stay where they were left, between pages and after saving.
- **Reset** puts the pieces back where they started.
- In review, each piece shows a tick or a cross.

### How the puzzle works

Only the original picture is stored. The server draws the puzzle as an SVG: each piece is the picture clipped by the outline of its piece. The outlines come from a seed saved with the question, so the same question always has the same pieces, in the attempt, in review and in the preview.

The response is one field per piece, `x,y,r`: where its top left is, as a fraction of the board, and how far it is turned in degrees. The starting positions are chosen when the attempt starts and saved with it. The server marks each piece from its position alone: it does not rely on the page saying a piece snapped.

## Site settings

*Site administration > Plugins > Question types > Jigsaw* has defaults for new questions (rows, columns, piece style, snap distance, rotation and checking unfinished puzzles), the most pieces a question may have, **Generate the picture with AI** (off by default; it also needs AI images turned on in the image editor settings) and **Free rotation**.

## Example questions

[`examples/jigsaw_examples.xml`](examples/jigsaw_examples.xml) has three questions with their pictures, in Moodle XML format: a 3 by 3 farm, a 4 by 4 farm with turning pieces and hints, and a number square of square tiles. Import it in the question bank. See [the user documentation](docs/userdocs.md#example-questions).

## Accessibility

The puzzle can be completed with the keyboard alone, and dragging is never the only way to place a piece. Pieces are labelled buttons whose numbers do not give away where they go, moves are announced in a live region, correctness in review is shown by shape as well as colour, and animation is turned off when the user prefers reduced motion.

## Privacy

The plugin stores no personal data of its own. Responses are stored by the question engine.

## Development

- JavaScript is in `amd/src`. Build it with `./build-amd.sh`, which runs grunt with a suitable Node version (edit the paths in the script for your setup).
- PHPUnit: `vendor/bin/phpunit --testsuite qtype_jigsaw_testsuite`
- Behat: `vendor/bin/behat --config <behat dataroot>/behatrun/behat/behat.yml --tags=@qtype_jigsaw`
- The Moodle Playground demo is set up by `blueprint.json`. Don't edit it by hand: change `tools/playground/build.php` (the steps) or `tools/playground/provision.php` (the PHP that imports the example questions), then run `php tools/playground/build.php`.
- The piece outlines are made by `classes/shapes.php`. The preview in the form gets them from the `qtype_jigsaw_get_preview` web service, so there is only one copy of that code.

## License

Licensed under the [GNU GPL v3 or later](https://www.gnu.org/licenses/gpl-3.0.html).
