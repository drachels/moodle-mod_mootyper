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
 * This file is used to remove layouts.
 *
 * Called from layouts.php when clicking on icon to remove a layout.
 * Still under development.
 *
 * @package    mod_mootyper
 * @copyright  2011 Jaka Luthar (jaka.luthar@gmail.com)
 * @copyright  2016 onwards AL Rachels (drachels@drachels.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

use mod_mootyper\event\layout_deleted;
use mod_mootyper\local\catalog;
use mod_mootyper\local\keyboards;

// Changed to this newer format 20190301.
require(__DIR__ . '/../../config.php');

global $DB;
$id = required_param('id', PARAM_INT); // Course_module ID.
$kb = required_param('kb', PARAM_TEXT); // Name of the keyboard layout to delete.
$sesskey = required_param('sesskey', PARAM_ALPHANUM);

$cm = get_coursemodule_from_id('mootyper', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_sesskey();
/** @var context $systemcontext */
$systemcontext = context_system::instance();
require_capability('moodle/site:config', $systemcontext);
// 20220126 If we have a layout name, run the delete code.
if ($kb) {
    // 20220126 Search and retrieve the layout by name.
    $kbrecord = $DB->get_record('mootyper_layouts', ['name' => $kb], '*', MUST_EXIST);
    if (!keyboards::is_valid_layout_name((string)$kbrecord->name)) {
        throw new moodle_exception('invaliddata', 'error', '', null);
    }

    // 20261130 Refuse to delete a layout that activities still use, and list them so they can be switched.
    $usage = keyboards::get_layout_usage((int)$kbrecord->id);
    if ($usage) {
        $PAGE->set_url('/mod/mootyper/klrem.php', ['id' => $id, 'kb' => $kb]);
        $PAGE->set_title(get_string('loheading', 'mootyper'));
        $PAGE->set_heading($course->fullname);
        $items = [];
        foreach ($usage as $activity) {
            $label = get_string('layoutinuseactivity', 'mootyper', (object)[
                'course' => format_string($activity->coursename),
                'activity' => format_string($activity->name),
            ]);
            if ($activity->cmid) {
                $editurl = new moodle_url('/course/modedit.php', ['update' => $activity->cmid, 'return' => 1]);
                $items[] = html_writer::link($editurl, $label);
            } else {
                $items[] = $label;
            }
        }
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('loheading', 'mootyper'));
        echo $OUTPUT->notification(get_string('layoutinuse', 'mootyper', (object)[
            'layout' => s($kbrecord->name),
            'count' => count($usage),
        ]), \core\output\notification::NOTIFY_ERROR);
        echo html_writer::alist($items);
        echo html_writer::tag('p', get_string('layoutinusehelp', 'mootyper'));
        $anchorid = 'layout-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $kbrecord->name);
        echo $OUTPUT->continue_button(new moodle_url('/mod/mootyper/layouts.php', ['id' => $id], $anchorid));
        echo $OUTPUT->footer();
        exit;
    }

    // 20260411 Use plugin dirroot so deletion path is independent of runtime cwd.
    $pathtodir = $CFG->dirroot . '/mod/mootyper';
    // 20220126 Create an absolute pointer to the php and js files that are to be deleted.
    $filepointer1 = $pathtodir . '/layouts/' . $kbrecord->name . '.php';
    $filepointer2 = $pathtodir . '/layouts/' . $kbrecord->name . '.js';

    // 20220126 Delete physical layout files when present; missing files are allowed.
    if (file_exists($filepointer1) && !unlink($filepointer1)) {
        echo ("$filepointer1 cannot be deleted due to an error.");
        die;
    }
    if (file_exists($filepointer2) && !unlink($filepointer2)) {
        echo ("$filepointer2 cannot be deleted due to an error.");
        die;
    }

    // 20220126 Delete the database record for the layout being deleted.
    $DB->delete_records('mootyper_layouts', ['id' => $kbrecord->id]);
    // 20261201 MooTyper_713 Remember the removal so an upgrade that restores the files does not offer it as new.
    catalog::record_removed(catalog::TYPE_LAYOUT, keyboards::normalize_layout_name((string)$kbrecord->name));

    // Trigger module layout_deleted event.
    $params = [
        'objectid' => $course->id,
        'context' => $context,
        'other' => [
            'layout' => $kb,
        ],
    ];
    $event = layout_deleted::create($params);
    $event->trigger();
}
// 20220126 After deletion, return to the list of layouts so we can delete more, if we need to.
$anchor = optional_param('anchor', '', PARAM_TEXT);
$anchorfrag = $anchor ? ('#' . $anchor) : '';
$webdir = $CFG->wwwroot . '/mod/mootyper/layouts.php?id=' . $id . $anchorfrag;
header('Location: ' . $webdir);
