<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use DateTimeImmutable;
use stdClass;

/**
 * When a teacher works, when not, and how much is planned. All hours are in the time zone of the school.
 */
class availability {
    /** @var string[] Reasons for a time without lessons. */
    public const ABSENCES = ['dayoff', 'vacation', 'other'];

    /**
     * Minutes of a lesson, as the product has them.
     *
     * @return int
     */
    public static function minutes(): int {
        return (int) product::get()->minutes;
    }

    /**
     * A lesson and the break after it.
     *
     * @return int seconds
     */
    public static function length(): int {
        return (self::minutes() + setting::get('lesson_break')) * MINSECS;
    }

    /**
     * Regular hours.
     *
     * @param int $teacherid
     * @return stdClass[]
     */
    public static function windows(int $teacherid): array {
        global $DB;
        return $DB->get_records('local_nika_window', ['teacherid' => $teacherid], 'weekday, minutestart');
    }

    /**
     * Save the regular hours and the limit of work.
     *
     * @param stdClass $teacher
     * @param array[] $windows weekday, start and end as hh:mm
     * @param int $hours a week
     * @param int $reserve percent
     */
    public static function save(stdClass $teacher, array $windows, int $hours, int $reserve): void {
        global $DB;
        if ($hours < 1 || $hours > 60 || $reserve < 0 || $reserve > 80) {
            throw new moodle_exception('time_wrong', 'local_nika');
        }
        $rows = [];
        foreach ($windows as [$weekday, $start, $end]) {
            if ($start === '' && $end === '') {
                continue;
            }
            [$from, $to] = array_map(
                fn($time) => preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $part) ? $part[1] * 60 + $part[2] : -1,
                [$start, $end],
            );
            $overlap = array_filter($rows, fn($row) => $row->weekday === $weekday && $from < $row->minuteend && $row->minutestart < $to);
            if ($from < 0 || $to - $from < 60 || $weekday < 1 || $weekday > 7 || $overlap) {
                throw new moodle_exception('time_wrong', 'local_nika');
            }
            $rows[] = (object) ['teacherid' => $teacher->id, 'weekday' => $weekday, 'minutestart' => $from, 'minuteend' => $to];
        }
        $transaction = $DB->start_delegated_transaction();
        $before = self::describe($teacher->id);
        $DB->delete_records('local_nika_window', ['teacherid' => $teacher->id]);
        $DB->insert_records('local_nika_window', $rows);
        $DB->update_record('local_nika_teacher', (object) ['id' => $teacher->id, 'hours' => $hours, 'reserve' => $reserve]);
        audit::log('time', $teacher->id, $before, self::describe($teacher->id));
        $transaction->allow_commit();
    }

    /**
     * The hours and the limit in one line. The line is also what a teacher confirms.
     *
     * @param int $teacherid
     * @return string
     */
    public static function describe(int $teacherid): string {
        global $DB;
        $teacher = $DB->get_record('local_nika_teacher', ['id' => $teacherid], '*', MUST_EXIST);
        $clock = fn($minutes) => sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        $monday = strtotime('monday 12:00');
        $days = array_map(
            fn($row) => userdate($monday + ($row->weekday - 1) * DAYSECS, '%a') . ' ' . $clock($row->minutestart) . '–' . $clock($row->minuteend),
            self::windows($teacherid),
        );
        return implode(', ', $days) . "; $teacher->hours h, $teacher->reserve %";
    }

    /**
     * Times without lessons that are not over.
     *
     * @param int $teacherid
     * @return stdClass[]
     */
    public static function absences(int $teacherid): array {
        global $DB;
        return $DB->get_records_select('local_nika_absence', 'teacherid = ? AND timeend > ?', [$teacherid, time()], 'timestart');
    }

    /**
     * Add days without lessons.
     *
     * @param int $teacherid
     * @param string $kind
     * @param string $first first day, yyyy-mm-dd
     * @param string $last last day
     * @return int how many planned lessons fall into these days and have to be moved
     */
    public static function add_absence(int $teacherid, string $kind, string $first, string $last): int {
        global $DB;
        [$start, $end] = array_map(fn($day) => DateTimeImmutable::createFromFormat('!Y-m-d', $day, self::zone()) ?: null, [$first, $last ?: $first]);
        if (!$start || !$end || $end < $start || $end->getTimestamp() < time() - DAYSECS || !in_array($kind, self::ABSENCES, true)) {
            throw new moodle_exception('time_wrong', 'local_nika');
        }
        $absence = (object) [
            'teacherid' => $teacherid, 'kind' => $kind,
            'timestart' => $start->getTimestamp(), 'timeend' => $end->modify('+1 day')->getTimestamp(),
        ];
        $DB->insert_record('local_nika_absence', $absence);
        audit::log('time', $teacherid, '', "$kind $first – " . ($last ?: $first));
        return count(array_filter(
            self::lessons($teacherid, $absence->timestart, $absence->timeend),
            fn($lesson) => $lesson->timestart >= $absence->timestart,
        ));
    }

    /**
     * Take back days without lessons.
     *
     * @param int $teacherid
     * @param int $id
     */
    public static function delete_absence(int $teacherid, int $id): void {
        global $DB;
        $DB->delete_records('local_nika_absence', ['id' => $id, 'teacherid' => $teacherid]);
    }

    /**
     * Planned lessons that touch a span of time.
     *
     * @param int $teacherid
     * @param int $from
     * @param int $to
     * @return stdClass[]
     */
    public static function lessons(int $teacherid, int $from, int $to): array {
        global $DB;
        return $DB->get_records_select(
            'local_nika_lesson',
            "teacherid = ? AND status IN ('planned', 'delivered') AND timestart > ? AND timestart < ?",
            [$teacherid, $from - self::length(), $to],
            'timestart',
        );
    }

    /**
     * Demonstrations that touch a span of time.
     *
     * @param int $teacherid
     * @param int $from
     * @param int $to
     * @return stdClass[]
     */
    public static function demos(int $teacherid, int $from, int $to): array {
        global $DB;
        return $DB->get_records_select(
            'local_nika_demo',
            "teacherid = ? AND status IN ('planned', 'held') AND timestart > ? AND timestart < ?",
            [$teacherid, $from - self::length(), $to],
            'timestart',
        );
    }

    /**
     * Whether a teacher has a lesson or a demonstration at this time.
     *
     * @param int $teacherid
     * @param int $time
     * @param int $except lesson that is being moved
     * @return bool
     */
    public static function is_busy(int $teacherid, int $time, int $except = 0): bool {
        $lessons = self::lessons($teacherid, $time, $time + self::length());
        unset($lessons[$except]);
        return array_filter($lessons, fn($lesson) => $lesson->status === 'planned')
            || array_filter(self::demos($teacherid, $time, $time + self::length()), fn($demo) => $demo->status === 'planned');
    }

    /**
     * What speaks against a lesson at this time. Whoever plans may overrule it, two lessons at once are never possible.
     *
     * @param int $teacherid
     * @param int $time
     * @param int $except lesson that is being looked at
     * @param bool $demo whether it is a demonstration, which is shorter
     * @return string empty when nothing does, otherwise away, outside or overload
     */
    public static function problem(int $teacherid, int $time, int $except = 0, bool $demo = false): string {
        global $DB;
        if (self::is_away($teacherid, $time)) {
            return 'away';
        }
        $start = (new DateTimeImmutable("@$time"))->setTimezone(self::zone());
        $minute = $start->format('G') * 60 + (int) $start->format('i');
        $length = $demo ? (int) economy::params()['demo_min'] : self::minutes();
        $fits = array_filter(
            self::windows($teacherid),
            fn($row) => $row->weekday == $start->format('N') && $row->minutestart <= $minute && $minute + $length <= $row->minuteend,
        );
        if (!$fits) {
            return 'outside';
        }
        $monday = $start->modify('monday this week')->setTime(0, 0);
        $span = [$monday->getTimestamp() + self::length(), $monday->modify('+7 days')->getTimestamp()];
        $week = self::lessons($teacherid, ...$span);
        unset($week[$except]);
        $hours = count($week) * economy::lesson_hours() + count(self::demos($teacherid, ...$span)) * self::demo_hours();
        $hours += $demo ? self::demo_hours() : economy::lesson_hours();
        $teacher = $DB->get_record('local_nika_teacher', ['id' => $teacherid], '*', MUST_EXIST);
        return $hours > self::limit($teacher) + 0.001 ? 'overload' : '';
    }

    /**
     * Work of a teacher for one demonstration.
     *
     * @return float hours
     */
    public static function demo_hours(): float {
        return economy::params()['demo_min'] / 60;
    }

    /**
     * Whether a teacher has a day off.
     *
     * @param int $teacherid
     * @param int $time
     * @return bool
     */
    public static function is_away(int $teacherid, int $time): bool {
        global $DB;
        return $DB->record_exists_select('local_nika_absence', 'teacherid = ? AND timestart < ? AND timeend > ?', [$teacherid, $time + self::minutes() * MINSECS, $time]);
    }

    /**
     * Hours of work a week that may be planned.
     *
     * @param stdClass $teacher
     * @return float
     */
    public static function limit(stdClass $teacher): float {
        return $teacher->hours * (100 - $teacher->reserve) / 100;
    }

    /**
     * Free times for a lesson.
     *
     * @param int $teacherid
     * @param int $days how far to look, 0 for the setting of the school
     * @return int[]
     */
    public static function slots(int $teacherid, int $days = 0): array {
        $free = [];
        $days = $days ?: setting::get('slot_days');
        [$minutes, $length, $step] = [self::minutes(), self::length(), (int) setting::get('slot_step')];
        $day = new DateTimeImmutable('today', self::zone());
        $windows = self::windows($teacherid);
        $span = [time(), time() + ($days + 1) * DAYSECS];
        $lessons = [
            ...array_column(self::lessons($teacherid, ...$span), 'timestart'),
            ...array_column(self::demos($teacherid, ...$span), 'timestart'),
        ];
        for ($i = 0; $i < $days; $i++, $day = $day->modify('+1 day')) {
            foreach ($windows as $row) {
                for ($minute = $row->minutestart; $row->weekday == $day->format('N') && $minute + $minutes <= $row->minuteend; $minute += $step) {
                    $time = $day->setTime(intdiv($minute, 60), $minute % 60)->getTimestamp();
                    $busy = array_filter($lessons, fn($lesson) => abs($lesson - $time) < $length);
                    if ($time > time() && !$busy && !self::problem($teacherid, $time)) {
                        $free[] = $time;
                    }
                }
            }
        }
        return $free;
    }

    /**
     * The next weeks: lessons, work around them and the limit.
     *
     * @param stdClass $teacher
     * @param int $count
     * @return array[] start, lessons, demos, hours, limit, percent
     */
    public static function weeks(stdClass $teacher, int $count = 4): array {
        $monday = (new DateTimeImmutable('now', self::zone()))->modify('monday this week')->setTime(0, 0);
        $weeks = [];
        for ($i = 0; $i < $count; $i++, $monday = $monday->modify('+7 days')) {
            $span = [$monday->getTimestamp() + self::length(), $monday->modify('+7 days')->getTimestamp()];
            $lessons = self::lessons($teacher->id, ...$span);
            $demos = self::demos($teacher->id, ...$span);
            $hours = count($lessons) * economy::lesson_hours() + count($demos) * self::demo_hours();
            $weeks[] = [
                'start' => $monday->getTimestamp(),
                'lessons' => $lessons,
                'demos' => $demos,
                'hours' => $hours,
                'limit' => self::limit($teacher),
                'percent' => (int) round($hours / $teacher->hours * 100),
            ];
        }
        return $weeks;
    }

    /**
     * Planned lessons that do not fit the hours any more.
     *
     * @param int $teacherid
     * @return string[] the problem by lesson id
     */
    public static function conflicts(int $teacherid): array {
        $found = [];
        foreach (self::lessons($teacherid, time() + self::length(), time() + YEARSECS) as $lesson) {
            $found[$lesson->id] = $lesson->status === 'planned' ? self::problem($teacherid, (int) $lesson->timestart, (int) $lesson->id) : '';
        }
        return array_filter($found);
    }

    /**
     * Time zone of the school.
     *
     * @return \DateTimeZone
     */
    public static function zone(): \DateTimeZone {
        return \core_date::get_server_timezone_object();
    }
}
