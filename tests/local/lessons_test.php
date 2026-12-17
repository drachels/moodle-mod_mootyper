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
     * Course-restricted lessons use the supplied activity's course, not its configured lesson.
     */
    public function test_editable_selected_lesson_uses_activity_course(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $othercourse = $generator->create_course();
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $generator->enrol_user($teacher->id, $othercourse->id, 'editingteacher');
        $activity = $generator->create_module('mootyper', ['course' => $course->id]);
        $otheractivity = $generator->create_module('mootyper', ['course' => $othercourse->id]);
        $lessonid = $DB->insert_record('mootyper_lessons', (object)[
            'lessonname' => 'Selected lesson',
            'authorid' => $teacher->id,
            'courseid' => $course->id,
            'visible' => 0,
            'editable' => 1,
        ]);

        $this->assertNotEquals($lessonid, $activity->lesson);
        $this->assertTrue(lessons::is_editable_by_me($teacher->id, $activity->cmid, $lessonid));
        $this->assertFalse(lessons::is_editable_by_me($teacher->id, $otheractivity->cmid, $lessonid));
        $this->assertTrue(lessons::is_editable_by_me(get_admin()->id, $otheractivity->cmid, $lessonid));

        $DB->set_field('mootyper_lessons', 'editable', 2, ['id' => $lessonid]);
        $this->assertTrue(lessons::is_editable_by_me($teacher->id, $otheractivity->cmid, $lessonid));
        $otherteacher = $generator->create_user();
        $generator->enrol_user($otherteacher->id, $course->id, 'editingteacher');
        $this->assertFalse(lessons::is_editable_by_me($otherteacher->id, $activity->cmid, $lessonid));
    }

    /**
     * Lesson usage lists only activities using the lesson, with their own result counts.
     */
    public function test_get_lesson_usage(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $othercourse = $generator->create_course();
        $lessonid = $DB->insert_record('mootyper_lessons', (object)[
            'lessonname' => 'Usage lesson',
            'authorid' => get_admin()->id,
            'courseid' => $course->id,
            'visible' => 2,
            'editable' => 2,
        ]);

        $this->assertSame([], lessons::get_lesson_usage($lessonid));

        $activity = $generator->create_module('mootyper', ['course' => $course->id]);
        $otheractivity = $generator->create_module('mootyper', ['course' => $othercourse->id]);
        $generator->create_module('mootyper', ['course' => $course->id]);
        $DB->set_field('mootyper', 'lesson', $lessonid, ['id' => $activity->id]);
        $usage = lessons::get_lesson_usage($lessonid);
        $this->assertSame([(int)$activity->id], array_map('intval', array_keys($usage)));
        $this->assertEquals($activity->cmid, $usage[$activity->id]->cmid);
        $this->assertSame(0, $usage[$activity->id]->results);

        $DB->set_field('mootyper', 'lesson', $lessonid, ['id' => $otheractivity->id]);
        foreach ([$otheractivity->id, $otheractivity->id, $activity->id] as $attemptid => $mootyperid) {
            $DB->insert_record('mootyper_grades', (object)[
                'mootyper' => $mootyperid,
                'userid' => get_admin()->id,
                'attemptid' => $attemptid + 1,
            ]);
        }
        $usage = lessons::get_lesson_usage($lessonid);
        $this->assertCount(2, $usage);
        $this->assertSame(1, $usage[$activity->id]->results);
        $this->assertSame(2, $usage[$otheractivity->id]->results);
    }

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

    /**
     * Moving in both directions keeps IDs and contents with their exercise and renumbers titles.
     */
    public function test_move_exercise(): void {
        global $DB;
        $this->resetAfterTest();
        $lessonid = $DB->insert_record('mootyper_lessons', (object)[
            'lessonname' => 'Move test',
            'authorid' => 0,
            'visible' => 0,
            'editable' => 0,
        ]);
        $ids = [];
        foreach (
            [
                [3, '3 Third', 'third'],
                [1, '1 First', 'first'],
                [2, '2 Second\nline', 'second'],
            ] as [$number, $name, $text]
        ) {
            $ids[$number] = $DB->insert_record('mootyper_exercises', (object)[
                'lesson' => $lessonid,
                'snumber' => $number,
                'exercisename' => $name,
                'texttotype' => $text,
                'dictationdata' => '<p>' . $text . '</p>',
                'dictationdataformat' => FORMAT_HTML,
            ]);
        }

        lessons::move_exercise($lessonid, $ids[3], 'up');
        $exercises = array_values($DB->get_records('mootyper_exercises', ['lesson' => $lessonid], 'snumber'));
        $this->assertEquals([$ids[1], $ids[3], $ids[2]], array_column($exercises, 'id'));
        $this->assertEquals([1, 2, 3], array_column($exercises, 'snumber'));
        $this->assertSame(['1 First', '2 Third', '3 Second\nline'], array_column($exercises, 'exercisename'));
        $this->assertSame(['first', 'third', 'second'], array_column($exercises, 'texttotype'));
        $this->assertSame(['<p>first</p>', '<p>third</p>', '<p>second</p>'], array_column($exercises, 'dictationdata'));
        $this->assertEquals([$ids[1], $ids[3], $ids[2]], array_column(lessons::get_exercises_by_lesson($lessonid), 'id'));

        lessons::move_exercise($lessonid, $ids[3], 'down');
        $exercises = array_values($DB->get_records('mootyper_exercises', ['lesson' => $lessonid], 'snumber'));
        $this->assertEquals([$ids[1], $ids[2], $ids[3]], array_column($exercises, 'id'));
        $this->assertSame(['1 First', '2 Second\nline', '3 Third'], array_column($exercises, 'exercisename'));
    }

    /**
     * A stale boundary move and an exercise from another lesson must not change the order.
     */
    public function test_move_exercise_rejects_invalid_requests(): void {
        global $DB;
        $this->resetAfterTest();
        $firstlesson = $DB->insert_record('mootyper_lessons', (object)[
            'lessonname' => 'First lesson', 'authorid' => 0, 'visible' => 0, 'editable' => 0,
        ]);
        $secondlesson = $DB->insert_record('mootyper_lessons', (object)[
            'lessonname' => 'Second lesson', 'authorid' => 0, 'visible' => 0, 'editable' => 0,
        ]);
        $exerciseid = $DB->insert_record('mootyper_exercises', (object)[
            'lesson' => $firstlesson, 'snumber' => 1, 'exercisename' => '1 Only', 'texttotype' => 'only',
        ]);

        $invalidmoves = [[$firstlesson, 'up'], [$firstlesson, 'down'], [$firstlesson, 'sideways'], [$secondlesson, 'up']];
        foreach ($invalidmoves as [$lessonid, $direction]) {
            try {
                lessons::move_exercise($lessonid, $exerciseid, $direction);
                $this->fail('Invalid move should be rejected');
            } catch (\moodle_exception $exception) {
                $this->assertContains($exception->errorcode, ['listcantmoveup', 'listcantmovedown', 'invalidaccess']);
            }
        }
        $exercise = $DB->get_record('mootyper_exercises', ['id' => $exerciseid], '*', MUST_EXIST);
        $this->assertEquals(1, $exercise->snumber);
        $this->assertSame('1 Only', $exercise->exercisename);
    }
}
