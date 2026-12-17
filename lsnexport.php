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
 * This file is used to export lessons in the lesson format.
 *
 * This file is called from exercises.php when you click on the download icon.
 * It does pop-up a confirmation to export message.
 *
 * @package    mod_mootyper
 * @copyright  2016 AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

use mod_mootyper\event\lesson_exported;
use mod_mootyper\local\dictation;

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

global $CFG, $DB, $USER;

$id = required_param('id', PARAM_INT); // Course-module ID.
$lsn = required_param('lsn', PARAM_INT); // Lesson ID to download.

$cm = get_coursemodule_from_id('mootyper', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
require_login($course, true, $cm);
/** @var context $context */
$context = context_module::instance($cm->id);
require_capability('mod/mootyper:aftersetup', $context);

$data = new StdClass();
$data->mootyper = $id;

$params = ['lessonid' => $lsn];
// Get name of lesson to export based on incoming lesson id.
$sql = "SELECT lessonname
        FROM {mootyper_lessons}
    WHERE id = :lessonid";
// 20200613 Changed $sql to use $params.
$fname = $DB->get_record_sql($sql, $params, MUST_EXIST);
$filename = $fname->lessonname;

// Check to see if we need GMT added to filename based on lesson export filename setting.
if (get_config('mod_mootyper', 'lesson_export_filename')) {
    $filename .= '_' . gmdate("Ymd_Hi") . 'GMT';
}
$filename .= '.txt';

header('Content-Type: text/plain;charset=utf-8');
header('Content-Disposition: attachement; filename="' . $filename . '";');
header("Pragma: no-cache");
header("Expires: 0");
$f = fopen('php://output', 'w');

// Exercises are written in order as text, a break indicator, then the name, with a break indicator
// between exercises. MooTyper_1588: an exercise with dictation adds a dictation block after its name,
// including any uploaded media as base64.
$exercises = $DB->get_records(
    'mootyper_exercises',
    ['lesson' => $lsn],
    'snumber, id',
    'id, texttotype, exercisename, dictationdata, dictationdataformat'
);
$entries = [];
foreach ($exercises as $exercise) {
    $entry = $exercise->texttotype . chr(10) . '/**/' . chr(10) . $exercise->exercisename . chr(10);
    $block = dictation::export_block($exercise);
    if ($block !== '') {
        $entry .= $block . chr(10);
    }
    $entries[] = $entry;
}
fwrite($f, implode('/**/' . chr(10), $entries));
fclose($f);

// Trigger lesson_export event.
$params = [
    'objectid' => $data->mootyper,
    'context' => $context,
    'other' => $filename,
];
$event = lesson_exported::create($params);
$event->trigger();

return;
