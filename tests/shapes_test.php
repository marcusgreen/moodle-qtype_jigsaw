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

namespace qtype_jigsaw;

use qtype_jigsaw_question;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/jigsaw/question.php');

/**
 * Unit tests for the piece outlines.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(shapes::class)]
final class shapes_test extends \basic_testcase {
    /**
     * The points in an SVG path.
     *
     * @param string $path
     * @return string[] "x,y" for each point.
     */
    protected static function get_points(string $path): array {
        preg_match_all('~-?[\d.]+,-?[\d.]+~', $path, $matches);
        return $matches[0];
    }

    public function test_same_seed_same_shapes(): void {
        $first = new shapes(3, 4, 1200, 800, 12345, qtype_jigsaw_question::STYLE_CLASSIC);
        $again = new shapes(3, 4, 1200, 800, 12345, qtype_jigsaw_question::STYLE_CLASSIC);
        $other = new shapes(3, 4, 1200, 800, 54321, qtype_jigsaw_question::STYLE_CLASSIC);

        $paths = array_map([$first, 'get_path'], range(0, 11));
        $this->assertSame($paths, array_map([$again, 'get_path'], range(0, 11)));
        $this->assertNotSame($paths, array_map([$other, 'get_path'], range(0, 11)));
    }

    public function test_square_tiles(): void {
        $shapes = new shapes(2, 2, 600, 400, 12345, qtype_jigsaw_question::STYLE_SQUARE);
        $this->assertSame('M0,0L300,0L300,200L0,200L0,0Z', $shapes->get_path(0));
        $this->assertSame('M300,200L600,200L600,400L300,400L300,200Z', $shapes->get_path(3));
        $this->assertEquals(0.27 * 200 + 50, $shapes->get_overhang());
    }

    public function test_neighbours_fit_together(): void {
        $shapes = new shapes(2, 2, 600, 600, 12345, qtype_jigsaw_question::STYLE_CLASSIC);
        $points = array_map(fn($n) => self::get_points($shapes->get_path($n)), range(0, 3));

        // A tab edge has 15 points: both ends, the start and end of the tab and
        // three for each of its 4 curves. All are in both pieces that share the
        // edge. Pieces that only touch at a corner share just that point.
        $this->assertCount(15, array_intersect($points[0], $points[1]));
        $this->assertCount(15, array_intersect($points[0], $points[2]));
        $this->assertCount(1, array_intersect(array_unique($points[0]), array_unique($points[3])));
    }

    public function test_corner_piece_outline(): void {
        $shapes = new shapes(3, 3, 300, 300, 777, qtype_jigsaw_question::STYLE_CLASSIC);
        $path = $shapes->get_path(0);
        $this->assertStringStartsWith('M0,0L100,0', $path);
        $this->assertStringEndsWith('L0,0Z', $path);
        // Every point lies within the cell, give or take a tab.
        foreach (self::get_points($path) as $point) {
            [$x, $y] = explode(',', $point);
            $this->assertGreaterThanOrEqual(0, (float) $x);
            $this->assertGreaterThanOrEqual(0, (float) $y);
            $this->assertLessThanOrEqual(100 + 27.01, (float) $x);
            $this->assertLessThanOrEqual(100 + 27.01, (float) $y);
        }
    }
}
