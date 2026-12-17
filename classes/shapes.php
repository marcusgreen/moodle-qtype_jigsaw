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

/**
 * The outlines of the pieces of a jigsaw, as SVG paths.
 *
 * Each internal edge gets a tab that bulges into one of the two pieces it
 * joins. Which way, and how far along the edge the tab sits, come from the
 * question's shape seed, so the same question always has the same pieces.
 * Paths are in the coordinates of the picture: the board is $width by
 * $height and each piece is drawn in its own cell.
 *
 * @package    qtype_jigsaw
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shapes {
    /**
     * One tab, as a list of path segments along an edge from (0, 0) to (1, 0).
     *
     * Points are [along, out]. "along" is measured from the middle of the tab
     * and "out" is how far it bulges, both as fractions of the smaller side
     * of a piece. The ends of the edge are added separately.
     */
    const TAB = [
        [[-0.10, 0], [-0.08, 0.03], [-0.12, 0.10]],
        [[-0.17, 0.20], [-0.08, 0.27], [0, 0.27]],
        [[0.08, 0.27], [0.17, 0.20], [0.12, 0.10]],
        [[0.08, 0.03], [0.10, 0], [0.15, 0]],
    ];

    /** Where the tab starts and ends, from its middle, as a fraction of the smaller side. */
    const TAB_HALF_WIDTH = 0.15;

    /** How far the tab may move from the middle of the edge, as a fraction of the edge. */
    const TAB_JITTER = 0.06;

    /** How far a tab sticks out of its piece, as a fraction of the smaller side. */
    const TAB_HEIGHT = 0.27;

    /** @var int rows of pieces. */
    protected $numrows;
    /** @var int columns of pieces. */
    protected $numcols;
    /** @var float width of a piece. */
    protected $piecewidth;
    /** @var float height of a piece. */
    protected $pieceheight;
    /** @var int state of the random number generator. */
    protected $state;
    /** @var array row => column => the edge along the top of that cell. */
    protected $horizontal = [];
    /** @var array row => column => the edge along the left of that cell. */
    protected $vertical = [];

    /**
     * Work out the edges of every piece.
     *
     * @param int $numrows
     * @param int $numcols
     * @param float $width width of the board.
     * @param float $height height of the board.
     * @param int $seed the question's shape seed.
     * @param int $style one of the qtype_jigsaw_question::STYLE_ constants.
     */
    public function __construct(int $numrows, int $numcols, float $width, float $height, int $seed, int $style) {
        $this->numrows = $numrows;
        $this->numcols = $numcols;
        $this->piecewidth = $width / $numcols;
        $this->pieceheight = $height / $numrows;
        $this->state = ($seed & 0xffffffff) ?: 0x9e3779b9;

        $tabs = $style == qtype_jigsaw_question::STYLE_CLASSIC;
        for ($row = 0; $row < $numrows; $row++) {
            for ($col = 0; $col < $numcols; $col++) {
                $x = $col * $this->piecewidth;
                $y = $row * $this->pieceheight;
                if ($row > 0) {
                    $this->horizontal[$row][$col] = $this->make_edge([$x, $y], [$x + $this->piecewidth, $y], $tabs);
                }
                if ($col > 0) {
                    $this->vertical[$row][$col] = $this->make_edge([$x, $y], [$x, $y + $this->pieceheight], $tabs);
                }
            }
        }
    }

    /**
     * The next random number from 0 up to 1 (xorshift32, so it is the same on every server).
     *
     * @return float
     */
    protected function random(): float {
        $x = $this->state;
        $x ^= ($x << 13) & 0xffffffff;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xffffffff;
        $this->state = $x;
        return $x / 4294967296;
    }

    /**
     * An edge from $start to $end, with a tab bulging to one side or the other.
     *
     * @param float[] $start
     * @param float[] $end
     * @param bool $tab false for a straight edge.
     * @return array the path segments after $start: ['L', point] or ['C', control, control, point].
     */
    protected function make_edge(array $start, array $end, bool $tab): array {
        if (!$tab) {
            return [['L', $end]];
        }
        $length = hypot($end[0] - $start[0], $end[1] - $start[1]);
        $along = [($end[0] - $start[0]) / $length, ($end[1] - $start[1]) / $length];
        // The normal points to the left of the direction of travel.
        $normal = [$along[1], -$along[0]];
        $side = $this->random() < 0.5 ? 1 : -1;
        $middle = $length * (0.5 + (2 * $this->random() - 1) * self::TAB_JITTER);
        $size = min($this->piecewidth, $this->pieceheight);

        $point = function (array $tabpoint) use ($start, $along, $normal, $side, $middle, $size): array {
            $distance = $middle + $tabpoint[0] * $size;
            $out = $tabpoint[1] * $size * $side;
            return [
                $start[0] + $along[0] * $distance + $normal[0] * $out,
                $start[1] + $along[1] * $distance + $normal[1] * $out,
            ];
        };

        $segments = [['L', $point([-self::TAB_HALF_WIDTH, 0])]];
        foreach (self::TAB as $curve) {
            $segments[] = ['C', $point($curve[0]), $point($curve[1]), $point($curve[2])];
        }
        $segments[] = ['L', $end];
        return $segments;
    }

    /**
     * The same edge travelled the other way.
     *
     * @param float[] $start where the edge starts.
     * @param array $segments the segments from make_edge().
     * @return array the segments from the end back to $start.
     */
    protected static function reverse(array $start, array $segments): array {
        $points = [$start];
        foreach ($segments as $segment) {
            $points[] = end($segment);
        }
        $reversed = [];
        for ($i = count($segments) - 1; $i >= 0; $i--) {
            $segment = $segments[$i];
            if ($segment[0] == 'C') {
                $reversed[] = ['C', $segment[2], $segment[1], $points[$i]];
            } else {
                $reversed[] = ['L', $points[$i]];
            }
        }
        return $reversed;
    }

    /**
     * The outline of a piece, in its own cell, as SVG path data.
     *
     * @param int $n the piece number.
     * @return string
     */
    public function get_path(int $n): string {
        $row = intdiv($n, $this->numcols);
        $col = $n % $this->numcols;
        $left = $col * $this->piecewidth;
        $top = $row * $this->pieceheight;
        $right = $left + $this->piecewidth;
        $bottom = $top + $this->pieceheight;

        // Clockwise: top, right, bottom, left.
        $segments = array_merge(
            $this->horizontal[$row][$col] ?? [['L', [$right, $top]]],
            $this->vertical[$row][$col + 1] ?? [['L', [$right, $bottom]]],
            isset($this->horizontal[$row + 1][$col])
                ? self::reverse([$left, $bottom], $this->horizontal[$row + 1][$col])
                : [['L', [$left, $bottom]]],
            isset($this->vertical[$row][$col])
                ? self::reverse([$left, $top], $this->vertical[$row][$col])
                : [['L', [$left, $top]]]
        );

        $path = 'M' . self::format_point([$left, $top]);
        foreach ($segments as $segment) {
            $path .= $segment[0] . implode(' ', array_map([self::class, 'format_point'], array_slice($segment, 1)));
        }
        return $path . 'Z';
    }

    /**
     * A point for SVG path data.
     *
     * @param float[] $point
     * @return string
     */
    protected static function format_point(array $point): string {
        return round($point[0], 2) . ',' . round($point[1], 2);
    }

    /**
     * How far a piece may stick out past the edge of its cell: its tabs, and
     * when it is turned a quarter, the difference between its width and height.
     *
     * @return float
     */
    public function get_overhang(): float {
        return min($this->piecewidth, $this->pieceheight) * self::TAB_HEIGHT
            + abs($this->piecewidth - $this->pieceheight) / 2;
    }
}
