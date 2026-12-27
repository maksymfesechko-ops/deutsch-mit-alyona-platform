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

/**
 * Schedule of live lessons: for the group or for one student.
 *
 * What happened in a lesson is recorded by the class lesson.
 */
class schedule {
    /** @var int A lesson stays on the list this long after its start, in seconds. */
    private const RUNNING = 2 * HOURSECS;

    /** @var int A lesson and the break after it, in seconds. */
    private const LENGTH = 75 * MINSECS;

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
     * Add one lesson or a series.
     *
     * @param int $courseid
     * @param int $groupid 0 for a lesson with one student
     * @param int $studentid 0 for the group
     * @param int $first number of the first lesson in the programme
     * @param int $count how many lessons
     * @param \DateTimeImmutable $start first lesson
     * @param int[] $weekdays days of the series, 1 is Monday; ignored for one lesson
     * @return int how many lessons were added
     */
    public static function add(int $courseid, int $groupid, int $studentid, int $first, int $count, \DateTimeImmutable $start, array $weekdays): int {
        global $DB;
        // Whoever teaches cannot be in two lessons at once.
        $free = fn(int $time): bool => !$DB->record_exists_select(
            'local_nika_lesson',
            "status = 'planned' AND timestart > ? AND timestart < ?",
            [$time - self::LENGTH, $time + self::LENGTH],
        );
        $transaction = $DB->start_delegated_transaction();
        $count = min($count, count(material::lesson_names($courseid)) + 1 - $first);
        $day = $start;
        $added = 0;
        while ($added < $count) {
            if ($count === 1 || in_array((int) $day->format('N'), $weekdays, true)) {
                if (!$free($day->getTimestamp())) {
                    $time = userdate($day->getTimestamp(), get_string('strftimedaydatetime', 'langconfig'));
                    throw new \core\exception\moodle_exception('schedule_busy', 'local_nika', '', $time);
                }
                $DB->insert_record('local_nika_lesson', (object) [
                    'courseid' => $courseid,
                    'studentid' => $studentid,
                    'groupid' => $studentid ? 0 : $groupid,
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
     * Take a planned lesson off the schedule. A lesson with a record stays, money and attendance refer to it.
     *
     * @param int $courseid
     * @param int $id
     */
    public static function delete(int $courseid, int $id): void {
        global $DB;
        $lesson = $DB->get_record('local_nika_lesson', ['id' => $id, 'courseid' => $courseid, 'status' => 'planned'], '*', MUST_EXIST);
        $DB->delete_records('local_nika_lesson', ['id' => $lesson->id]);
        audit::log('lesson', $lesson->id, userdate($lesson->timestart), '');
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
