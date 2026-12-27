<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * What happened in a live lesson: given or not, who came, notes of the teacher.
 */
class lesson {
    /** @var string[] States: planned, given, called off by the teacher, broken off by a failure, moved to another time. */
    public const STATUSES = ['planned', 'delivered', 'teacheroff', 'failure', 'moved'];

    /** @var string[] Attendance: came, did not come, called off in time. */
    public const ATTENDANCE = ['present', 'absent', 'excused'];

    /**
     * Students a lesson is meant for.
     *
     * @param stdClass $lesson
     * @return string[] full names by user id
     */
    public static function students(stdClass $lesson): array {
        $all = classroom::students(\context_course::instance($lesson->courseid));
        return array_filter(
            $all,
            fn($userid) => $lesson->studentid ? $userid == $lesson->studentid : groups_is_member($lesson->groupid, $userid),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Save the record of a lesson. Only a lesson that was given moves money from the advance to the income.
     *
     * @param stdClass $lesson
     * @param string $status
     * @param string[] $attendance by user id
     * @param string $note
     * @param string $reason needed when the lesson did not take place
     */
    public static function record(stdClass $lesson, string $status, array $attendance, string $note, string $reason = ''): void {
        global $DB, $USER;
        if (!in_array($status, self::STATUSES, true) || array_diff($attendance, self::ATTENDANCE)) {
            throw new \invalid_parameter_exception('Unknown status');
        }
        if ($status === 'delivered' && $lesson->timestart > time()) {
            throw new moodle_exception('lesson_future', 'local_nika');
        }
        if (in_array($status, ['teacheroff', 'failure', 'moved'], true) && trim($reason) === '') {
            throw new moodle_exception('money_reason', 'local_nika');
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('local_nika_lesson', (object) ['id' => $lesson->id, 'status' => $status, 'note' => $note]);
        audit::log('lesson', $lesson->id, $lesson->status, $status, $reason);
        foreach (array_keys(self::students($lesson)) as $userid) {
            $key = ['lessonid' => $lesson->id, 'userid' => $userid];
            $mark = $status === 'delivered' ? ($attendance[$userid] ?? 'absent') : null;
            $old = $DB->get_record('local_nika_attendance', $key);
            if ($mark === null) {
                $DB->delete_records('local_nika_attendance', $key);
            } else if (!$old) {
                $DB->insert_record('local_nika_attendance', (object) ($key + ['status' => $mark, 'usermodified' => $USER->id, 'timemodified' => time()]));
            } else if ($old->status !== $mark) {
                $DB->update_record('local_nika_attendance', (object) ['id' => $old->id, 'status' => $mark, 'usermodified' => $USER->id, 'timemodified' => time()]);
            }
            self::settle($lesson, $userid, $mark);
        }
        $transaction->allow_commit();
    }

    /**
     * Use up one lesson of the package, or give it back.
     *
     * A student who called off in time keeps the lesson. A student who did not come has used it.
     *
     * @param stdClass $lesson
     * @param int $userid
     * @param string|null $mark
     */
    private static function settle(stdClass $lesson, int $userid, ?string $mark): void {
        global $DB;
        $orders = $DB->get_records_select(
            'local_nika_order',
            "userid = ? AND groupid = ? AND status <> 'waiting'",
            [$userid, $lesson->groupid],
            'id',
        );
        $used = in_array($mark, ['present', 'absent'], true);
        foreach ($orders as $order) {
            if (isset(orders::given($order)[$lesson->id])) {
                if (!$used) {
                    orders::undeliver($order, $lesson->id);
                }
                return;
            }
        }
        foreach ($used ? $orders : [] as $order) {
            if ($order->status === 'accepted' && count(orders::given($order)) + orders::cancelled($order) < $order->lessons) {
                orders::deliver($order, $lesson->id);
                orders::finish($order);
                return;
            }
        }
    }
}
