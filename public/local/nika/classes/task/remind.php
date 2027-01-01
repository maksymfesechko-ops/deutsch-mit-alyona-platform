<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika\task;

use local_nika\lesson;
use local_nika\schedule;
use local_nika\setting;

/**
 * Reminds the students and the teacher of a live lesson ahead, once or twice.
 */
class remind extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('reminder_task', 'local_nika');
    }

    /**
     * Send the reminders, each only once. A lesson planned at short notice gets one for all the times it has missed.
     */
    public function execute(): void {
        global $DB;
        $ahead = array_filter([setting::get('remind_first'), setting::get('remind_second')]);
        if (!$ahead) {
            return;
        }
        $lessons = $DB->get_records_select(
            'local_nika_lesson',
            "status = 'planned' AND timestart > ? AND timestart < ?",
            [time(), time() + max($ahead) * HOURSECS],
        );
        foreach ($lessons as $lesson) {
            $due = array_filter($ahead, fn($hours) => $lesson->timestart - $hours * HOURSECS <= time()
                && (!$lesson->timereminded || $lesson->timereminded < $lesson->timestart - $hours * HOURSECS));
            if (!$due) {
                continue;
            }
            $DB->set_field('local_nika_lesson', 'timereminded', time(), ['id' => $lesson->id]);
            $context = \context_course::instance($lesson->courseid);
            $teachers = !setting::get('remind_teacher') ? [] : array_intersect_key(
                get_users_by_capability($context, 'local/nika:teach', 'u.id'),
                get_enrolled_users($context, '', 0, 'u.id'),
            );
            foreach (array_keys(lesson::students($lesson) + $teachers) as $userid) {
                schedule::send($lesson, \core_user::get_user($userid), 'reminder');
            }
        }
    }
}
