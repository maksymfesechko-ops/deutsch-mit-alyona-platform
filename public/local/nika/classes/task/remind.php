<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika\task;

use local_nika\classroom;
use local_nika\lesson;
use local_nika\material;

/**
 * Reminds the students and the teacher of a live lesson one day ahead.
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
     * Send the reminders, each only once.
     */
    public function execute(): void {
        global $DB;
        $lessons = $DB->get_records_select(
            'local_nika_lesson',
            "status = 'planned' AND timereminded = 0 AND timestart > ? AND timestart < ?",
            [time(), time() + DAYSECS],
        );
        foreach ($lessons as $lesson) {
            $DB->set_field('local_nika_lesson', 'timereminded', time(), ['id' => $lesson->id]);
            $context = \context_course::instance($lesson->courseid);
            $teachers = array_intersect_key(
                get_users_by_capability($context, 'local/nika:teach', 'u.id'),
                get_enrolled_users($context, '', 0, 'u.id'),
            );
            foreach (array_keys(lesson::students($lesson) + $teachers) as $userid) {
                self::send($lesson, \core_user::get_user($userid));
            }
        }
    }

    /**
     * Send one reminder in the language of the person.
     *
     * @param \stdClass $lesson
     * @param \stdClass $user
     */
    private static function send(\stdClass $lesson, \stdClass $user): void {
        $old = force_current_language($user->lang);
        $time = userdate($lesson->timestart, get_string('strftimedaydatetime', 'langconfig'), \core_date::get_user_timezone($user));
        $url = classroom::url($lesson->courseid, (int) $lesson->groupid, (int) $lesson->studentid)->out(false);
        $text = get_string('reminder_text', 'local_nika', [
            'name' => "$lesson->number. " . (material::lesson_names($lesson->courseid)[$lesson->number] ?? ''),
            'time' => $time,
            'url' => $url,
        ]);
        $message = new \core\message\message();
        $message->component = 'local_nika';
        $message->name = 'lesson';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string('reminder_subject', 'local_nika', $time);
        $message->fullmessage = $text;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html(s($text), false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $url;
        $message->contexturlname = get_string('classroom', 'local_nika');
        message_send($message);
        force_current_language($old);
    }
}
