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
 * Tests for choosing which bundled lessons and keyboard layouts are installed.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(catalog::class)]
final class catalog_test extends \advanced_testcase {
    /** @var string a bundled lesson that a new site does not install */
    private const OTHER_LESSON = 'FR_Lesson_01_qsdfjklm';

    /**
     * A new site gets only the starter items, and everything else is offered but not installed.
     */
    public function test_install_adds_only_starter_items(): void {
        global $DB;
        $this->resetAfterTest();

        $this->assertSame(
            [catalog::STARTER_LAYOUT],
            array_values($DB->get_fieldset_select('mootyper_layouts', 'name', '1 = 1'))
        );
        $this->assertSame(
            [catalog::STARTER_LESSON],
            array_values($DB->get_fieldset_select('mootyper_lessons', 'lessonname', '1 = 1'))
        );

        $available = catalog::get_available(true);
        $this->assertCount(count(catalog::get_lesson_files()) - 1, $available->newlessons);
        $this->assertCount(count(catalog::get_layout_files()) - 1, $available->newlayouts);
        $this->assertArrayHasKey(self::OTHER_LESSON, $available->newlessons);
        $this->assertArrayNotHasKey(catalog::STARTER_LESSON, $available->newlessons);
        $this->assertSame([], $available->changedlessons);
        $this->assertSame([], $available->removedlessons);
    }

    /**
     * A deleted item is listed separately from new items until it is installed again.
     */
    public function test_removed_items_are_listed_separately(): void {
        global $DB;
        $this->resetAfterTest();

        $DB->delete_records('mootyper_layouts', ['name' => catalog::STARTER_LAYOUT]);
        catalog::record_removed(catalog::TYPE_LAYOUT, catalog::STARTER_LAYOUT);
        catalog::record_removed(catalog::TYPE_LESSON, self::OTHER_LESSON);

        $available = catalog::get_available();
        $this->assertArrayHasKey(catalog::STARTER_LAYOUT, $available->removedlayouts);
        $this->assertArrayNotHasKey(catalog::STARTER_LAYOUT, $available->newlayouts);
        $this->assertArrayHasKey(self::OTHER_LESSON, $available->removedlessons);
        $this->assertArrayNotHasKey(self::OTHER_LESSON, $available->newlessons);

        catalog::install_layout(catalog::STARTER_LAYOUT);
        $available = catalog::get_available();
        $this->assertSame([], $available->removedlayouts);
        $this->assertArrayNotHasKey(catalog::STARTER_LAYOUT, $available->newlayouts);
        $this->assertSame([], catalog::get_removed(catalog::TYPE_LAYOUT));
    }

    /**
     * Changed and missing exercises are detected, and restored only when the update is run.
     */
    public function test_update_changed_lesson(): void {
        global $DB;
        $this->resetAfterTest();

        $lessonid = (int)$DB->get_field('mootyper_lessons', 'id', ['lessonname' => catalog::STARTER_LESSON]);
        $exercises = array_values($DB->get_records('mootyper_exercises', ['lesson' => $lessonid], 'snumber'));
        $DB->set_field('mootyper_exercises', 'texttotype', 'edited', ['id' => $exercises[0]->id]);
        $DB->delete_records('mootyper_exercises', ['id' => end($exercises)->id]);

        $changed = catalog::get_available(true)->changedlessons;
        $this->assertSame(1, $changed[catalog::STARTER_LESSON]->added);
        $this->assertSame(1, $changed[catalog::STARTER_LESSON]->updated);
        $this->assertSame('edited', $DB->get_field('mootyper_exercises', 'texttotype', ['id' => $exercises[0]->id]));

        $result = catalog::update_lesson($changed[catalog::STARTER_LESSON]->filename, $lessonid);
        $this->assertSame(1, $result->added);
        $this->assertSame(1, $result->updated);
        $this->assertSame(
            $exercises[0]->texttotype,
            $DB->get_field('mootyper_exercises', 'texttotype', ['id' => $exercises[0]->id])
        );
        $this->assertSame([], catalog::get_available(true)->changedlessons);
    }

    /**
     * A lesson with more exercises than its file no longer matches the file and is never offered for update.
     */
    public function test_extended_lesson_is_not_offered_for_update(): void {
        global $DB;
        $this->resetAfterTest();

        $lessonid = (int)$DB->get_field('mootyper_lessons', 'id', ['lessonname' => catalog::STARTER_LESSON]);
        $count = $DB->count_records('mootyper_exercises', ['lesson' => $lessonid]);
        $DB->set_field_select('mootyper_exercises', 'texttotype', 'edited', 'lesson = ?', [$lessonid]);
        $DB->insert_record('mootyper_exercises', (object)[
            'lesson' => $lessonid,
            'snumber' => $count + 1,
            'exercisename' => 'Extra',
            'texttotype' => 'extra',
        ]);

        $this->assertSame([], catalog::get_available(true)->changedlessons);
    }
}
