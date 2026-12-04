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

namespace mod_mootyper\local;

/**
 * Tests for exercise renumbering.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(lessons::class)]
final class lessons_test extends \advanced_testcase {
    /**
     * Deleting first, middle or last exercises preserves titles and sequence order.
     */
    public function test_renumber_exercises_after_deletion(): void {
        global $DB;
        $this->resetAfterTest();

        foreach ([1, 3, 5] as $deletednumber) {
            $lessonid = $DB->insert_record('mootyper_lessons', (object)[
                'lessonname' => 'Renumber test ' . $deletednumber,
                'authorid' => 0,
                'visible' => 0,
                'editable' => 0,
            ]);
            $ids = [];
            $names = [1 => '1 First', 2 => '2', 3 => 'Warmup', 4 => 'Home row practice', 5 => '5 Last'];
            // Insert out of sequence to ensure numbering follows snumber, not insertion order.
            foreach ([5, 3, 1, 4, 2] as $number) {
                $ids[$number] = $DB->insert_record('mootyper_exercises', (object)[
                    'lesson' => $lessonid,
                    'snumber' => $number,
                    'exercisename' => $names[$number],
                    'texttotype' => 'Sample exercise text.',
                ]);
            }
            $DB->delete_records('mootyper_exercises', ['id' => $ids[$deletednumber]]);

            lessons::renumber_exercises((int)$lessonid);

            $remaining = array_values($DB->get_records('mootyper_exercises', ['lesson' => $lessonid], 'snumber'));
            $titles = [1 => ' First', 2 => '', 3 => ' Warmup', 4 => ' Home row practice', 5 => ' Last'];
            unset($titles[$deletednumber]);
            $index = 0;
            foreach ($titles as $oldnumber => $title) {
                $this->assertEquals($ids[$oldnumber], $remaining[$index]->id);
                $this->assertEquals($index + 1, $remaining[$index]->snumber);
                $this->assertSame(($index + 1) . $title, $remaining[$index]->exercisename);
                $index++;
            }
            $this->assertCount(4, $remaining);
        }
    }
}
