<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Schedule of live lessons.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use core\exception\moodle_exception;

/**
 * Schedule of live lessons: for the group or for one student.
 *
 * What happened in a lesson is recorded by the class lesson.
 */
class schedule {
    /** @var int A lesson stays on the list this long after its start, in seconds. */
    private const RUNNING = 2 * HOURSECS;

    /**
     * Lessons that are running or still to come.
     *
     * @param \context_course $context
     * @param int $userid whose lessons to show; teachers see all of them
     * @return \stdClass[]
     */
    public static function upcoming(\context_course $context, int $userid): array {
        global $DB;
        $lessons = $DB->get_records_select(
            'local_nika_lesson',
            "courseid = ? AND timestart > ? AND status = 'planned'",
            [$context->instanceid, time() - self::RUNNING],
            'timestart, id',
        );
        return array_filter($lessons, fn($lesson) => classroom::can_enter($context, (int) $lesson->groupid, (int) $lesson->studentid, $userid));
    }

    /**
     * Add one lesson or a series. A series leaves out the days the teacher is away.
     *
     * @param int $courseid
     * @param int $groupid 0 for a lesson with one student
     * @param int $studentid 0 for the group
     * @param int $first number of the first lesson in the programme
     * @param int $count how many lessons
     * @param \DateTimeImmutable $start first lesson
     * @param int[] $weekdays days of the series, 1 is Monday; ignored for one lesson
     * @param int $teacherid 0 for the first teacher
     * @param bool $force plan it although it does not fit the hours of the teacher
     * @return int how many lessons were added
     */
    public static function add(
        int $courseid,
        int $groupid,
        int $studentid,
        int $first,
        int $count,
        \DateTimeImmutable $start,
        array $weekdays,
        int $teacherid = 0,
        bool $force = false,
    ): int {
        global $DB;
        $teacherid = (int) teacher::get($teacherid)->id;
        $transaction = $DB->start_delegated_transaction();
        $count = min($count, count(material::lesson_names($courseid)) + 1 - $first);
        $day = $start;
        $added = 0;
        while ($added < $count) {
            if ($day > $start->modify('+1 year')) {
                throw new moodle_exception('time_wrong', 'local_nika');
            }
            if ($count === 1 || in_array((int) $day->format('N'), $weekdays, true) && !availability::is_away($teacherid, $day->getTimestamp())) {
                self::check($teacherid, $day->getTimestamp(), $force);
                $DB->insert_record('local_nika_lesson', (object) [
                    'courseid' => $courseid,
                    'studentid' => $studentid,
                    'groupid' => $studentid ? 0 : $groupid,
                    'teacherid' => $teacherid,
                    'number' => $first + $added,
                    'timestart' => $day->getTimestamp(),
                ]);
                $added++;
            }
            // A calendar day, so that the lesson keeps its hour when the clocks change.
            $day = $day->modify('+1 day');
        }
        $transaction->allow_commit();
        return $added;
    }

    /**
     * Move a planned lesson to another time and tell the students.
     *
     * @param int $courseid
     * @param int $id
     * @param int $time
     * @param string $reason
     * @param bool $force
     */
    public static function move(int $courseid, int $id, int $time, string $reason, bool $force = false): void {
        global $DB;
        $lesson = $DB->get_record('local_nika_lesson', ['id' => $id, 'courseid' => $courseid, 'status' => 'planned'], '*', MUST_EXIST);
        if (trim($reason) === '') {
            throw new moodle_exception('money_reason', 'local_nika');
        }
        self::check((int) $lesson->teacherid, $time, $force, $id);
        $DB->update_record('local_nika_lesson', (object) ['id' => $id, 'timestart' => $time, 'timereminded' => 0]);
        audit::log('lesson', $id, output_page::time((int) $lesson->timestart), output_page::time($time), $reason);
        $lesson->timestart = $time;
        self::tell($lesson, 'moved');
    }

    /**
     * Take a planned lesson off the schedule and tell the students. A lesson with a record stays, money and attendance refer to it.
     *
     * @param int $courseid
     * @param int $id
     */
    public static function delete(int $courseid, int $id): void {
        global $DB;
        $lesson = $DB->get_record('local_nika_lesson', ['id' => $id, 'courseid' => $courseid, 'status' => 'planned'], '*', MUST_EXIST);
        $DB->delete_records('local_nika_lesson', ['id' => $lesson->id]);
        audit::log('lesson', $lesson->id, output_page::time((int) $lesson->timestart), '');
        if ($lesson->timestart > time()) {
            self::tell($lesson, 'cancelled');
        }
    }

    /**
     * Refuse a time that does not work. Nobody teaches two lessons at once, everything else can be overruled.
     *
     * @param int $teacherid
     * @param int $time
     * @param bool $force
     * @param int $except lesson that is being moved
     */
    private static function check(int $teacherid, int $time, bool $force, int $except = 0): void {
        global $DB;
        $busy = $DB->record_exists_select(
            'local_nika_lesson',
            "teacherid = ? AND status = 'planned' AND timestart > ? AND timestart < ? AND id <> ?",
            [$teacherid, $time - availability::LENGTH, $time + availability::LENGTH, $except],
        );
        $problem = $busy ? 'busy' : ($force ? '' : availability::problem($teacherid, $time, $except));
        if ($problem) {
            throw new moodle_exception("schedule_$problem", 'local_nika', '', self::when($time));
        }
    }

    /**
     * Send a message about a lesson to the students it is for.
     *
     * @param \stdClass $lesson
     * @param string $what moved or cancelled
     */
    private static function tell(\stdClass $lesson, string $what): void {
        foreach (array_keys(lesson::students($lesson)) as $userid) {
            self::send($lesson, \core_user::get_user($userid), $what);
        }
    }

    /**
     * Send one message about a lesson in the language of the person.
     *
     * @param \stdClass $lesson
     * @param \stdClass $user
     * @param string $what reminder, moved or cancelled
     */
    public static function send(\stdClass $lesson, \stdClass $user, string $what): void {
        $old = force_current_language($user->lang);
        $time = self::when((int) $lesson->timestart, \core_date::get_user_timezone($user));
        $url = classroom::url($lesson->courseid, (int) $lesson->groupid, (int) $lesson->studentid)->out(false);
        $text = get_string("{$what}_text", 'local_nika', [
            'name' => "$lesson->number. " . (material::lesson_names($lesson->courseid)[$lesson->number] ?? ''),
            'time' => $time,
            'url' => $url,
        ]);
        $message = new \core\message\message();
        $message->component = 'local_nika';
        $message->name = 'lesson';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string("{$what}_subject", 'local_nika', $time);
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

    /**
     * Day, date and hour for people. The language packs disagree about the 24 hours, so the format is our own.
     *
     * @param int $time
     * @param string|int $timezone
     * @return string
     */
    public static function when(int $time, string|int $timezone = 99): string {
        return userdate($time, get_string('when', 'local_nika'), $timezone);
    }

    /**
     * Read the value of a date and time field in the user's time zone.
     *
     * @param string $value for example 2027-02-09T19:00
     * @return \DateTimeImmutable|null null when the field is empty or wrong
     */
    public static function parse_time(string $value): ?\DateTimeImmutable {
        return \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, \core_date::get_user_timezone_object()) ?: null;
    }

    /**
     * A time as the value of a date and time field.
     *
     * @param int $time
     * @return string
     */
    public static function field_time(int $time): string {
        return $time ? (new \DateTime("@$time"))->setTimezone(\core_date::get_user_timezone_object())->format('Y-m-d\TH:i') : '';
    }
}
