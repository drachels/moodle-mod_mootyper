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
 * Lesson and Exercises utilities for MooTyper.
 *
 * 3/20/2020 Moved these functions from locallib.php to here.
 *
 * @package    mod_mootyper
 * @copyright  AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace mod_mootyper\local;
defined('MOODLE_INTERNAL') || die(); // phpcs:ignore
/**
 * Utility class for counting keyboards and so on.
 *
 * @package    mod_mootyper
 * @copyright  AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lessons {
    /**
     * 20160322 Changed call from mod_setup so this is no longer used by exercises.php.
     * Currently this is only used by eins.php which does not need the extra parameters
     * brought in like exercise.php does.
     *
     * Get the current lesson.
     *
     * @return string
     */
    public static function get_typerlessons() {
        global $CFG, $DB;
        $params = [];
        $lstoreturn = [];
        $sql = "SELECT id, lessonname
               FROM " . $CFG->prefix . "mootyper_lessons
               ORDER BY lessonname";
        if ($lessons = $DB->get_records_sql($sql, $params)) {
            foreach ($lessons as $ex) {
                $lss = [];
                $lss['id'] = $ex->id;
                $lss['lessonname'] = $ex->lessonname;
                $lstoreturn[] = $lss;
            }
        }
        return $lstoreturn;
    }

    /**
     * Improved get_typerlessons() function.
     * Modified 20160322 to improve reliability of correctly listing edit/remove capability.
     *
     * If correct user and in a course, get list of lessons.
     * @param int $u
     * @param int $c
     * @return string
     */
    public static function get_mootyperlessons($u, $c) {
        global $CFG, $DB;
        $params = [];
        $lstoreturn = []; // DETERMINE IF USER IS INSIDE A COURSE???
        // 20191124 Changed SQL for Postgre compatibility based on issue #34.
        $sql = "SELECT id, lessonname
            FROM " . $CFG->prefix . "mootyper_lessons
            WHERE ((visible = 2 AND authorid = " . $u . ") OR
                (visible = 1 AND " . self::is_user_enrolled($u, $c) . " = 1) OR
                (visible = 0 AND " . self::is_user_enrolled($u, $c) . " = 1) OR
                (" . self::can_view_edit_all($u, $c) . " = 1))
            ORDER BY lessonname";

        if ($lessons = $DB->get_records_sql($sql, $params)) {
            foreach ($lessons as $ex) {
                $lss = [];
                $lss['id'] = $ex->id;
                $lss['lessonname'] = $ex->lessonname;
                $lstoreturn[] = $lss;
            }
        }
        return $lstoreturn;
    }

    /**
     * Check if admin or other user.
     * 22 Mar 16 Changed so that ONLY someone who is a site admin can modify sample lessons.
     * Old method allowed everyone to modify everything.
     * @param int $usr
     * @param int $c
     * @return boolean
     */
    public static function can_view_edit_all($usr, $c) {
        if (is_siteadmin($usr)) {
            return 1;
        } else {
            return 0;
        }
    }

    /**
     * 20191211 Modified to add missing compare of current
     * course to courseid listed in the lesson. TRK1-315.
     *
     * Check if current user can edit.
     *
     * @param int $usr
     * @param int $id course module ID
     * @param int $lsn
     * @return boolean
     */
    public static function is_editable_by_me($usr, $id, $lsn) {
        global $DB;
        $lesson = $DB->get_record('mootyper_lessons', ['id' => $lsn], '*', MUST_EXIST);
        $cm = get_coursemodule_from_id('mootyper', $id, 0, false, MUST_EXIST);

        if (
            ($lesson->editable == 0)
            || (($lesson->editable == 1) && self::is_user_enrolled($usr, $cm->course)
                && ((int)$cm->course === (int)$lesson->courseid))
            || (($lesson->editable == 2) && ($lesson->authorid == $usr))
            || (self::can_view_edit_all($usr, $cm->course))
        ) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get current exercise for current lesson.
     *
     * @param int $less
     * @return array
     */
    public static function get_exercises_by_lesson($less) {
        global $DB;
        $params = ['less' => $less];
        $lessonpo = [];
        $sql = "SELECT * FROM {mootyper_exercises} WHERE lesson = :less ORDER BY snumber, id";
        if ($exercises = $DB->get_records_sql($sql, $params)) {
            foreach ($exercises as $ex) {
                $exestoreturn = [];
                $exestoreturn['id'] = $ex->id;
                $exestoreturn['exercisename'] = $ex->exercisename;
                $exestoreturn['snumber'] = $ex->snumber;
                $lessonpo[] = $exestoreturn;
            }
        }
        return $lessonpo;
    }

    /**
     * Renumber exercises, preserving their title text and order.
     *
     * @param int $lessonid
     * @param array|null $exercises exercises in the desired order, or null to use the current sequence
     */
    public static function renumber_exercises(int $lessonid, ?array $exercises = null): void {
        global $DB;

        $exercises = $exercises ?? $DB->get_records('mootyper_exercises', ['lesson' => $lessonid], 'snumber ASC, id ASC');
        $count = 0;
        foreach ($exercises as $exercise) {
            $count++;
            // Only remove an existing numeric prefix, not the first word of a custom title.
            $title = preg_replace('/^[0-9]+(?: +|$)/', '', $exercise->exercisename);
            $name = (string)$count . ($title !== '' ? ' ' . $title : '');
            $DB->update_record('mootyper_exercises', (object)[
                'id' => $exercise->id,
                'snumber' => $count,
                'exercisename' => $name,
            ]);
        }
    }

    /**
     * Move an exercise one position within its lesson.
     *
     * @param int $lessonid
     * @param int $exerciseid
     * @param string $direction up or down
     */
    public static function move_exercise(int $lessonid, int $exerciseid, string $direction): void {
        global $DB;

        if (!in_array($direction, ['up', 'down'], true)) {
            throw new \moodle_exception('invalidaccess', 'mootyper');
        }

        $factory = \core\lock\lock_config::get_lock_factory('mod_mootyper');
        $lock = $factory->get_lock('mod_mootyper_lesson_order_' . $lessonid, 10);
        if (!$lock) {
            throw new \moodle_exception('exerciseorderlocked', 'mootyper');
        }
        try {
            $exercises = array_values($DB->get_records(
                'mootyper_exercises',
                ['lesson' => $lessonid],
                'snumber ASC, id ASC'
            ));
            $index = array_search($exerciseid, array_map(static fn($exercise) => (int)$exercise->id, $exercises), true);
            if ($index === false) {
                throw new \moodle_exception('invalidaccess', 'mootyper');
            }
            $otherindex = $index + ($direction === 'up' ? -1 : 1);
            if (!isset($exercises[$otherindex])) {
                throw new \moodle_exception($direction === 'up' ? 'listcantmoveup' : 'listcantmovedown', 'error');
            }

            [$exercises[$index], $exercises[$otherindex]] = [$exercises[$otherindex], $exercises[$index]];
            $transaction = $DB->start_delegated_transaction();
            try {
                self::renumber_exercises($lessonid, $exercises);
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Get the MooTyper activities using a lesson and how many results each has.
     *
     * @param int $lessonid
     * @return \stdClass[] Records with id, name, course, cmid and results, keyed by MooTyper ID.
     */
    public static function get_lesson_usage(int $lessonid): array {
        global $DB;

        $sql = "SELECT m.id, m.name, m.course, cm.id AS cmid,
                       (SELECT COUNT(1) FROM {mootyper_grades} g WHERE g.mootyper = m.id) AS results
                  FROM {mootyper} m
                  JOIN {modules} md ON md.name = :modname
                  JOIN {course_modules} cm ON cm.module = md.id AND cm.instance = m.id AND cm.deletioninprogress = 0
                 WHERE m.lesson = :lessonid
              ORDER BY m.course, m.id";
        $usage = $DB->get_records_sql($sql, ['modname' => 'mootyper', 'lessonid' => $lessonid]);
        foreach ($usage as $activity) {
            $activity->results = (int)$activity->results;
        }
        return $usage;
    }

    /**
     * Get keystroke count for this lesson.
     *
     * @param int $lsnid
     * @return int
     */
    public static function get_new_snumber($lsnid) {
        $exes = self::get_exercises_by_lesson($lsnid);
        if (count($exes) == 0) {
            return 1;
        }
        $max = $exes[0]['snumber'];
        for ($i = 0; $i < count($exes); $i++) {
            if ($exes[$i]['snumber'] > $max) {
                $max = $exes[$i]['snumber'];
            }
        }
        return $max + 1;
    }

    /** 160322 Modified Where clause. Previously, it was comparing a
     * course number to modifierid which was never going to match
     * except in the very rare case of being in course 2 in all of my Moodles.
     *
     * Check to see if user is enrolled in current course.
     * @param int $usr
     * @param int $crs
     * @return int
     */
    public static function is_user_enrolled($usr, $crs) {
        global $DB;

        $now = time();
        $params = [
            'userid' => (int)$usr,
            'courseid' => (int)$crs,
            'timestart' => $now,
            'timeend' => $now,
        ];
        $sql = "SELECT 1
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :userid
                   AND e.courseid = :courseid
                   AND ue.status = 0
                   AND e.status = 0
                   AND (ue.timestart = 0 OR ue.timestart <= :timestart)
                   AND (ue.timeend = 0 OR ue.timeend > :timeend)";

        return $DB->record_exists_sql($sql, $params) ? 1 : 0;
    }
}
