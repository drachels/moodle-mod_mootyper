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
 * Tests for site-wide dictation media and its lesson file export format (MooTyper_1588).
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(dictation::class)]
final class dictation_test extends \advanced_testcase {
    /**
     * Add an exercise to the starter lesson.
     *
     * @param string $dictation
     * @return \stdClass
     */
    private function add_exercise(string $dictation = ''): \stdClass {
        global $DB;
        $lessonid = $DB->get_field('mootyper_lessons', 'id', ['lessonname' => catalog::STARTER_LESSON], MUST_EXIST);
        $exercise = (object)[
            'texttotype' => 'abc',
            'exercisename' => 'Test',
            'lesson' => $lessonid,
            'snumber' => 99,
            'dictationdata' => $dictation,
            'dictationdataformat' => FORMAT_HTML,
        ];
        $exercise->id = $DB->insert_record('mootyper_exercises', $exercise);
        return $exercise;
    }

    /**
     * Store a file in a context's dictation area.
     *
     * @param int $contextid
     * @param int $itemid
     * @param string $filename
     * @param string $content
     */
    private function add_file(int $contextid, int $itemid, string $filename, string $content): void {
        get_file_storage()->create_file_from_string([
            'contextid' => $contextid,
            'component' => dictation::COMPONENT,
            'filearea' => dictation::FILEAREA,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Exported dictation text and uploaded files are read back unchanged.
     */
    public function test_export_and_parse_round_trip(): void {
        $this->resetAfterTest();
        $text = '<p><audio controls><source src="@@PLUGINFILE@@/word%20one.ogg"></audio></p>';
        $exercise = $this->add_exercise($text);
        $content = random_bytes(500) . '*/**/';
        dictation::save_files($exercise->id, ['word one.ogg' => $content]);

        $block = dictation::export_block($exercise);
        $this->assertStringNotContainsString('/**/', explode('/*dictationfile', $block, 2)[1]);

        $parsed = dictation::parse_name_part("Test\n" . $block . "\n");
        $this->assertSame('Test', $parsed->exercisename);
        $this->assertSame($text, $parsed->dictationdata);
        $this->assertSame((int)FORMAT_HTML, $parsed->dictationdataformat);
        $this->assertSame(['word one.ogg' => $content], $parsed->files);
        $this->assertFalse(dictation::differs($exercise, $parsed));

        $parsed->files['word one.ogg'] = 'changed';
        $this->assertTrue(dictation::differs($exercise, $parsed));
    }

    /**
     * Exercises without dictation export as before, and old lesson files never replace stored dictation.
     */
    public function test_no_dictation_keeps_old_format(): void {
        $this->resetAfterTest();
        $this->assertSame('', dictation::export_block($this->add_exercise()));

        $parsed = dictation::parse_name_part("Old name\n");
        $this->assertSame('Old name', $parsed->exercisename);
        $this->assertNull($parsed->dictationdata);
        $this->assertFalse(dictation::differs($this->add_exercise('<p>Spoken text period.</p>'), $parsed));
    }

    /**
     * Exercise states on the destination site.
     *
     * @return array
     */
    public static function restore_recordings_provider(): array {
        return [
            'new exercise' => [null],
            'reuse exercise without dictation' => [''],
            'replace existing dictation' => ['<audio controls src="@@PLUGINFILE@@/recording.ogg"></audio>'],
        ];
    }

    /**
     * Restoring a recording restores both the file and the exercise reference needed to play it.
     *
     * @param string|null $existingdictation Dictation in the matching exercise, or null if no exercise exists.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('restore_recordings_provider')]
    public function test_restore_recordings(?string $existingdictation): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $target = $generator->create_course();
        $text = '<audio controls src="@@PLUGINFILE@@/recording.ogg"></audio>'
            . '<video controls src="@@PLUGINFILE@@/recording.webm"></video>';
        $exercise = $this->add_exercise($text);
        $files = ['recording.ogg' => 'audio bytes', 'recording.webm' => 'video bytes'];
        dictation::save_files($exercise->id, $files);
        $activity = $generator->create_module('mootyper', ['course' => $course->id]);
        $DB->update_record('mootyper', (object)[
            'id' => $activity->id,
            'lesson' => $exercise->lesson,
            'exercise' => $exercise->id,
            'isexam' => 1,
        ]);

        $backup = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $activity->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
        );
        $backupid = $backup->get_backupid();
        $path = $backup->get_plan()->get_basepath();
        $backup->execute_plan();
        $archive = $backup->get_results()['backup_destination'];
        $backup->destroy();

        // Remove the source files and exercise so that restore must use the archive and remap the item ID.
        dictation::delete_files($exercise->id);
        $DB->delete_records('mootyper_exercises', ['id' => $exercise->id]);
        $existing = $existingdictation === null ? null : $this->add_exercise($existingdictation);
        if ($existingdictation) {
            dictation::save_files($existing->id, ['recording.ogg' => 'existing audio bytes', 'old.ogg' => 'old']);
        }
        $this->assertNotEmpty($archive->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $path));
        $restore = new \restore_controller(
            $backupid,
            $target->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING,
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();

        $restoredexercise = $DB->get_record('mootyper_exercises', [
            'lesson' => $exercise->lesson,
            'snumber' => $exercise->snumber,
        ], '*', MUST_EXIST);
        $this->assertNotEquals($exercise->id, $restoredexercise->id);
        if ($existing) {
            $this->assertEquals($existing->id, $restoredexercise->id);
        }
        $this->assertSame($text, $restoredexercise->dictationdata);
        $this->assertEquals(FORMAT_HTML, $restoredexercise->dictationdataformat);
        $restoredfiles = array_map(fn($file) => $file->get_content(), dictation::get_files($restoredexercise->id));
        ksort($restoredfiles);
        $this->assertSame($files, $restoredfiles);
        $restoredactivity = $DB->get_record('mootyper', ['course' => $target->id], '*', MUST_EXIST);
        $this->assertEquals($restoredexercise->id, $restoredactivity->exercise);
    }

    /**
     * Copies kept by activities are merged into one site-wide copy, newest first, and orphans are removed.
     */
    public function test_move_to_site_storage(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $first = \context_module::instance($this->getDataGenerator()->create_module('mootyper', ['course' => $course])->cmid);
        $second = \context_module::instance($this->getDataGenerator()->create_module('mootyper', ['course' => $course])->cmid);
        $exercise = $this->add_exercise('<p>@@PLUGINFILE@@/a.ogg</p>');

        $this->add_file($first->id, $exercise->id, 'a.ogg', 'old');
        $this->waitForSecond();
        $this->add_file($second->id, $exercise->id, 'a.ogg', 'new');
        $this->add_file($second->id, $exercise->id + 1000, 'orphan.ogg', 'x');

        $this->assertSame(1, dictation::move_to_site_storage());
        $this->assertSame('new', dictation::get_file($exercise->id, '/', 'a.ogg')->get_content());
        $fs = get_file_storage();
        $this->assertTrue($fs->is_area_empty($first->id, dictation::COMPONENT, dictation::FILEAREA));
        $this->assertTrue($fs->is_area_empty($second->id, dictation::COMPONENT, dictation::FILEAREA));
        $this->assertTrue($fs->is_area_empty(
            dictation::get_storage_context()->id,
            dictation::COMPONENT,
            dictation::FILEAREA,
            $exercise->id + 1000
        ));

        dictation::delete_files($exercise->id);
        $this->assertNull(dictation::get_file($exercise->id, '/', 'a.ogg'));
    }
}
