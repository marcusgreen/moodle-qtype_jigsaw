# Jigsaw question type: user documentation

A jigsaw question cuts a picture into pieces and scatters them in two trays, one either side of a board. Students drag the pieces onto the board, turning them the right way up if the question asks for it. A piece dropped near its own place snaps into it. The mark depends on how many pieces end up in their own places.

![A jigsaw question being answered: three pieces are in place on the board and the rest are in the trays](images/attempt.png)

- [Creating a jigsaw question](#creating-a-jigsaw-question)
- [Answering a jigsaw question](#answering-a-jigsaw-question)
- [How jigsaw questions are marked](#how-jigsaw-questions-are-marked)
- [Site settings](#site-settings)
- [Example questions](#example-questions)
- [Accessibility](#accessibility)

## Creating a jigsaw question

Add a question in the question bank or a quiz and choose **Jigsaw**. As well as the usual question name, question text and general feedback, the form has the sections below.

### Picture

| Field | What it does |
|---|---|
| **Picture** | The picture to cut up. Upload or drop an image into the image editor, crop, rotate or flip it if you need to, and press **Save** in the editor. The picture is kept at up to 1200 pixels on its longest side. |
| **Description of the picture** | Describes the finished picture, for students who use a screen reader. It is also shown with the correct answer. Required. |
| **Generate the picture with AI** | Only if the site allows it: see below. |

#### Generating the picture with AI

If your site has turned it on, you can describe a picture and press **Generate** to have the site's AI provider draw it. The picture goes into the image editor, replacing any picture there, and you can crop, rotate or undo it like an uploaded one. If **Description of the picture** is empty, your description is put there: check that it describes the finished picture well. Always check AI pictures before you use them.

The first time, you may be asked to accept the site's AI policy.

Pictures with clear, different areas make the best puzzles: a farm with a barn, a tree and a fence is easier to put together than a field of grass. Very wide or very tall pictures make long, thin pieces.

### Puzzle

| Field | What it does |
|---|---|
| **Pieces** | How many rows and columns to cut the picture into, from 2 to 8 each. The total is limited by the site's **Most pieces** setting, 36 by default. |
| **Piece style** | **Jigsaw pieces** have tabs, like a real jigsaw. **Square tiles** are plain rectangles, which suit young learners or pictures made of squares. |
| **Rotate pieces** | Pieces start turned round, and students must turn them the right way up. They turn a quarter at a time, or by 15° if the site uses free rotation. |
| **Snap distance** | How near its place a piece must be dropped to snap in and count as correct: **Strict** (a tenth of a piece), **Normal** (a fifth) or **Generous** (almost a third). |
| **Guide on the board** | What the board shows to help: **None**, a **Faint picture**, or the **Outline of the pieces**. |
| **Preview** | Shows how the picture will be cut. See below. |
| **Grading** | **Partial credit** gives a share of the mark for each piece in its place. **All or nothing** gives the mark only when every piece is in place. |
| **Check unfinished puzzles** | Whether Check marks a puzzle that is not finished. See [Checking unfinished puzzles](#checking-unfinished-puzzles). |
| **Throw confetti** | The confetti thrown once when a student finishes the puzzle with every piece in place, straight after it is marked: **Realistic**, **Fireworks**, **Snow**, **School pride**, **Emoji** or **Text**, or **No confetti**. With **Text**, put the text or emoji in **Confetti text**, for example ⭐ or *Well done!* **Show Preview** shows it before you save. Confetti is not shown to students whose device asks for reduced motion. This setting is only there when the [Confetti plugin](https://github.com/marcusgreen/moodle-local_confetti) (`local_confetti`) is installed. |

#### Preview

The preview draws the outline of every piece over the picture, exactly as students will get it. It changes as you change the picture, the number of pieces or the piece style.

**Change the shapes** cuts the picture again with differently shaped tabs. The shapes stay the same each time you save the question unless you change them, so students who have already tried the question are not surprised.

The preview needs JavaScript. Without it, tick **New piece shapes** to get new shapes when you save.

### Combined feedback and multiple tries

The question has the usual feedback for a correct, a partly correct and a wrong answer, and settings for multiple tries: a penalty for each wrong try and hints. Each hint can show how many pieces are in place, and can send the pieces that are not in place back to the trays (**Clear incorrect responses**).

Hints are only shown if **Check unfinished puzzles** is ticked: see below.

## Answering a jigsaw question

### With a mouse, finger or pen

- **Drag** a piece onto the board. When you let go near its place, it snaps in and its outline flashes. You can pick a snapped piece up again.
- **Choose a piece, then click where it goes**: click or tap a piece, then click or tap a square of the board. The piece moves there, and snaps in if that is its place.
- **Turn** a piece, if the question asks for it, in any of these ways:
  - drag the round handle above the chosen piece;
  - use **Turn left** and **Turn right** under the puzzle;
  - double-click or double-tap the piece. Hold Shift to turn it the other way.

  A piece only snaps in when it is the right way up.
- **Reset** puts every piece back where it started.

![A question with turned pieces: the chosen piece has a blue outline and a round handle for turning it](images/rotate.png)

### With the keyboard

Tab to the puzzle. It is one stop in the tab order.

| Key | What it does |
|---|---|
| Arrow keys | Choose the next or previous piece. |
| Home, End | Choose the first or last piece. |
| Enter or Space | Pick up the chosen piece. |
| Arrow keys, while holding a piece | Move it a square at a time. With Shift, move it a little at a time. |
| R | Turn the piece. Shift and R turns it the other way. |
| Enter or Space, while holding a piece | Put it down. It snaps in if it is in its place. |
| Escape, while holding a piece | Put it back where it was. |

Screen readers announce each move: for example *"Row 2, column 3"* as you move, and *"Piece 5 is in place, in row 2, column 2. 3 of 9 pieces in place."* when a piece snaps in.

### Review

After the question is marked, each piece shows a tick if it is in its place and a cross if it is not, and the question says how many pieces were placed correctly. The correct answer shows the finished picture.

![Review of a jigsaw question: ticks on the five pieces in place, crosses on the four that are not](images/review.png)

## How jigsaw questions are marked

A piece is correct when it is in its **own** square of the board, within the snap distance, and the right way up (within 15° if the question rotates pieces). A piece put together with its neighbours somewhere else, or in another piece's square, does not count. The server checks the positions itself: it does not rely on the page saying a piece has snapped.

With **Partial credit** the mark is the share of pieces in place: 6 of 9 pieces scores two thirds. With **All or nothing** the mark is full only when every piece is in place.

A puzzle that has not been touched counts as not answered. As soon as any piece has moved, the puzzle is marked when the attempt is submitted, so a student who runs out of time still gets credit for the pieces in place.

### Checking unfinished puzzles

In interactive mode (and immediate feedback), what **Check** does depends on **Check unfinished puzzles**:

- **Not ticked** (the default). Check does nothing until every piece is in place: it says how many pieces are still out of place and does not use a try. A finished puzzle always gets full marks, so the penalty and hints are never used. This suits young learners, who just keep going until the picture is complete.
- **Ticked.** Check marks the puzzle as it is, as soon as any piece has moved. Each Check uses a try, the hints are shown, and the penalty applies to later tries. This suits older students, where using fewer tries should earn more marks.

Either way, pieces snap into place while the student works, so students can see which pieces are right before they check.

## Site settings

*Site administration > Plugins > Question types > Jigsaw*

| Setting | What it does |
|---|---|
| **Rows**, **Columns** | Default size for new questions. |
| **Most pieces** | The most pieces a question may have, from 4 to 64. Default 36. |
| **Piece style** | Default style for new questions. |
| **Snap distance** | Default snap distance for new questions. |
| **Rotate pieces** | Default for new questions. |
| **Check unfinished puzzles** | Default for new questions. |
| **Generate the picture with AI** | Lets teachers generate the picture with AI. Off by default. Generating images must also be turned on, and an AI system chosen, in the *Image editor* settings, and an AI provider that can generate images must be set up. If this is on but generating cannot work, site administrators see why in the question form. |
| **Free rotation** | When ticked, pieces turn by 15° at a time and start at any of those angles, instead of in quarter turns. This applies to every question that rotates pieces. |

## Example questions

The file [`examples/jigsaw_examples.xml`](../examples/jigsaw_examples.xml) has three questions, with their pictures, in Moodle XML format. Import it in the question bank with **Import**, choosing **Moodle XML format**.

| Question | Shows |
|---|---|
| **Farm (3 x 3)** | A first jigsaw: 9 pieces, a faint picture on the board, generous snapping, partial credit. |
| **Farm (4 x 4, turning pieces)** | 16 pieces that must be turned, the outline of the pieces on the board, and **Check unfinished puzzles** with two hints. |
| **Number square** | 16 square tiles numbered 1 to 16, to be put in order, marked all or nothing. |

![The number square example: tiles 1 to 6 are in place and the others are in the trays](images/numbers.png)

The pictures were drawn for these examples and can be used freely with them.

## Accessibility

- Everything can be done with the keyboard, and dragging is never the only way: pieces can also be placed by choosing a piece and then a square.
- Each piece is a labelled button, *"Piece 1"* to *"Piece N"*. The pieces are numbered in the order they lie at the start, down the left tray and then down the right, so the numbers do not say where a piece goes. The arrow keys go through the pieces in that order.
- Moves are announced to screen readers, and the finished picture has a description.
- Ticks and crosses in review are different shapes as well as different colours.
- Movement is animated briefly. If the computer is set to reduce motion, pieces move straight to their place and nothing flashes.
- The handle for turning pieces is 44 pixels across on any screen.
