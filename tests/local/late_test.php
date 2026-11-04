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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_tekoayvurenda\local;

/**
 * What is out, by how soon it comes back.
 *
 * @package    local_tekoayvurenda
 * @category   test
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_tekoayvurenda\local\late
 */
final class late_test extends \basic_testcase {
    /**
     * Each line, in the windows it belongs to: a late book only in its own, and the rest in each that reaches it.
     */
    public function test_each_line_falls_in_its_windows(): void {
        $windows = fn(int $days, int $left) => array_keys(array_filter(
            late::WINDOWS,
            fn($window) => late::in_window(['days' => $days, 'left' => $left], $window),
            ARRAY_FILTER_USE_KEY
        ));
        $this->assertSame(['overdue'], $windows(1, 0));
        $this->assertSame(['overdue'], $windows(40, 0));
        $this->assertSame(['today', 'three', 'week', 'fortnight'], $windows(0, 0));
        $this->assertSame(['three', 'week', 'fortnight'], $windows(0, 3));
        $this->assertSame(['week', 'fortnight'], $windows(0, 7));
        $this->assertSame(['fortnight'], $windows(0, 15));
        $this->assertSame([], $windows(0, 16));
    }
}
