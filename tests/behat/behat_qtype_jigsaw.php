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
 * Step definitions for jigsaw questions.
 *
 * Pieces are numbered by their place in the finished picture, 1 being the top
 * left, not by the numbers students see, which follow the order the pieces
 * start in. Questions are numbered from 1 down the page.
 * Steps for the image editor in the question form are in local_imageeditor.
 *
 * @package    qtype_jigsaw
 * @category   test
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ExpectationException;

/**
 * Step definitions for jigsaw questions.
 */
class behat_qtype_jigsaw extends behat_base {
    /**
     * XPath for the Nth jigsaw question on the page.
     *
     * @param int $question starting at 1.
     * @return string
     */
    protected function question_xpath(int $question): string {
        return "(//div[contains(concat(' ', normalize-space(@class), ' '), ' que ')"
            . " and contains(concat(' ', normalize-space(@class), ' '), ' jigsaw ')])[{$question}]";
    }

    /**
     * The SVG group for a piece.
     *
     * @param int $piece the piece's place in the finished picture, starting at 1.
     * @param int $question
     * @return NodeElement
     */
    protected function get_piece(int $piece, int $question): NodeElement {
        $n = $piece - 1;
        return $this->find('xpath_element', $this->question_xpath($question)
            . "//*[local-name() = 'g'][contains(concat(' ', normalize-space(@class), ' '), ' jigsaw-piece ')]"
            . "[@data-piece = '{$n}']");
    }

    /**
     * Where a piece is, from its hidden field: [x, y, r].
     *
     * @param int $piece
     * @param int $question
     * @return float[]
     */
    protected function get_position(int $piece, int $question): array {
        $n = $piece - 1;
        $input = $this->find('xpath_element', $this->question_xpath($question) . "//input[@data-piece = '{$n}']", false, false, 0);
        return array_map('floatval', explode(',', $input->getValue()));
    }

    /**
     * Press keys in the browser.
     *
     * @param string $key one of the behat_keys constants.
     * @param int $times
     */
    protected function press(string $key, int $times = 1): void {
        for ($i = 0; $i < $times; $i++) {
            behat_base::type_keys($this->getSession(), [$key]);
        }
    }

    /**
     * Give a piece the keyboard focus, which also selects it.
     *
     * @When /^I focus on piece "(?P<piece>\d+)" in question "(?P<question>\d+)"$/
     * @param int $piece
     * @param int $question
     */
    public function i_focus_on_piece_in_question(int $piece, int $question): void {
        $this->execute_js_on_node($this->get_piece($piece, $question), '{{ELEMENT}}.focus()');
    }

    /**
     * Pick up a piece with the keyboard, move it to a cell of the board with
     * the arrow keys and drop it.
     *
     * @When /^I move piece "(\d+)" in question "(\d+)" to row "(\d+)" column "(\d+)" using the keyboard$/
     * @param int $piece
     * @param int $question
     * @param int $row starting at 1.
     * @param int $col starting at 1.
     */
    public function i_move_piece_using_the_keyboard(int $piece, int $question, int $row, int $col): void {
        $root = $this->find('xpath_element', $this->question_xpath($question)
            . "//div[contains(concat(' ', normalize-space(@class), ' '), ' jigsaw-question ')]");
        $numrows = (int) $root->getAttribute('data-numrows');
        $numcols = (int) $root->getAttribute('data-numcols');
        [$x, $y] = $this->get_position($piece, $question);

        $this->i_focus_on_piece_in_question($piece, $question);
        $this->press(behat_keys::ENTER);
        // The first arrow press lines the piece up with the cells, so count from the nearest one.
        $dx = ($col - 1) - (int) round($x * $numcols);
        $dy = ($row - 1) - (int) round($y * $numrows);
        $this->press($dx > 0 ? behat_keys::ARROW_RIGHT : behat_keys::ARROW_LEFT, abs($dx));
        $this->press($dy > 0 ? behat_keys::ARROW_DOWN : behat_keys::ARROW_UP, abs($dy));
        $this->press(behat_keys::ENTER);
    }

    /**
     * Click the middle of a cell of the board, which puts the selected piece there.
     *
     * @When /^I click on row "(?P<row>\d+)" column "(?P<col>\d+)" of the board in question "(?P<question>\d+)"$/
     * @param int $row starting at 1.
     * @param int $col starting at 1.
     * @param int $question
     */
    public function i_click_on_cell_of_the_board(int $row, int $col, int $question): void {
        $root = $this->find('xpath_element', $this->question_xpath($question)
            . "//div[contains(concat(' ', normalize-space(@class), ' '), ' jigsaw-question ')]");
        $numrows = (int) $root->getAttribute('data-numrows');
        $numcols = (int) $root->getAttribute('data-numcols');
        $board = $this->find('xpath_element', $this->question_xpath($question)
            . "//*[local-name() = 'rect'][contains(@class, 'jigsaw-board')]");
        // WebDriver clicks the middle of an element, so click at an offset from it with a pointer event.
        $fx = ($col - 0.5) / $numcols;
        $fy = ($row - 0.5) / $numrows;
        $this->execute_js_on_node($board, "(() => {
            const box = {{ELEMENT}}.getBoundingClientRect();
            const target = {{ELEMENT}}.ownerSVGElement;
            const options = {bubbles: true, clientX: box.x + box.width * {$fx}, clientY: box.y + box.height * {$fy},
                pointerId: 1, pointerType: 'mouse', button: 0, isPrimary: true};
            {{ELEMENT}}.dispatchEvent(new PointerEvent('pointerdown', options));
            target.dispatchEvent(new PointerEvent('pointerup', options));
        })()");
    }

    /**
     * Check whether a piece has snapped into its own cell while answering.
     *
     * @Then /^piece "(?P<piece>\d+)" in question "(?P<question>\d+)" should (?P<not>not )?be in place$/
     * @param int $piece
     * @param int $question
     * @param string $not
     */
    public function piece_should_be_in_place(int $piece, int $question, string $not = ''): void {
        $this->check_class($piece, $question, 'jigsaw-piece-snapped', $not === '');
    }

    /**
     * Check a piece's mark in review.
     *
     * @Then /^piece "(?P<piece>\d+)" in question "(?P<question>\d+)" should be marked (?P<state>correct|incorrect)$/
     * @param int $piece
     * @param int $question
     * @param string $state
     */
    public function piece_should_be_marked(int $piece, int $question, string $state): void {
        $this->check_class($piece, $question, 'jigsaw-piece-' . $state, true);
    }

    /**
     * Check whether a piece has a class.
     *
     * @param int $piece
     * @param int $question
     * @param string $class
     * @param bool $expected
     */
    protected function check_class(int $piece, int $question, string $class, bool $expected): void {
        $element = $this->get_piece($piece, $question);
        $this->wait_for_pending_js();
        $classes = explode(' ', (string) $element->getAttribute('class'));
        if (in_array($class, $classes) !== $expected) {
            throw new ExpectationException(
                "Piece {$piece} in question {$question} " . ($expected ? 'does not have' : 'has') . " the class {$class}.",
                $this->getSession()
            );
        }
    }

    /**
     * Check how many pieces the preview in the question form shows.
     *
     * @Then /^the jigsaw preview should show "(?P<count>\d+)" pieces$/
     * @param int $count
     */
    public function the_jigsaw_preview_should_show_pieces(int $count): void {
        $xpath = "//div[@data-region = 'jigsaw-preview']//*[local-name() = 'path'][contains(@class, 'jigsaw-preview-line')]";
        $this->spin(
            function () use ($xpath, $count) {
                $found = count($this->getSession()->getPage()->findAll('xpath', $xpath));
                if ($found !== $count) {
                    throw new ExpectationException("The preview shows {$found} pieces, not {$count}.", $this->getSession());
                }
                return true;
            },
            [],
            self::get_extended_timeout()
        );
    }

    /**
     * Press "Change the shapes" and check that the piece shapes changed.
     *
     * @When /^I change the jigsaw shapes$/
     */
    public function i_change_the_jigsaw_shapes(): void {
        $seed = $this->find('xpath_element', "//input[@name = 'shapeseed']", false, false, 0);
        $before = $seed->getValue();
        $paths = "//div[@data-region = 'jigsaw-preview']//*[local-name() = 'path'][contains(@class, 'jigsaw-preview-line')]";
        $outline = $this->find('xpath_element', $paths)->getAttribute('d');
        $this->execute('behat_forms::press_button', [get_string('changeshapes', 'qtype_jigsaw')]);
        $this->spin(
            function () use ($seed, $before, $paths, $outline) {
                $after = $this->find('xpath_element', $paths)->getAttribute('d');
                if ($seed->getValue() === $before || $after === $outline) {
                    throw new ExpectationException('The shapes did not change.', $this->getSession());
                }
                return true;
            },
            [],
            self::get_extended_timeout()
        );
    }
}
