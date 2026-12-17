# qtype_jigsaw — Implementation Plan

*Moodle 4.5+ / 5.x question type. Author: Marcus Green.*

## 1. Summary

A question type where the teacher supplies **one image** (via the `local_imageeditor`
form element, as used by `qtype_imageselect`). In the attempt the image is presented
as jigsaw pieces scattered around an assembly board. The student drags (and optionally
rotates) pieces onto the board. A piece that is dropped near its correct position with
the correct rotation **snaps** into place. The response is graded on how many pieces
are in the right place.

Target audience and usage mirror `qtype_imageselect`: visual, low-literacy-friendly,
young learners, quick formative checks (assemble a map, a diagram, a labelled
picture, a photograph), with small grids (2×2 to 5×5) as the norm.

### Reference plugins and what we take from each

| Plugin | Borrow |
|---|---|
| `qtype_imageselect` | `local_imageeditor` integration, file areas, `start_attempt` state (`_order` qt var), combined feedback, countback grading, confetti on correct, mobile app pattern, behat helpers, backup/restore, settings for site defaults |
| `qtype_gapfill` | Settings page structure, example question import, extensive phpunit + walkthrough tests, changelog/README conventions |
| `qtype_wordselect` | `js_call_amd(..., [$qa->get_outer_question_div_unique_id()])` scoping so several questions work on one page, readonly review rendering |
| `qtype_ddimageortext` / `qtype_ddmarker` | Drag mechanics on an image background, normalised coordinates, keyboard alternative to dragging, `core/dragdrop` |
| `qtype_ordering` | Accessible keyboard reordering patterns, live-region announcements |

## 2. Key design decisions

1. **Pieces are cut client-side, not server-side.** Only the original image is stored.
   The browser renders each piece as an SVG with a `<clipPath>` (jigsaw tab/blank
   outline) and an `<image>` offset to the piece's cell. Benefits: one file to store,
   back up and serve; crisp at any zoom; no GD/Imagick work at save time; piece
   style can change without regenerating files.
2. **Piece shapes are deterministic.** Tab directions (in/out per internal edge) come
   from a seeded PRNG using a `shapeseed` stored with the question. Same question →
   same pieces every time (review, regrade, mobile app). Teacher can "reshuffle shape".
3. **Coordinates are normalised.** Positions are stored as fractions of board width /
   height (0–1, may be slightly negative or >1 while in the tray area), so the question
   works at any screen size and survives resize/rotation of a tablet.
4. **Rotation in 90° steps** (0/90/180/270) when a question allows rotation. A site
   setting (`settings.php` checkbox `freerotation`, default off) switches the whole
   site to **free rotation**: any angle, rotated in 15° keyboard steps or by a drag
   handle, and the piece snaps to 0° when it is within the angle tolerance (±15°).
   Rotation is stored in degrees in both modes.
5. **Server never trusts the client "snapped" state.** Grading re-checks every piece's
   position against its correct cell using the question's tolerance.
6. **Initial scatter is generated on the server** in `start_attempt()` and saved as a
   qt var (`_scatter`), like imageselect's `_order`. Reloading, review and regrading see
   the same starting layout.

## 3. Teacher experience (edit form)

`edit_jigsaw_form.php` extends `question_edit_form`.

Sections:

- **General** – standard name, question text, default mark, general feedback.
- **Image**
  - `local_imageeditor` element (`jigsawimage`), required. Upload / drop / crop / rotate /
    flip / AI generate (status check copied from imageselect).
  - Alt text / description of the finished picture (required for accessibility; used in
    review and by screen readers).
- **Puzzle**
  - Columns (2–8), Rows (2–8) — selects. Default 3×3 (site setting).
  - Piece style: *Classic jigsaw* / *Square tiles*.
  - Allow rotation (checkbox, default off). Help text says whether the site uses
    90° steps or free rotation (from the `freerotation` site setting).
  - Snap tolerance: *Strict / Normal / Generous* (maps to 10% / 20% / 30% of piece size).
  - Show guide image on board: *None / Faint / Outline grid*.
  - Reshuffle piece shapes (button/checkbox that regenerates `shapeseed`).
  - Live preview of the cut (AMD module re-renders as rows/cols/style change).
- **Grading**
  - Mode: *Partial* (fraction = correct pieces / total) or *All or nothing*.
- **Combined feedback** + **Multiple tries** (penalty, hints with `shownumcorrect`,
  `clearwrong`). Standard `add_combined_feedback_fields()` / `add_interactive_settings()`.

Validation: image present; rows×cols ≤ the site's maximum pieces (default 36); image
aspect ratio sane (warn if extreme).

### Image size dependency (agreed)

`local_imageeditor` scales saved images to `imageeditor::MAX_SIZE` (563 px). That is
small for a 5×5 puzzle on a desktop. **Action:** add an optional `maxsize` element
option to `local_imageeditor` (default stays `MAX_SIZE`, so imageselect is unchanged)
and pass 1200 from jigsaw. The option must reach `update_image` (and AI generation)
through the element's data attributes / web service parameter, clamped server-side to
a hard upper limit (e.g. 2000) so a client cannot request huge images. Bump
`local_imageeditor` version; jigsaw's `version.php` depends on that version.
Do this change in the `local_imageeditor` repo first.

## 4. Student experience (attempt)

```
+-------------------------------------------------------------+
| Question text                                               |
|                                                             |
|  [tray / scatter area]   +------------------+   [pieces]    |
|   ▢  ▢     ▢             |                  |      ▢        |
|      ▢    ▢              |   assembly board |   ▢           |
|   ▢                      |   (guide image)  |        ▢      |
|                          +------------------+               |
|  [Rotate ⟳]  [Reset]     3 of 9 pieces placed (live region) |
+-------------------------------------------------------------+
```

- Pieces start scattered around the board (positions from `_scatter`). On narrow
  screens the tray stacks above/below the board.
- **Drag**: Pointer Events (mouse, touch, pen) with `setPointerCapture`; dragged piece
  raised in z-order.
- **Rotate** (if enabled): double-tap/double-click piece, `R` key (`Shift+R` reverse),
  or Rotate button on the selected piece. 90° mode: animated quarter turn. Free mode:
  15° per key press, plus a rotate handle on the selected piece for pointer users.
- **Snap**: on drop, if the piece centre is within tolerance of its correct cell centre
  and rotation is 0 (free mode: within ±15°, then set to exactly 0), animate to exact
  position, add `is-snapped` class, small haptic
  (`navigator.vibrate` when available) and an announcement. Snapped pieces can still
  be picked up again (unless locked by a hint).
- **Keyboard / switch access** (WCAG 2.1.1, 2.5.7):
  - Pieces are focusable buttons in a roving tabindex group.
  - `Enter/Space` picks up a piece; arrow keys move it one cell (Shift = fine step);
    `R` rotates; `Enter` drops; `Esc` cancels.
  - Alternative click-to-place: select piece, then click a board cell.
  - `aria-live="polite"` region: "Piece 4 placed in row 2, column 1. 5 of 9 placed."
- Every move writes the hidden response inputs immediately so autosave and
  "Check" work without extra JS hooks.
- **Reset** button returns pieces to the scatter layout.
- Readonly mode (review, after submit): no drag; pieces shown at student positions with
  ✓/✗ badges; "Show correct answer" displays the assembled image.
- Correct answer → confetti (reuse imageselect approach, shared lib or copy).

## 5. Data model

### `question_jigsaw` (one row per question)

| Field | Type | Notes |
|---|---|---|
| id | int | |
| questionid | int FK | |
| numrows | int(2) | default 3 (`rows` is reserved in MySQL 8) |
| numcols | int(2) | default 3 |
| piecestyle | int(2) | 0 = classic, 1 = square |
| allowrotation | int(1) | |
| snaptolerance | number(12,7) | fraction of piece size, e.g. 0.2 |
| showguide | int(2) | 0 none, 1 faint, 2 grid |
| shapeseed | int(10) | PRNG seed for tab directions |
| gradingmode | int(2) | 0 partial, 1 all-or-nothing |
| imagealt | text | description of the finished picture |
| correctfeedback(+format), partiallycorrectfeedback(+format), incorrectfeedback(+format), shownumcorrect | | standard combined feedback |

No per-piece table: pieces are implied by numrows × numcols. Piece *n* belongs at
`row = intdiv(n, numcols)`, `col = n % numcols`.

### File areas (component `qtype_jigsaw`)

- `jigsawimage` (itemid = question id) — the single image.
- Standard `questiontext`, `generalfeedback`, combined feedback areas, `hint`.

## 6. Response format

`get_expected_data()` returns one field per piece:

- `p0 … p{n-1}` → `PARAM_RAW_TRIMMED` string `"x,y,r"`
  - `x`, `y`: top-left of the piece in board-normalised units (4 dp)
  - `r`: rotation in degrees, 0–359 (multiples of 90 unless free rotation is on)

Per-field (not one JSON blob) so `is_same_response`, `summarise_response`, the
statistics report and response analysis behave like core types. Strict parsing in
`question.php` (`parse_piece()`); invalid values treated as "not moved".

Qt vars in first step:

- `_scatter` — `x,y,r;x,y,r;…` initial positions (random rotation if rotation enabled).

## 7. Server classes

### `questiontype.php` — `qtype_jigsaw extends question_type`

- `extra_question_fields()` – table + fields above.
- `save_question_options()` – save options, `file_save_draft_area_files()` for
  `jigsawimage`, combined feedback, hints.
- `get_question_options()`, `initialise_question_instance()`.
- `move_files()`, `delete_files()` – include `jigsawimage`.
- `import_from_xml()` / `export_to_xml()` – options + image as base64 `<file>`.
- `get_random_guess_score()` – 0.
- `get_possible_responses()` – per piece: correct / incorrect (for response analysis).

### `question.php` — `qtype_jigsaw_question extends question_graded_automatically_with_countback`

- `start_attempt()` – build `_scatter`: positions outside the board rectangle (or in
  tray zone), never overlapping the correct cell, using `random_int`.
- `apply_attempt_state()` – read `_scatter`.
- `get_expected_data()`, `get_correct_response()` (exact cell positions, r = 0).
- `is_piece_correct(int $n, array $response): bool` – the piece is in its **exact
  correct cell**: distance from that cell ≤ `snaptolerance` × piece size **and**
  rotation is 0 (free mode: within ±15°). A piece in another cell, or correctly joined
  to a neighbour elsewhere, earns nothing.
- `get_num_parts_right()` → `[correct, total]`.
- `grade_response()` – partial: `correct/total`; all-or-nothing: 1 or 0.
- `compute_final_grade()` – countback across tries (as imageselect).
- `is_complete_response()` – true only when **every piece is correctly placed**
  (`get_num_parts_right()[0] === total`).
- `is_gradable_response()` – true when at least one piece has moved from the scatter.
  This keeps grading working for unfinished puzzles: deferred feedback and
  "Submit all and finish" grade a partly solved puzzle as `correct/total`.
- `get_validation_error()` – "Place every piece in its correct position" with the count
  still wrong. In interactive mode, Check on an unfinished puzzle therefore shows this
  message instead of marking (see section 9 for how hints still work).
- `is_same_response()`.
- `summarise_response()` – "5 of 9 pieces placed correctly".
- `clear_wrong_from_response()` – reset wrong pieces to scatter (hint option).
- `check_file_access()` – allow `jigsawimage`.

### `renderer.php` — `qtype_jigsaw_renderer extends qtype_with_combined_feedback_renderer`

- `formulation_and_controls()` – question text, board container, hidden inputs
  (`$qa->get_qt_field_name('pN')`), tray, controls, live region. Data attributes carry
  rows, cols, style, seed, tolerance, rotation flag, image URL, readonly flag, locked
  pieces (from hints).
- Mustache template `templates/question.mustache` for markup; JS hydrates.
- `js_call_amd('qtype_jigsaw/jigsaw', 'init', [$qa->get_outer_question_div_unique_id()])`.
- `specific_feedback()`, `correct_response()` (assembled image + alt text).
- Server-rendered fallback (no JS): show image and a notice; response stays empty.

## 8. JavaScript (AMD, ES6 in `amd/src`, built with grunt)

| Module | Responsibility |
|---|---|
| `jigsaw.js` | Entry: find root by unique id, read config, create board, wire modules |
| `shapes.js` | Seeded PRNG (mulberry32), edge tab map, SVG path generator for a piece (classic Bézier tabs / square) — **shared** by attempt and edit-form preview |
| `board.js` | Layout, normalised ↔ pixel conversion, `ResizeObserver` re-layout, guide image |
| `piece.js` | Piece element, pointer drag, rotate, snap animation, state → hidden input |
| `keyboard.js` | Roving tabindex, pick-up / move / rotate / drop, announcements via `core/str` |
| `preview.js` | Edit form live preview of the cut |
| `confetti.js` | Copied from imageselect (`amd/src/confetti.js` + `confetti/`), renamed to the `qtype_jigsaw` namespace; credit in `thirdpartylibs.xml` if imageselect's copy is third-party |

Notes:

- Each piece's `<svg>` has an overhang margin (≈25% of piece size) so tabs are not
  clipped; hit-testing uses the clip path so transparent margins do not grab drags.
- Use `transform: translate()/rotate()` for movement (GPU, no reflow); persist only on
  drop.
- `prefers-reduced-motion` disables snap/rotate animation and confetti.
- No jQuery; strings via `core/str`; `core/pending` around animations for behat.
- Multiple jigsaw questions on one page must be isolated (no globals, ids scoped).

## 9. Hints (interactive with multiple tries)

Standard `question_hint_with_parts` (`shownumcorrect`, `clearwrong`) plus a jigsaw
option stored in `question_hints.options`:

- **Lock correct pieces** – pieces that were correct when the hint was shown stay snapped
  and cannot be moved.
- **Show guide** – turn on the faint guide image for the next try.

Because a response is only *complete* when every piece is right (section 7), the
interactive behaviour's Check button validates rather than marks an unfinished puzzle.
To keep tries and hints useful, the validation message includes the number of pieces
still wrong, and snapping gives immediate per-piece feedback while solving. Penalties
then apply to Checks of finished puzzles only, which in practice means the countback
mainly rewards solving with fewer hint reveals. Confirm this behaviour with a
walkthrough test early (phase 3).

## 10. Settings (`settings.php`)

Site defaults, following imageselect/gapfill:

- Default rows / cols.
- Default piece style.
- Default allow rotation (per-question default).
- **Free rotation** (`freerotation` checkbox, default off) – when on, questions that
  allow rotation use any angle instead of 90° steps.
- Default snap tolerance.
- Maximum pieces (cap rows × cols, default 36, i.e. 6×6). The rows/cols selects stay
  2–8, and the form validates rows × cols ≤ this cap.
- Confetti on correct (checkbox).
- Link to `local_imageeditor` settings for AI image generation.

## 11. Moodle app

Phase 2. `db/mobile.php` + `classes/output/mobile.php` + `mobile/mobile.js` +
template, as in imageselect. Reuse `shapes.js` logic (bundled copy in `mobile/`).
Touch drag with Pointer Events works in the app WebView. Offline: template and JS
cached via `offlinefunctions`.

## 12. Backup / restore, privacy, import/export

- `backup/moodle2/backup_qtype_jigsaw_plugin.class.php` – `question_jigsaw` element,
  file area `jigsawimage`; restore maps question id.
- Privacy: `null_provider` (responses are stored by core question engine).
- XML import/export round-trip including the image.

## 13. Accessibility checklist

- Keyboard-only completion possible (dragging alternative, WCAG 2.5.7).
- Visible focus ring on pieces and board cells.
- Live-region announcements for pick-up, move, rotate, snap, completion.
- Alt text for finished image required; pieces labelled "Piece N" (not revealing the
  correct position).
- Colour-independent correctness indicators in review (icon + text).
- Reduced motion respected.
- Touch targets ≥ 44 px: enforce minimum rendered piece size; if the board would make
  pieces smaller, enable horizontal scroll of the tray rather than shrinking.

## 14. Security checklist

- All response values parsed strictly (floats clamped to a sane range, rotation must be
  in the allowed set); never echoed unescaped.
- `check_file_access()` limited to own file areas.
- Edit form: `local_imageeditor` handles uploads into the user's draft area only.
- Capabilities: none new (core question capabilities apply). AI generation uses
  `local/imageeditor:generateimage`.

## 15. Testing

- **PHPUnit** (`tests/`)
  - `helper.php` – test questions: 2×2, 3×3 with rotation, all-or-nothing.
  - `question_test.php` – grading, tolerance boundaries, rotation, partial vs
    all-or-nothing, `summarise_response`, `clear_wrong_from_response`, malformed input.
  - `questiontype_test.php` – save/load, XML import/export, random guess score.
  - `walkthrough_test.php` – deferred feedback, interactive with countback and hints
    (lock correct pieces), immediate feedback.
  - `backup_test.php` – backup/restore with image.
  - `mobile_test.php` (phase 2).
- **Behat** (`tests/behat/`)
  - Create / edit / preview question.
  - Attempt using **keyboard** steps (reliable vs pointer drag in Selenium).
  - Custom step: "I place jigsaw piece N in row R column C".
  - Review shows correct/incorrect badges.
  - Two jigsaw questions on one quiz page.
- **JS** – manual matrix: Chrome, Firefox, Safari (iPad), Android Chrome; mouse, touch,
  keyboard, screen reader (NVDA, VoiceOver).

## 16. File layout

```
question/type/jigsaw/
├── amd/src/{jigsaw,shapes,board,piece,keyboard,preview,confetti}.js
├── backup/moodle2/{backup,restore}_qtype_jigsaw_plugin.class.php
├── classes/privacy/provider.php
├── classes/output/mobile.php            (phase 2)
├── db/{install.xml,upgrade.php,mobile.php}
├── edit_jigsaw_form.php
├── lang/en/qtype_jigsaw.php
├── lib.php                               (qtype_jigsaw_pluginfile)
├── mobile/                               (phase 2)
├── pix/icon.svg
├── question.php
├── questiontype.php
├── renderer.php
├── settings.php
├── styles.css
├── templates/question.mustache
├── tests/{helper,question_test,questiontype_test,walkthrough_test,backup_test}.php
├── tests/behat/{attempt,edit,review}.feature, behat_qtype_jigsaw.php
├── tests/fixtures/                       (sample images, XML)
├── version.php                           (depends on local_imageeditor)
├── CHANGELOG.md
└── README.md
```

## 17. Phases

1. **Skeleton** – version.php (dependency on `local_imageeditor`), install.xml, lang,
   privacy, questiontype/question/renderer stubs, icon. Install cleanly; CI green.
2. **Edit form + storage** – image element, puzzle options, save/load, file handling,
   XML import/export, backup/restore. PHPUnit for these.
   *Parallel:* `maxsize` option in `local_imageeditor`.
3. **Grading engine** – response fields, scatter, tolerance checks, partial / all-or-
   nothing, countback, hints. PHPUnit + walkthrough tests. (Testable before any JS.)
4. **Rendering + shapes** – `shapes.js`, board, pieces as SVG, static placement from
   response; readonly review mode.
5. **Interaction** – pointer drag, snap, rotate, hidden input sync, reset, live region,
   keyboard, multiple questions per page. Behat.
6. **Polish** – edit-form live preview, confetti, reduced motion, settings defaults,
   responsive tray, README + user docs with screenshots, example questions.
7. **Moodle app** (phase 2 release).

## 18. Decisions (agreed 2026-12-17)

1. **Image size** – add an optional `maxsize` option to `local_imageeditor`; jigsaw
   passes 1200 (section 3).
2. **Completion** – a response is complete only when every piece is correctly placed;
   partly solved puzzles are still gradable (sections 7 and 9).
3. **Rotation** – 90° steps by default; free rotation is switched on site-wide with the
   `freerotation` checkbox in `settings.php` (sections 2, 4 and 10).
4. **Grading** – only pieces in their exact correct cell earn credit.
5. **Piece cap** – 36 pieces (6×6) by default, set in `settings.php`.
6. **Confetti** – copied from imageselect into jigsaw, not shared.
