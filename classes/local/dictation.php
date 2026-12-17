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

use context_system;

/**
 * Site-wide storage and lesson file export/import of exercise dictation media.
 *
 * Lessons and exercises are shared by every MooTyper activity, so uploaded dictation media is stored
 * once per exercise in the system context (component mod_mootyper, file area dictationdata, item id =
 * exercise id). Pages still link to it through the viewing activity's context, so pluginfile access
 * keeps the activity login check.
 *
 * @package    mod_mootyper
 * @copyright  2016 AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dictation {
    /** @var string File component. */
    const COMPONENT = 'mod_mootyper';
    /** @var string File area, item id is the exercise id. */
    const FILEAREA = 'dictationdata';
    /** @var string Start of the dictation block in a lesson file. */
    const BLOCK_START = '/*dictation';
    /** @var string End of the dictation block in a lesson file. */
    const BLOCK_END = '/*/dictation*/';
    /** @var string Start of an embedded file in the dictation block. */
    const FILE_START = '/*dictationfile';
    /** @var string End of an embedded file in the dictation block. */
    const FILE_END = '/*/dictationfile*/';

    /**
     * The context that stores dictation media.
     *
     * @return context_system
     */
    public static function get_storage_context(): context_system {
        return context_system::instance();
    }

    /**
     * Get the stored dictation files of an exercise.
     *
     * @param int $exerciseid
     * @return \stored_file[] file name => file
     */
    public static function get_files(int $exerciseid): array {
        $files = [];
        $fs = get_file_storage();
        $contextid = self::get_storage_context()->id;
        $area = $fs->get_area_files($contextid, self::COMPONENT, self::FILEAREA, $exerciseid, 'filename', false);
        foreach ($area as $file) {
            $files[$file->get_filename()] = $file;
        }
        return $files;
    }

    /**
     * Get one stored dictation file of an exercise.
     *
     * @param int $exerciseid
     * @param string $filepath
     * @param string $filename
     * @return \stored_file|null
     */
    public static function get_file(int $exerciseid, string $filepath, string $filename): ?\stored_file {
        $file = get_file_storage()->get_file(
            self::get_storage_context()->id,
            self::COMPONENT,
            self::FILEAREA,
            $exerciseid,
            $filepath,
            $filename
        );
        return ($file && !$file->is_directory()) ? $file : null;
    }

    /**
     * Delete the dictation files of an exercise.
     *
     * @param int $exerciseid
     */
    public static function delete_files(int $exerciseid): void {
        get_file_storage()->delete_area_files(self::get_storage_context()->id, self::COMPONENT, self::FILEAREA, $exerciseid);
    }

    /**
     * Move dictation files stored in activity contexts to the site-wide storage.
     *
     * Before MooTyper_1588 each activity kept its own copy, and restoring a course copied them again.
     * When the same file name exists more than once for an exercise, the most recently changed copy is
     * kept. Files of exercises that no longer exist are deleted.
     *
     * @param int|null $contextid only move files from this module context, or null for all
     * @return int number of files moved to the site-wide storage
     */
    public static function move_to_site_storage(?int $contextid = null): int {
        global $DB;
        $fs = get_file_storage();
        $syscontextid = self::get_storage_context()->id;

        $params = ['component' => self::COMPONENT, 'filearea' => self::FILEAREA, 'syscontextid' => $syscontextid];
        $where = 'component = :component AND filearea = :filearea AND contextid <> :syscontextid';
        if ($contextid !== null) {
            $where .= ' AND contextid = :contextid';
            $params['contextid'] = $contextid;
        }
        $records = $DB->get_records_select('files', $where, $params, 'timemodified DESC, id DESC');

        $moved = 0;
        $contextitems = [];
        foreach ($records as $record) {
            $contextitems[$record->contextid][$record->itemid] = true;
            if ($record->filename === '.') {
                continue;
            }
            $file = $fs->get_file_by_id($record->id);
            $exists = $DB->record_exists('mootyper_exercises', ['id' => $record->itemid]);
            if (
                $exists && !$fs->file_exists(
                    $syscontextid,
                    self::COMPONENT,
                    self::FILEAREA,
                    $record->itemid,
                    $record->filepath,
                    $record->filename
                )
            ) {
                $fs->create_file_from_storedfile(['contextid' => $syscontextid], $file);
                $moved++;
            }
        }
        foreach ($contextitems as $oldcontextid => $itemids) {
            foreach (array_keys($itemids) as $itemid) {
                $fs->delete_area_files($oldcontextid, self::COMPONENT, self::FILEAREA, $itemid);
            }
        }
        return $moved;
    }

    /**
     * Build the dictation block written after an exercise name in a lesson file.
     *
     * The block holds the dictation text and format, followed by each uploaded file as base64.
     * Exercises without dictation return an empty string, so their lesson files are unchanged.
     *
     * @param \stdClass $exercise with id, dictationdata and dictationdataformat
     * @return string
     */
    public static function export_block(\stdClass $exercise): string {
        $text = trim((string)($exercise->dictationdata ?? ''));
        if ($text === '') {
            return '';
        }
        $format = (int)($exercise->dictationdataformat ?? FORMAT_HTML);
        $block = self::BLOCK_START . ' format=' . $format . '*/' . "\n" . $text . "\n";
        if (!empty($exercise->id) && strpos($text, '@@PLUGINFILE@@') !== false) {
            foreach (self::get_files((int)$exercise->id) as $filename => $file) {
                $block .= self::FILE_START . ' name=' . rawurlencode($filename) . '*/' . "\n"
                    . chunk_split(base64_encode($file->get_content()), 76, "\n")
                    . self::FILE_END . "\n";
            }
        }
        return $block . self::BLOCK_END;
    }

    /**
     * Split the part of a lesson file that follows the exercise text into its name and dictation.
     *
     * @param string $part the exercise name, optionally followed by a dictation block
     * @return \stdClass with exercisename, dictationdata, dictationdataformat and files (name => content)
     */
    public static function parse_name_part(string $part): \stdClass {
        $result = (object)['exercisename' => trim($part), 'dictationdata' => null, 'dictationdataformat' => 0, 'files' => []];
        $start = strpos($part, self::BLOCK_START . ' ');
        if ($start === false) {
            return $result;
        }
        $result->exercisename = trim(substr($part, 0, $start));
        $block = substr($part, $start);
        if (!preg_match('~^/\*dictation format=(\d+)\*/\R~', $block, $header)) {
            return $result;
        }
        $body = substr($block, strlen($header[0]));
        $end = strrpos($body, self::BLOCK_END);
        if ($end !== false) {
            $body = substr($body, 0, $end);
        }

        $filestart = strpos($body, self::FILE_START . ' ');
        $text = $filestart === false ? $body : substr($body, 0, $filestart);
        if ($filestart !== false) {
            preg_match_all(
                '~/\*dictationfile name=([^*\r\n]+)\*/\R(.*?)/\*/dictationfile\*/~s',
                substr($body, $filestart),
                $matches,
                PREG_SET_ORDER
            );
            foreach ($matches as $match) {
                $filename = clean_param(rawurldecode(trim($match[1])), PARAM_FILE);
                $content = base64_decode(preg_replace('~\s+~', '', $match[2]), true);
                if ($filename !== '' && $content !== false) {
                    $result->files[$filename] = $content;
                }
            }
        }
        $result->dictationdata = trim($text);
        $result->dictationdataformat = (int)$header[1];
        return $result;
    }

    /**
     * Replace the stored dictation files of an exercise with those from a lesson file.
     *
     * @param int $exerciseid
     * @param array $files file name => content
     */
    public static function save_files(int $exerciseid, array $files): void {
        $fs = get_file_storage();
        self::delete_files($exerciseid);
        foreach ($files as $filename => $content) {
            $fs->create_file_from_string([
                'contextid' => self::get_storage_context()->id,
                'component' => self::COMPONENT,
                'filearea' => self::FILEAREA,
                'itemid' => $exerciseid,
                'filepath' => '/',
                'filename' => $filename,
            ], $content);
        }
    }

    /**
     * Check whether an exercise's stored dictation differs from the one in a lesson file.
     *
     * A file exercise without dictation never differs, so updating from it keeps the stored dictation.
     *
     * @param \stdClass $record stored exercise with id, dictationdata and dictationdataformat
     * @param \stdClass $parsed exercise from a lesson file
     * @return bool
     */
    public static function differs(\stdClass $record, \stdClass $parsed): bool {
        $filetext = trim((string)($parsed->dictationdata ?? ''));
        if ($filetext === '') {
            // Lesson files without a dictation block (all files before 5.3.1) leave dictation unchanged.
            return false;
        }
        if (trim((string)($record->dictationdata ?? '')) !== $filetext) {
            return true;
        }
        if ((int)$record->dictationdataformat !== (int)$parsed->dictationdataformat) {
            return true;
        }
        $stored = [];
        foreach (self::get_files((int)$record->id) as $filename => $file) {
            $stored[$filename] = $file->get_contenthash();
        }
        $incoming = array_map('sha1', $parsed->files ?? []);
        ksort($stored);
        ksort($incoming);
        return $stored !== $incoming;
    }
}
