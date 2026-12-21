# Changelog

## 0.1 (in development)

- Question form with the picture (from `local_imageeditor`, saved at up to 1200 pixels), its description, rows and columns, piece style, rotation, snap distance, guide, grading, combined feedback and hints. Site defaults and a limit on the number of pieces.
- Optional AI generation of the picture from a description, through the image editor, turned on in the site settings.
- Live preview of the cut in the form, from the same code as the question, with a button for new tab shapes.
- Puzzle drawn by the server as SVG, with jigsaw pieces or square tiles cut from a seed saved with the question.
- Drag, snap and turn pieces with a mouse, finger or pen; a rotate handle; double-click or double-tap to turn; choose a piece and click a square to place it; Reset.
- Keyboard use with announcements for screen readers. Piece numbers do not give away where pieces go.
- Brief animation of snapping and turning, left out when the user prefers reduced motion.
- Grading checked on the server: partial credit or all or nothing, with countback across tries. Optionally, Check marks unfinished puzzles so tries, hints and penalties are used.
- Review with a tick or cross on each piece, and the finished picture as the correct answer.
- Moodle XML import and export, backup and restore, and example questions.
- Confetti when a puzzle is finished, in a style chosen for each question, thrown by the optional local_confetti plugin (version 2026122100 or later).
- Moodle Playground demo: `blueprint.json` sets up a quiz of the example questions to try as a student, linked from a badge in the README. It is built by `tools/playground/build.php`.
