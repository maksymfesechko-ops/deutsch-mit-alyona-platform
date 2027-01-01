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
 * Who goes on to the next module. The program counts and proposes, the responsible teacher decides.
 *
 * Every decision is a new row, the last one counts. Not to be confused with the release gates of the school.
 */
class admission {
    /** @var string[] What the teacher can decide: go on, go on and repeat something, not yet. */
    public const DECISIONS = ['yes', 'repeat', 'no'];

    /** @var int[] What is enough, in percent. A setting admission_* replaces a value. No student has tested them yet. */
    public const LIMITS = ['attendance' => 75, 'homework' => 70, 'speaking' => 60];

    /**
     * One limit.
     *
     * @param string $name key of LIMITS
     * @return int
     */
    public static function limit(string $name): int {
        $value = get_config('local_nika', "admission_$name");
        return (int) (is_numeric($value) ? $value : self::LIMITS[$name]);
    }

    /**
     * Journal of a group: what each student did in each lesson that was given.
     *
     * @param int $courseid
     * @param int $groupid
     * @return array lessons and students
     */
    public static function journal(int $courseid, int $groupid): array {
        global $DB;
        $names = material::lesson_names($courseid);
        $lessons = $DB->get_records('local_nika_lesson', ['courseid' => $courseid, 'groupid' => $groupid, 'studentid' => 0, 'status' => 'delivered'], 'timestart');
        $students = array_filter(
            classroom::students(\context_course::instance($courseid)),
            fn($id) => groups_is_member($groupid, $id),
            ARRAY_FILTER_USE_KEY,
        );
        $marks = array_map(fn($lesson) => desk::marks((int) $lesson->id), $lessons);
        $rows = [];
        foreach ($students as $userid => $name) {
            $came = $DB->get_records_sql_menu(
                'SELECT a.lessonid, a.status FROM {local_nika_attendance} a JOIN {local_nika_lesson} l ON l.id = a.lessonid WHERE a.userid = ? AND l.groupid = ?',
                [$userid, $groupid],
            );
            $cells = [];
            foreach ($lessons as $id => $lesson) {
                $homework = desk::homework($courseid, (int) $lesson->number, $userid);
                if ($id === array_key_last($lessons) && $homework && $homework['state'] === 'none') {
                    // It has just been set and is due at the next lesson.
                    $homework = null;
                }
                $cells[] = [
                    'name' => "$lesson->number. " . ($names[$lesson->number] ?? ''),
                    'here' => ($came[$id] ?? '') === 'present',
                    'attendance' => isset($came[$id]) ? get_string("attendance_$came[$id]", 'local_nika') : '',
                    'known' => isset($came[$id]),
                    'points' => desk::percent($marks[$id][$userid]->points ?? ''),
                    'homework' => $homework,
                ];
            }
            $rows[$userid] = ['id' => $userid, 'name' => $name, 'cells' => $cells] + self::judge($cells, self::final_parts($groupid, $userid));
        }
        return [
            'lessons' => array_values(array_map(fn($lesson) => [
                'number' => $lesson->number,
                'name' => $names[$lesson->number] ?? '',
                'url' => (new \core\url('/local/nika/lesson.php', ['id' => $lesson->id]))->out(false),
            ], $lessons)),
            'students' => $rows,
        ];
    }

    /**
     * Parts of the final test: how many are good and how many there are. Nobody is judged by an unfinished test.
     *
     * @param int $groupid
     * @param int $userid
     * @return array|null good and all, null while a part is missing
     */
    private static function final_parts(int $groupid, int $userid): ?array {
        $parts = service::data()['report']['parts'] ?? [];
        $points = $parts ? service::figures((object) ['groupid' => $groupid, 'userid' => $userid, 'teacherword' => ''])['teile'] : [];
        if (!$parts || array_diff_key($parts, $points)) {
            return null;
        }
        return [count(array_filter($parts, fn($part, $key) => $points[$key] >= $part['ziel'], ARRAY_FILTER_USE_BOTH)), count($parts)];
    }

    /**
     * Compare the figures with the limits.
     *
     * @param array[] $cells lessons of a student
     * @param array|null $final good and all parts of the final test
     * @return array checks (key, value, good: true, false or null without data) and proposal (yes, repeat, no or early)
     */
    public static function judge(array $cells, ?array $final): array {
        $known = array_filter($cells, fn($cell) => $cell['known']);
        $points = array_filter(array_column($known, 'points'), fn($value) => $value !== null);
        $tasks = array_filter(array_column($known, 'homework'));
        $share = fn(int $part, int $all) => $all ? (int) round($part / $all * 100) : null;
        $values = [
            'attendance' => $share(count(array_filter($known, fn($cell) => $cell['here'])), count($known)),
            'homework' => $share(count(array_filter($tasks, fn($task) => $task['state'] !== 'none')), count($tasks)),
            'speaking' => $points ? (int) round(array_sum($points) / count($points)) : null,
        ];
        $checks = [];
        foreach ($values as $key => $value) {
            $checks[] = [
                'key' => $key,
                'value' => $value === null ? '' : "$value %",
                'limit' => self::limit($key) . ' %',
                'good' => $value === null ? null : $value >= self::limit($key),
            ];
        }
        $checks[] = [
            'key' => 'final',
            'value' => $final ? "$final[0] / $final[1]" : '',
            'limit' => $final ? "$final[1] / $final[1]" : '',
            'good' => $final ? $final[0] === $final[1] : null,
        ];
        $good = array_column($checks, 'good');
        return ['checks' => $checks, 'proposal' => match (true) {
            in_array(null, $good, true) => 'early',
            $final[1] - $final[0] > 1 => 'no',
            in_array(false, $good, true) => 'repeat',
            default => 'yes',
        }];
    }

    /**
     * Save a decision. Whoever calls this has checked that the person may decide.
     *
     * @param int $courseid
     * @param int $userid
     * @param string $decision
     * @param string $word what to repeat or why not yet, the student reads it
     */
    public static function decide(int $courseid, int $userid, string $decision, string $word): void {
        global $DB, $USER;
        if (!in_array($decision, self::DECISIONS, true) || !isset(classroom::students(\context_course::instance($courseid))[$userid])) {
            throw new moodle_exception('admission_choose', 'local_nika');
        }
        $word = \core_text::substr(trim($word), 0, 1000);
        if ($decision !== 'yes' && $word === '') {
            throw new moodle_exception('admission_needword', 'local_nika');
        }
        $DB->insert_record('local_nika_admission', (object) [
            'courseid' => $courseid,
            'userid' => $userid,
            'decision' => $decision,
            'word' => $word,
            'decidedby' => (int) $USER->id,
            'timecreated' => time(),
        ]);
    }

    /**
     * The decision that counts.
     *
     * @param int $courseid
     * @param int $userid
     * @return stdClass|null
     */
    public static function latest(int $courseid, int $userid): ?stdClass {
        global $DB;
        $rows = $DB->get_records('local_nika_admission', ['courseid' => $courseid, 'userid' => $userid], 'id DESC', '*', 0, 1);
        return reset($rows) ?: null;
    }

    /**
     * Whether the teacher lets a student go on.
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function allows(int $courseid, int $userid): bool {
        return in_array(self::latest($courseid, $userid)?->decision, ['yes', 'repeat'], true);
    }
}
