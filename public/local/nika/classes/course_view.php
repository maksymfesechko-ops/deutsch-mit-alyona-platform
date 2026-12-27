<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * How the course looks when somebody opens it for the first time.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

/**
 * How the course looks when somebody opens it for the first time.
 */
class course_view {
    /**
     * Fold the lessons for a new member of a course.
     *
     * @param \core\event\user_enrolment_created $event
     */
    public static function enrolled(\core\event\user_enrolment_created $event): void {
        self::fold_lessons($event->courseid, $event->relateduserid);
    }

    /**
     * Show the lessons as a list of titles with only the first one open. The choice of a user is never overwritten.
     *
     * @param int $courseid
     * @param int $userid
     */
    public static function fold_lessons(int $courseid, int $userid): void {
        global $DB;
        $name = "coursesectionspreferences_$courseid";
        $lessons = $DB->get_fieldset_sql(
            "SELECT id FROM {course_sections} WHERE course = ? AND section > 0 ORDER BY section",
            [$courseid],
        );
        if (count($lessons) > 1 && get_user_preferences($name, null, $userid) === null) {
            $folded = array_map(intval(...), array_slice($lessons, 2));
            set_user_preference($name, json_encode(['contentcollapsed' => $folded, 'indexcollapsed' => $folded]), $userid);
        }
    }
}
