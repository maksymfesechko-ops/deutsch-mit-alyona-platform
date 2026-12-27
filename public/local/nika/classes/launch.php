<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;

/**
 * First set-up of the school: seven steps from closed tests to open sales.
 *
 * A confirmation belongs to the values it was given for. When they change, it has to be given again.
 */
class launch {
    /** @var string[] Steps in order. */
    public const STEPS = ['materials', 'schedule', 'finance', 'price', 'teacher', 'contact', 'open'];

    /** @var string[] Steps a person confirms, and who: the teacher for the own work, the owner for the business. */
    public const CONFIRMED_BY = ['schedule' => 'teacher', 'finance' => 'owner', 'price' => 'owner', 'teacher' => 'teacher'];

    /**
     * Whether a step is done.
     *
     * @param string $step
     * @return bool
     */
    public static function is_done(string $step): bool {
        return match ($step) {
            'materials' => !self::unapproved(),
            'contact' => !in_array(false, self::connections(), true),
            'open' => site::is_open(),
            'price' => self::is_confirmed($step) && offer::is_approved(),
            default => self::is_confirmed($step),
        };
    }

    /**
     * Lessons of the package that the teacher has not approved.
     *
     * @return string[] names
     */
    public static function unapproved(): array {
        global $DB;
        $courseid = $DB->get_field('course', 'id', ['shortname' => course_pack::COURSE]);
        $all = $courseid ? material::all($courseid) : [];
        $open = array_filter($all, fn($row) => !in_array($row->status, material::TEACHER, true));
        return $all ? array_map(fn($row) => ($row->number ? "$row->number. " : '') . format_string($row->name), array_values($open)) : ['?'];
    }

    /**
     * What connects the school with people.
     *
     * @return bool[]
     */
    public static function connections(): array {
        global $CFG;
        $config = get_config('local_nika');
        return [
            'mail' => !empty($CFG->smtphosts),
            'video' => !empty($config->videourl) && !empty($config->videokey) && !empty($config->videosecret),
            'support' => !empty($CFG->supportemail) && !str_ends_with($CFG->supportemail, 'example.com'),
        ];
    }

    /**
     * Whether the present values of a step are confirmed.
     *
     * @param string $step
     * @return bool
     */
    public static function is_confirmed(string $step): bool {
        $row = self::confirmation($step);
        return $row && $row['value'] === self::value($step);
    }

    /**
     * The last confirmation of a step, also when the values have changed since.
     *
     * @param string $step
     * @return array|null value, userid and time
     */
    public static function confirmation(string $step): ?array {
        return json_decode((string) get_config('local_nika', "confirmed_$step"), true) ?: null;
    }

    /**
     * Whether this person may confirm a step. Nobody confirms the work of the teacher in the teacher's place.
     *
     * @param string $step
     * @return bool
     */
    public static function may_confirm(string $step): bool {
        global $USER;
        return match (self::CONFIRMED_BY[$step] ?? '') {
            'teacher' => teacher::get()->userid == $USER->id,
            'owner' => has_capability('local/nika:manageschool', \context_system::instance()),
            default => false,
        };
    }

    /**
     * Confirm the present values of a step.
     *
     * @param string $step
     */
    public static function confirm(string $step): void {
        global $USER;
        if (!self::may_confirm($step)) {
            throw new moodle_exception('launch_notyours', 'local_nika');
        }
        if ($step === 'price') {
            set_config('offerapproved', 1, 'local_nika');
            if (!offer::is_approved()) {
                set_config('offerapproved', 0, 'local_nika');
                throw new moodle_exception('launch_noprice', 'local_nika');
            }
        }
        set_config("confirmed_$step", json_encode(['value' => self::value($step), 'userid' => (int) $USER->id, 'time' => time()]), 'local_nika');
        audit::log('launch', array_search($step, self::STEPS) + 1, '', get_string('launch_confirmed', 'local_nika'));
    }

    /**
     * Change the offer. Visitors read "to be announced" until the new values are confirmed.
     *
     * @param int $cents
     * @param string $start day, yyyy-mm-dd or empty
     * @param string $schedule for people, for example "Tuesday and Thursday, 19:00"
     */
    public static function set_offer(int $cents, string $start, string $schedule): void {
        if ($cents < 0 || $start !== '' && !\DateTimeImmutable::createFromFormat('!Y-m-d', $start)) {
            throw new moodle_exception('launch_noprice', 'local_nika');
        }
        $before = self::value('price');
        set_config('offerprice', $cents, 'local_nika');
        set_config('offerstart', $start, 'local_nika');
        set_config('offerschedule', $schedule, 'local_nika');
        if (self::value('price') !== $before) {
            set_config('offerapproved', 0, 'local_nika');
            audit::log('price', 0, self::spoken($before), self::spoken(self::value('price')));
        }
    }

    /**
     * What keeps the school from opening.
     *
     * @return string[] names of steps and directions
     */
    public static function obstacles(): array {
        $steps = array_filter(array_slice(self::STEPS, 0, -1), fn($step) => !self::is_done($step));
        return [
            ...array_map(fn($step) => get_string("launch_$step", 'local_nika'), array_values($steps)),
            ...array_map(fn($key) => get_string('gates', 'local_nika') . ': ' . get_string("direction_$key", 'local_nika'), gates::missing('sales')),
        ];
    }

    /**
     * Open the website and the sales, or close them again.
     *
     * @param bool $open
     */
    public static function set_open(bool $open): void {
        require_capability('local/nika:manageschool', \context_system::instance());
        if ($open && self::obstacles()) {
            throw new moodle_exception('launch_notready', 'local_nika');
        }
        set_config('open', (int) $open, 'local_nika');
        if ($open) {
            set_config('realmoney', 1, 'local_nika');
        }
        material::apply_preview();
        audit::log('launch', count(self::STEPS), '', get_string($open ? 'launch_isopen' : 'launch_isclosed', 'local_nika'));
    }

    /**
     * The values a confirmation is about.
     *
     * @param string $step
     * @return string
     */
    private static function value(string $step): string {
        $config = get_config('local_nika');
        return match ($step) {
            // Every teacher and all hours, in a form that does not depend on the language.
            'schedule' => json_encode(array_map(fn($teacher) => [
                $teacher->hours,
                $teacher->reserve,
                array_values(array_map(fn($row) => "$row->weekday $row->minutestart $row->minuteend", availability::windows($teacher->id))),
            ], array_values(teacher::all()))),
            'finance' => sha1(json_encode(economy::params())),
            'price' => implode(' | ', [$config->offerprice ?? '', $config->offerstart ?? '', $config->offerschedule ?? '']),
            'teacher' => sha1(json_encode(array_column(teacher::all(), 'data'))),
        };
    }

    /**
     * The offer for the list of changes, with the price in euros.
     *
     * @param string $offer price in cents, date and days
     * @return string
     */
    private static function spoken(string $offer): string {
        $parts = array_map('trim', explode('|', $offer));
        $parts[0] = offer::money((int) $parts[0]);
        return implode(', ', array_filter($parts));
    }
}
