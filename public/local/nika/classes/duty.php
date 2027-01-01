<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * Regular duties of the staff on the page "Today": what comes back every day, week, month, quarter and year. What the school can see
 * by itself, such as homework to check, is no duty: "Today" shows it when it is there.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class duty {
    /** @var string[] How often a duty comes back. */
    public const PERIODS = ['day', 'week', 'month', 'quarter', 'year'];

    /** @var array[] Ready duties by module of settings: period and page. They are proposals, no rule of the school names them. */
    public const READY = [
        'duties' => [
            'lessonplans' => ['week', 'materials'],
            'hours' => ['week', 'availability'],
            'absent' => ['week', 'students'],
            'mistakes' => ['month', 'students'],
            'profile' => ['year', 'teacher'],
        ],
        'ownduties' => [
            'planfact' => ['week', 'plan'],
            'bank' => ['month', 'money'],
            'norms' => ['quarter', 'economy'],
            'gates' => ['quarter', 'gates'],
            'documents' => ['year', 'launch'],
        ],
    ];

    /** @var string Preference with the time of the last tick of each duty. */
    public const PREFERENCE = 'local_nika_duties';

    /** @var int The most characters a preference holds. */
    private const ROOM = 1333;

    /**
     * Duties of a module that count now.
     *
     * @param string $module duties or ownduties
     * @return array[] period, text, url and proposal by key
     */
    private static function all(string $module): array {
        $duties = [];
        $chosen = setting::list("{$module}_ready");
        foreach (self::READY[$module] as $name => [$period, $page]) {
            if (in_array($name, $chosen, true)) {
                $duties[$name] = [
                    'period' => $period,
                    'text' => get_string("duty_$name", 'local_nika'),
                    'url' => (new \core\url("/local/nika/$page.php"))->out(false),
                    'proposal' => !setting::get("{$module}_agreed"),
                ];
            }
        }
        foreach (self::PERIODS as $period) {
            foreach (array_unique(array_filter(array_map(trim(...), explode("\n", setting::get("{$module}_$period"))))) as $text) {
                $duties['d' . substr(sha1("$period $text"), 0, 8)] = ['period' => $period, 'text' => $text, 'url' => '', 'proposal' => false];
            }
        }
        return $duties;
    }

    /**
     * When the current day, week, month, quarter or year of this person has begun.
     *
     * @param string $period
     * @param int $now
     * @return int
     */
    public static function start(string $period, int $now): int {
        $day = (new \DateTimeImmutable("@$now"))->setTimezone(\core_date::get_user_timezone_object())->setTime(0, 0);
        [$year, $month] = [(int) $day->format('Y'), (int) $day->format('n')];
        $start = match ($period) {
            'day' => $day,
            'week' => $day->modify('monday this week'),
            'month' => $day->setDate($year, $month, 1),
            'quarter' => $day->setDate($year, $month - ($month - 1) % 3, 1),
            'year' => $day->setDate($year, 1, 1),
        };
        return $start->getTimestamp();
    }

    /**
     * Last ticks of this person.
     *
     * @return int[] times by key
     */
    private static function ticks(): array {
        return array_map(intval(...), (array) json_decode((string) get_user_preferences(self::PREFERENCE, '{}'), true));
    }

    /**
     * Duties for the page: what is still to do in its period, and what was ticked today.
     *
     * @param string[] $modules
     * @return array[]
     */
    public static function export(array $modules): array {
        $ticks = self::ticks();
        $today = self::start('day', time());
        $rows = [];
        foreach (array_merge(...array_map(self::all(...), $modules)) as $key => $duty) {
            $time = $ticks[$key] ?? 0;
            $done = $time >= self::start($duty['period'], time());
            if (!$done || $time >= $today) {
                $rows[] = ['key' => (string) $key, 'done' => $done, 'when' => get_string("duty_$duty[period]", 'local_nika')] + $duty;
            }
        }
        usort($rows, fn($a, $b) => array_search($a['period'], self::PERIODS, true) <=> array_search($b['period'], self::PERIODS, true));
        return $rows;
    }

    /**
     * Modules of duties of this person.
     *
     * @return string[]
     */
    public static function modules(): array {
        $courseid = enrol_get_my_courses() ? classroom::my_course() : 0;
        return array_keys(array_filter([
            'duties' => $courseid && has_capability('local/nika:teach', \context_course::instance($courseid)),
            'ownduties' => has_capability('local/nika:manageschool', \context_system::instance()),
        ]));
    }

    /**
     * Tick a duty, or take the tick back.
     *
     * @param string $key
     * @param bool $done
     */
    public static function tick(string $key, bool $done): void {
        $duties = array_merge(...array_map(self::all(...), self::modules()));
        if (!isset($duties[$key])) {
            throw new \core\exception\moodle_exception('invalidrecord', 'error', '', 'duty');
        }
        // Duties the school no longer has are forgotten.
        $ticks = array_intersect_key(self::ticks(), $duties);
        unset($ticks[$key]);
        if ($done) {
            $ticks[$key] = time();
        }
        asort($ticks);
        while (strlen(json_encode($ticks)) > self::ROOM) {
            unset($ticks[array_key_first($ticks)]);
        }
        set_user_preference(self::PREFERENCE, json_encode((object) $ticks));
    }
}
