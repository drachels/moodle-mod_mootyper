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
 * Lesson and keyboard layout files bundled with MooTyper, and which of them are installed.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_mootyper\local;

/**
 * Lists, installs and updates the lessons/*.txt and layouts/*.php files an admin chooses.
 *
 * Nothing here runs automatically except install_starter_items() on a fresh install.
 * Removed items are recorded so that files restored by an upgrade are not offered as new.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalog {
    /** @var string Item type for lessons in mootyper_removed. */
    public const TYPE_LESSON = 'lesson';

    /** @var string Item type for keyboard layouts in mootyper_removed. */
    public const TYPE_LAYOUT = 'layout';

    /** @var string Layout installed on a fresh install; matches default_defaultlayout_filenamewithoutfiletype. */
    public const STARTER_LAYOUT = 'English(USV5)';

    /** @var string Lesson installed on a fresh install. */
    public const STARTER_LESSON = 'EN_Lesson_01_asdfjkl;';

    /**
     * Get the lesson files in mod/mootyper/lessons.
     *
     * @return array lesson name => file name
     */
    public static function get_lesson_files(): array {
        global $CFG;
        return self::scan_dir($CFG->dirroot . '/mod/mootyper/lessons', 'txt');
    }

    /**
     * Get the keyboard layout files in mod/mootyper/layouts.
     *
     * @return array layout name => file name
     */
    public static function get_layout_files(): array {
        global $CFG;
        return self::scan_dir($CFG->dirroot . '/mod/mootyper/layouts', 'php');
    }

    /**
     * List the files in a directory that have the given extension.
     *
     * @param string $dir
     * @param string $extension
     * @return array name without extension => file name, naturally sorted
     */
    private static function scan_dir(string $dir, string $extension): array {
        $files = [];
        foreach (scandir($dir) ?: [] as $filename) {
            $periodpos = strrpos($filename, '.');
            // Skip names without an extension and hidden files such as .DS_Store.
            if (!$periodpos || substr($filename, $periodpos + 1) !== $extension || !is_file($dir . '/' . $filename)) {
                continue;
            }
            $name = substr($filename, 0, $periodpos);
            if (keyboards::is_valid_layout_name($name)) {
                $files[$name] = $filename;
            }
        }
        \core_collator::ksort($files, \core_collator::SORT_NATURAL);
        return $files;
    }

    /**
     * Get the installed lessons.
     *
     * @return array lesson name => lowest lesson id with that name
     */
    public static function get_installed_lessons(): array {
        global $DB;
        return $DB->get_records_sql_menu(
            "SELECT lessonname, MIN(id) AS id
               FROM {mootyper_lessons}
           GROUP BY lessonname"
        );
    }

    /**
     * Get the installed layouts, using canonical names so renamed historical rows still match their files.
     *
     * @return array canonical layout name => true
     */
    public static function get_installed_layouts(): array {
        global $DB;
        $installed = [];
        foreach ($DB->get_fieldset_sql("SELECT name FROM {mootyper_layouts}") as $name) {
            $installed[keyboards::normalize_layout_name((string)$name)] = true;
        }
        return $installed;
    }

    /**
     * Get the removed items of one type.
     *
     * @param string $type TYPE_LESSON or TYPE_LAYOUT
     * @return array name => time removed
     */
    public static function get_removed(string $type): array {
        global $DB;
        return $DB->get_records_menu('mootyper_removed', ['itemtype' => $type], '', 'name, timeremoved') ?: [];
    }

    /**
     * Remember that an admin or teacher removed a lesson or layout.
     *
     * @param string $type TYPE_LESSON or TYPE_LAYOUT
     * @param string $name lesson or layout name
     */
    public static function record_removed(string $type, string $name): void {
        global $DB;
        if ($name === '') {
            return;
        }
        self::clear_removed($type, $name);
        $DB->insert_record('mootyper_removed', (object)[
            'itemtype' => $type,
            'name' => \core_text::substr($name, 0, 255),
            'timeremoved' => time(),
        ]);
    }

    /**
     * Forget that an item was removed, because it has been installed again.
     *
     * @param string $type TYPE_LESSON or TYPE_LAYOUT
     * @param string $name lesson or layout name
     */
    public static function clear_removed(string $type, string $name): void {
        global $DB;
        $DB->delete_records('mootyper_removed', ['itemtype' => $type, 'name' => $name]);
    }

    /**
     * Work out which bundled lessons and layouts can be installed or updated.
     *
     * @param bool $includechanges also compare installed lessons with their files (reads every lesson file)
     * @return \stdClass with arrays newlessons, removedlessons, changedlessons, newlayouts and removedlayouts.
     *     New and removed arrays are name => file name. Changed lessons are name => object with
     *     filename, lessonid, added and updated. Removed items are only those not installed again.
     */
    public static function get_available(bool $includechanges = true): \stdClass {
        $result = (object)[
            'newlessons' => [],
            'removedlessons' => [],
            'changedlessons' => [],
            'newlayouts' => [],
            'removedlayouts' => [],
        ];

        $lessonfiles = self::get_lesson_files();
        $installedlessons = self::get_installed_lessons();
        $removedlessons = self::get_removed(self::TYPE_LESSON);
        foreach ($lessonfiles as $name => $filename) {
            if (isset($installedlessons[$name])) {
                continue;
            }
            if (isset($removedlessons[$name])) {
                $result->removedlessons[$name] = $filename;
            } else {
                $result->newlessons[$name] = $filename;
            }
        }

        $installedlayouts = self::get_installed_layouts();
        $removedlayouts = self::get_removed(self::TYPE_LAYOUT);
        foreach (self::get_layout_files() as $name => $filename) {
            if (isset($installedlayouts[keyboards::normalize_layout_name($name)])) {
                continue;
            }
            if (isset($removedlayouts[$name])) {
                $result->removedlayouts[$name] = $filename;
            } else {
                $result->newlayouts[$name] = $filename;
            }
        }

        if ($includechanges) {
            $result->changedlessons = self::get_changed_lessons($lessonfiles, $installedlessons);
        }
        return $result;
    }

    /**
     * Find installed lessons whose file has new or different exercises.
     *
     * @param array $lessonfiles lesson name => file name
     * @param array $installedlessons lesson name => lesson id
     * @return array lesson name => object with filename, lessonid, added and updated
     */
    private static function get_changed_lessons(array $lessonfiles, array $installedlessons): array {
        global $DB;
        $lessonids = array_intersect_key($installedlessons, $lessonfiles);
        if (!$lessonids) {
            return [];
        }

        $existing = [];
        foreach (array_chunk(array_values($lessonids), 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $rs = $DB->get_recordset_select(
                'mootyper_exercises',
                "lesson $insql",
                $params,
                'lesson, snumber, id',
                'id, lesson, snumber, exercisename, texttotype, dictationdata, dictationdataformat'
            );
            foreach ($rs as $record) {
                if (!isset($existing[$record->lesson][$record->snumber])) {
                    $existing[$record->lesson][$record->snumber] = $record;
                }
            }
            $rs->close();
        }

        $changed = [];
        foreach ($lessonids as $name => $lessonid) {
            $diff = self::diff_lesson(self::parse_lesson_file($lessonfiles[$name]), $existing[$lessonid] ?? []);
            if ($diff->added || $diff->updated) {
                $changed[$name] = (object)[
                    'filename' => $lessonfiles[$name],
                    'lessonid' => (int)$lessonid,
                    'added' => $diff->added,
                    'updated' => $diff->updated,
                ];
            }
        }
        return $changed;
    }

    /**
     * Compare the exercises in a lesson file with the stored exercises.
     *
     * A lesson that has more exercises than its file was split or extended on this site, so the
     * file no longer describes it. It is reported as unchanged so that it can never be overwritten.
     *
     * @param array $fileexercises from parse_lesson_file()
     * @param array $stored snumber => mootyper_exercises record
     * @return \stdClass with added and updated counts, and the records to insert and update
     */
    private static function diff_lesson(array $fileexercises, array $stored): \stdClass {
        $diff = (object)['added' => 0, 'updated' => 0, 'inserts' => [], 'updates' => []];
        if (count($stored) > count($fileexercises)) {
            return $diff;
        }
        foreach ($fileexercises as $exercise) {
            $record = $stored[$exercise->snumber] ?? null;
            if (!$record) {
                $diff->added++;
                $diff->inserts[] = $exercise;
            } else if (
                trim((string)$record->exercisename) !== $exercise->exercisename
                || self::comparable_text((string)$record->texttotype) !== self::comparable_text($exercise->texttotype)
                || dictation::differs($record, $exercise)
            ) {
                $diff->updated++;
                $update = (object)[
                    'id' => $record->id,
                    'exercisename' => $exercise->exercisename,
                    'texttotype' => $exercise->texttotype,
                ];
                if ($exercise->dictationdata !== null) {
                    $update->dictationdata = $exercise->dictationdata;
                    $update->dictationdataformat = $exercise->dictationdataformat;
                    $update->files = $exercise->files;
                }
                $diff->updates[] = $update;
            }
        }
        return $diff;
    }

    /**
     * Normalise exercise text for comparison.
     *
     * Installs store line breaks as a literal \n, but imports before 5.3.0 stored real line breaks.
     *
     * @param string $text
     * @return string
     */
    private static function comparable_text(string $text): string {
        return trim(str_replace(['\n', "\r\n", "\r"], "\n", $text));
    }

    /**
     * Split a lesson file into its exercises.
     *
     * Exercises are separated by the four-character marker slash, star, star, slash, and each
     * exercise text is followed by its name in the same way. A dictation block may follow the name;
     * see dictation::export_block().
     *
     * @param string $filename file name in mod/mootyper/lessons
     * @return array of objects with snumber, exercisename, texttotype (line breaks stored as a literal \n),
     *     dictationdata, dictationdataformat and files (file name => content)
     */
    public static function parse_lesson_file(string $filename): array {
        global $CFG;
        $data = file_get_contents($CFG->dirroot . '/mod/mootyper/lessons/' . $filename);
        if ($data === false) {
            return [];
        }
        $parts = explode('/**/', trim($data));
        $exercises = [];
        for ($j = 0; $j < count($parts); $j += 2) {
            $text = trim($parts[$j]);
            if ($text === '' && !isset($parts[$j + 1])) {
                continue;
            }
            $namepart = dictation::parse_name_part($parts[$j + 1] ?? '');
            $exercises[] = (object)[
                'snumber' => $j / 2 + 1,
                'exercisename' => $namepart->exercisename,
                'texttotype' => str_replace("\n", '\n', $text),
                'dictationdata' => $namepart->dictationdata,
                'dictationdataformat' => $namepart->dictationdataformat,
                'files' => $namepart->files,
            ];
        }
        return $exercises;
    }

    /**
     * Install a lesson file as a new lesson that every teacher can use.
     *
     * @param string $filename file name in mod/mootyper/lessons
     * @param int $userid author of the lesson
     * @return int new lesson id
     */
    public static function install_lesson(string $filename, int $userid): int {
        global $DB;
        $name = substr($filename, 0, strrpos($filename, '.'));
        $transaction = $DB->start_delegated_transaction();
        $lessonid = (int)$DB->insert_record('mootyper_lessons', (object)[
            'lessonname' => $name,
            'authorid' => $userid,
            'visible' => 0,
            'editable' => 2,
        ]);
        foreach (self::parse_lesson_file($filename) as $exercise) {
            self::insert_exercise($exercise, $lessonid);
        }
        self::clear_removed(self::TYPE_LESSON, $name);
        $transaction->allow_commit();
        return $lessonid;
    }

    /**
     * Update an installed lesson from its file: add new exercises and replace changed ones.
     *
     * @param string $filename file name in mod/mootyper/lessons
     * @param int $lessonid installed lesson id
     * @return \stdClass with added and updated counts
     */
    public static function update_lesson(string $filename, int $lessonid): \stdClass {
        global $DB;
        $stored = [];
        $records = $DB->get_records(
            'mootyper_exercises',
            ['lesson' => $lessonid],
            'snumber, id',
            'id, snumber, exercisename, texttotype, dictationdata, dictationdataformat'
        );
        foreach ($records as $record) {
            if (!isset($stored[$record->snumber])) {
                $stored[$record->snumber] = $record;
            }
        }
        $diff = self::diff_lesson(self::parse_lesson_file($filename), $stored);

        $transaction = $DB->start_delegated_transaction();
        foreach ($diff->inserts as $exercise) {
            self::insert_exercise($exercise, $lessonid);
        }
        foreach ($diff->updates as $update) {
            $files = $update->files ?? null;
            unset($update->files);
            $DB->update_record('mootyper_exercises', $update);
            if ($files !== null) {
                dictation::save_files((int)$update->id, $files);
            }
        }
        $transaction->allow_commit();
        return (object)['added' => $diff->added, 'updated' => $diff->updated];
    }

    /**
     * Add an exercise from a lesson file, with its dictation files.
     *
     * @param \stdClass $exercise from parse_lesson_file()
     * @param int $lessonid
     */
    private static function insert_exercise(\stdClass $exercise, int $lessonid): void {
        global $DB;
        $files = $exercise->files;
        unset($exercise->files);
        $exercise->lesson = $lessonid;
        $exerciseid = (int)$DB->insert_record('mootyper_exercises', $exercise);
        if ($files) {
            dictation::save_files($exerciseid, $files);
        }
    }

    /**
     * Install a keyboard layout.
     *
     * @param string $name layout name, the layout file name without .php
     * @return int new layout id
     */
    public static function install_layout(string $name): int {
        global $DB;
        $layoutid = (int)$DB->insert_record('mootyper_layouts', (object)['name' => $name]);
        self::clear_removed(self::TYPE_LAYOUT, $name);
        return $layoutid;
    }

    /**
     * Install the starter layout and lesson on a fresh install, so the first activity can be set up.
     *
     * @param int $userid author of the starter lesson
     */
    public static function install_starter_items(int $userid): void {
        $available = self::get_available(false);
        if (isset($available->newlayouts[self::STARTER_LAYOUT])) {
            $layoutid = self::install_layout(self::STARTER_LAYOUT);
            set_config('defaultlayout', $layoutid, 'mod_mootyper');
        }
        if (isset($available->newlessons[self::STARTER_LESSON])) {
            self::install_lesson($available->newlessons[self::STARTER_LESSON], $userid);
        }
    }

    /**
     * After an upgrade, tell the admin how many new lessons and layouts can be installed.
     */
    public static function output_upgrade_notice(): void {
        global $OUTPUT;
        $available = self::get_available();
        $a = (object)[
            'lessons' => count($available->newlessons),
            'layouts' => count($available->newlayouts),
            'changed' => count($available->changedlessons),
        ];
        if (!$a->lessons && !$a->layouts && !$a->changed) {
            return;
        }
        $url = new \moodle_url('/mod/mootyper/lsnimport.php');
        $message = get_string('importavailable', 'mootyper', $a);
        if (CLI_SCRIPT) {
            mtrace($message . ' ' . $url->out(false));
        } else {
            echo $OUTPUT->notification(
                $message . ' ' . \html_writer::link($url, get_string('lsnimport', 'mootyper')),
                \core\output\notification::NOTIFY_INFO
            );
        }
    }
}
