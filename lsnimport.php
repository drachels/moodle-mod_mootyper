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
 * Lets an admin choose which bundled lessons and keyboard layouts to install or update.
 *
 * 20261201 MooTyper_713 and MooTyper_994: viewing this page changes nothing. It lists the
 * lesson and layout files that are not installed, and installed lessons whose file changed,
 * and only the items the admin selects are installed or updated. Items removed earlier are
 * listed separately so files restored by an upgrade are never installed again by accident.
 *
 * Opened from an activity (id = course module id) or from Site administration (no id).
 *
 * @package    mod_mootyper
 * @copyright  2016 AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

use mod_mootyper\event\invalid_access_attempt;
use mod_mootyper\event\lesson_imported;
use mod_mootyper\event\layout_imported;
use mod_mootyper\local\catalog;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$id = optional_param('id', 0, PARAM_INT); // Course module ID, when opened from an activity.

if ($id) {
    $cm = get_coursemodule_from_id('mootyper', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    require_login($course, true, $cm);
    $context = context_module::instance($cm->id);

    // Lessons and layouts are shared by the whole site, so only admins may install them.
    if (!has_capability('moodle/site:config', context_system::instance())) {
        $event = invalid_access_attempt::create([
            'objectid' => $id,
            'context' => $context,
            'other' => ['file' => 'lsnimport.php'],
        ]);
        $event->trigger();
        redirect(new moodle_url('/course/view.php', ['id' => $course->id]), get_string('invalidaccessexp', 'mootyper'));
    }

    $PAGE->set_url('/mod/mootyper/lsnimport.php', ['id' => $id]);
    $PAGE->set_title(get_string('lsnimport', 'mootyper'));
    $PAGE->set_heading($course->fullname);
    $returnurl = new moodle_url('/mod/mootyper/exercises.php', ['id' => $id]);
} else {
    admin_externalpage_setup('mod_mootyper_lsnimport');
    $context = context_system::instance();
    $returnurl = new moodle_url('/admin/category.php', ['category' => 'modmootyperfolder']);
}
$PAGE->set_cacheable(false);

if (data_submitted() && confirm_sesskey()) {
    $available = catalog::get_available();
    $installablelessons = $available->newlessons + $available->removedlessons;
    $installablelayouts = $available->newlayouts + $available->removedlayouts;
    $done = (object)['lessons' => 0, 'layouts' => 0, 'updated' => 0];

    // Only names that are still listed as available are accepted, so a stale or crafted form changes nothing else.
    foreach (array_unique(optional_param_array('lessons', [], PARAM_RAW)) as $name) {
        if (!isset($installablelessons[$name])) {
            continue;
        }
        catalog::install_lesson($installablelessons[$name], (int)$USER->id);
        lesson_imported::create(['objectid' => $id, 'context' => $context, 'other' => $name])->trigger();
        $done->lessons++;
    }
    foreach (array_unique(optional_param_array('layouts', [], PARAM_RAW)) as $name) {
        if (!isset($installablelayouts[$name])) {
            continue;
        }
        catalog::install_layout($name);
        layout_imported::create(['objectid' => $id, 'context' => $context, 'other' => $name])->trigger();
        $done->layouts++;
    }
    foreach (array_unique(optional_param_array('updates', [], PARAM_RAW)) as $name) {
        if (!isset($available->changedlessons[$name])) {
            continue;
        }
        $changed = $available->changedlessons[$name];
        catalog::update_lesson($changed->filename, $changed->lessonid);
        lesson_imported::create(['objectid' => $id, 'context' => $context, 'other' => $name])->trigger();
        $done->updated++;
    }

    if ($done->lessons || $done->layouts || $done->updated) {
        redirect($PAGE->url, get_string('importdone', 'mootyper', $done), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect($PAGE->url, get_string('importnoselection', 'mootyper'), null, \core\output\notification::NOTIFY_WARNING);
}

$available = catalog::get_available();
$removedlessontimes = catalog::get_removed(catalog::TYPE_LESSON);
$removedlayouttimes = catalog::get_removed(catalog::TYPE_LAYOUT);

/**
 * Render one group of selectable items as a table with a Select all shown checkbox.
 *
 * @param string $tableid unique id of the table
 * @param string $field form field name: lessons, layouts or updates
 * @param string $detailheading heading of the second column
 * @param array $items item name => HTML for the second column
 * @return string HTML
 */
function mootyper_import_table(string $tableid, string $field, string $detailheading, array $items): string {
    static $counter = 0;
    $selectallid = $tableid . '-selectall';
    $selectall = html_writer::empty_tag('input', [
        'type' => 'checkbox',
        'id' => $selectallid,
        'class' => 'form-check-input me-1 mootyper-import-selectall',
        'data-target' => $tableid,
    ]) . html_writer::label(get_string('importselectall', 'mootyper'), $selectallid, false);

    $table = new html_table();
    $table->id = $tableid;
    $table->attributes['class'] = 'generaltable table-sm mootyper-import-table';
    $table->head = [$selectall, $detailheading];
    foreach ($items as $name => $detail) {
        $checkboxid = 'mootyper-import-' . (++$counter);
        $checkbox = html_writer::empty_tag('input', [
            'type' => 'checkbox',
            'id' => $checkboxid,
            'name' => $field . '[]',
            'value' => $name,
            'class' => 'form-check-input me-1',
        ]) . html_writer::label(s($name), $checkboxid, false);
        $row = new html_table_row([$checkbox, $detail]);
        $row->attributes['class'] = 'mootyper-import-row';
        $row->attributes['data-filter'] = core_text::strtolower($name);
        $table->data[] = $row;
    }
    return html_writer::table($table);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('lsnimport', 'mootyper'));

$hasnew = $available->newlessons || $available->newlayouts || $available->changedlessons;
$hasremoved = $available->removedlessons || $available->removedlayouts;

if (!$hasnew && !$hasremoved) {
    echo $OUTPUT->notification(get_string('importnothing', 'mootyper'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->single_button($returnurl, get_string('fcontinue', 'mootyper'), 'get');
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::tag('p', get_string('importintro', 'mootyper'));

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out(false), 'id' => 'mootyper-import-form']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

echo html_writer::start_div('mb-3');
echo html_writer::label(get_string('importfilter', 'mootyper'), 'mootyper-import-filter', false, ['class' => 'me-2']);
echo html_writer::empty_tag('input', [
    'type' => 'search',
    'id' => 'mootyper-import-filter',
    'class' => 'form-control d-inline-block w-auto',
    'placeholder' => get_string('importfilterexample', 'mootyper'),
]);
echo html_writer::end_div();

if ($available->newlessons) {
    echo $OUTPUT->heading(get_string('importnewlessons', 'mootyper', count($available->newlessons)), 3);
    $items = array_map(
        fn($filename) => get_string('importexercisecount', 'mootyper', count(catalog::parse_lesson_file($filename))),
        $available->newlessons
    );
    echo mootyper_import_table('mootyper-import-newlessons', 'lessons', get_string('importexercises', 'mootyper'), $items);
}

if ($available->newlayouts) {
    echo $OUTPUT->heading(get_string('importnewlayouts', 'mootyper', count($available->newlayouts)), 3);
    $items = array_map(fn($filename) => s($filename), $available->newlayouts);
    echo mootyper_import_table('mootyper-import-newlayouts', 'layouts', get_string('importfile', 'mootyper'), $items);
}

if ($available->changedlessons) {
    echo $OUTPUT->heading(get_string('importchangedlessons', 'mootyper', count($available->changedlessons)), 3);
    echo $OUTPUT->notification(get_string('importchangedwarning', 'mootyper'), \core\output\notification::NOTIFY_WARNING, false);
    $items = array_map(fn($changed) => get_string('importchangedsummary', 'mootyper', $changed), $available->changedlessons);
    echo mootyper_import_table('mootyper-import-changedlessons', 'updates', get_string('importchanges', 'mootyper'), $items);
}

if ($hasremoved) {
    $count = count($available->removedlessons) + count($available->removedlayouts);
    echo html_writer::start_tag('details', ['class' => 'mt-4', 'id' => 'mootyper-import-removed']);
    echo html_writer::tag('summary', get_string('importremoved', 'mootyper', $count), ['class' => 'h4']);
    echo html_writer::tag('p', get_string('importremoveddesc', 'mootyper'));
    $removedon = fn($time) => userdate($time, get_string('strftimedatetime', 'langconfig'));
    $removedheading = get_string('importremovedon', 'mootyper');
    if ($available->removedlessons) {
        echo $OUTPUT->heading(get_string('importremovedlessons', 'mootyper', count($available->removedlessons)), 5);
        $items = [];
        foreach (array_keys($available->removedlessons) as $name) {
            $items[$name] = $removedon($removedlessontimes[$name]);
        }
        echo mootyper_import_table('mootyper-import-removedlessons', 'lessons', $removedheading, $items);
    }
    if ($available->removedlayouts) {
        echo $OUTPUT->heading(get_string('importremovedlayouts', 'mootyper', count($available->removedlayouts)), 5);
        $items = [];
        foreach (array_keys($available->removedlayouts) as $name) {
            $items[$name] = $removedon($removedlayouttimes[$name]);
        }
        echo mootyper_import_table('mootyper-import-removedlayouts', 'layouts', $removedheading, $items);
    }
    echo html_writer::end_tag('details');
}

echo html_writer::start_div('mt-3');
echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'class' => 'btn btn-primary me-2',
    'value' => get_string('importselected', 'mootyper'),
]);
echo html_writer::link($returnurl, get_string('cancel'), ['class' => 'btn btn-secondary']);
echo html_writer::end_div();
echo html_writer::end_tag('form');

$PAGE->requires->js_call_amd('mod_mootyper/lsnimport', 'init');
echo $OUTPUT->footer();
