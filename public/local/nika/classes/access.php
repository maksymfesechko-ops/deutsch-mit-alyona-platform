<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * What happens when an account or an enrolment is suspended: the person leaves the live lesson and all their devices.
 */
class access {
    /**
     * An enrolment changed. A suspended student has no place in the lesson.
     *
     * @param \core\event\user_enrolment_updated $event
     */
    public static function enrolment_updated(\core\event\user_enrolment_updated $event): void {
        if (!is_enrolled(\context_course::instance($event->courseid), $event->relateduserid, '', true)) {
            classroom::expel($event);
        }
    }

    /**
     * An account changed. A suspended person is signed out by the platform, the live lessons are ended here.
     *
     * @param \core\event\user_updated $event
     */
    public static function user_updated(\core\event\user_updated $event): void {
        global $DB;
        if (!$DB->get_field('user', 'suspended', ['id' => $event->relateduserid])) {
            return;
        }
        \core\session\manager::destroy_user_sessions($event->relateduserid);
        $groups = $DB->get_records_sql(
            'SELECT g.id, g.courseid FROM {groups} g JOIN {groups_members} m ON m.groupid = g.id WHERE m.userid = ?',
            [$event->relateduserid],
        );
        foreach ($groups as $group) {
            task\expel::start(classroom::room((int) $group->courseid, (int) $group->id, 0), "user-$event->relateduserid");
            task\expel::start(classroom::room((int) $group->courseid, 0, (int) $event->relateduserid), "user-$event->relateduserid");
        }
    }
}
