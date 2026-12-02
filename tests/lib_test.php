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

namespace mod_mootyper;

use mod_mootyper\local\results;

/**
 * Tests for dictation colours and exercise grading.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('mootyper_clean_color')]
#[\PHPUnit\Framework\Attributes\CoversClass(results::class)]
final class lib_test extends \basic_testcase {
    /**
     * Check safe stored colours, including the named dictation background.
     */
    public function test_clean_colour(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/mootyper/lib.php');

        $cases = [
            'named background' => ['khaki', 'khaki'],
            'named cursor' => ['green', 'green'],
            'hex background' => ['#FFFDC1', '#FFFDC1'],
            'short hex' => ['#abc', '#abc'],
            'alpha hex' => ['#abcdef80', '#abcdef80'],
            'invalid hex length' => ['#12345', ''],
            'declaration injection' => ['red; background: url(example.com)', ''],
            'markup injection' => ['</style><script>', ''],
        ];
        foreach ($cases as $description => [$input, $expected]) {
            $this->assertSame($expected, mootyper_clean_color($input), $description);
        }
    }

    /**
     * Whole grading must not use a disabled or stale rating maximum.
     */
    public function test_calculate_grade(): void {
        $cases = [
            'whole grade with disabled ratings' => [0, 0, 100, 90, 20, 100, 40, 100.0],
            'whole grade ignores stale rating maximum' => [0, 50, 100, 90, 20, 80, 10, 65.0],
            'precision only' => [0, 0, 100, 90, 0, 80, 0, 80.0],
            'speed only capped' => [0, 0, 50, 0, 20, 100, 40, 50.0],
            'maximum above 100' => [0, 0, 200, 90, 20, 100, 40, 200.0],
            'ratings retain their maximum' => [1, 50, 100, 90, 20, 80, 10, 32.5],
            'ungraded activity retains exercise scoring' => [0, 100, 0, 90, 0, 80, 0, 80.0],
            'no requirements' => [0, 0, 100, 0, 0, 100, 40, null],
        ];
        foreach ($cases as $description => [$assessed, $scale, $wholegrade, $goal, $requiredwpm, $precision, $wpm, $expected]) {
            $mootyper = (object)[
                'assessed' => $assessed,
                'scale' => $scale,
                'grade_mootyper' => $wholegrade,
                'requiredgoal' => $goal,
                'requiredwpm' => $requiredwpm,
            ];
            $this->assertSame($expected, results::calculate_grade($mootyper, $precision, $wpm), $description);
        }
    }
}
