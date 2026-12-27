<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


namespace local_nika;

/**
 * The one course the school offers: its date, price and terms.
 *
 * Every page, form and message takes these facts from here. Until the owners approve them,
 * visitors read that they are still to be announced, whatever has been typed into the settings.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class offer {
    /** @var int Lessons in the package. */
    public const LESSONS = 8;

    /** @var int Places in a group. */
    public const SEATS = 4;

    /**
     * Whether the owners have approved the date, the price and the trial lesson terms.
     *
     * @return bool
     */
    public static function is_approved(): bool {
        $config = get_config('local_nika');
        return !empty($config->offerapproved) && !empty($config->offerprice) && !empty($config->offerstart);
    }

    /**
     * Words that replace {start}, {price}, {schedule} and {trial} in the texts.
     *
     * @param string[] $ui texts of the language
     * @return string[]
     */
    public static function facts(array $ui): array {
        if (!self::is_approved()) {
            return [
                'start' => $ui['start_pending'],
                'price' => $ui['price_pending'],
                'schedule' => $ui['schedule_pending'],
                'trial' => $ui['trial_pending'],
            ];
        }
        $config = get_config('local_nika');
        return [
            'start' => userdate(strtotime($config->offerstart), get_string('strftimedate', 'langconfig')),
            'price' => self::money((int) $config->offerprice),
            'schedule' => $config->offerschedule ?: $ui['schedule_pending'],
            'trial' => $ui['trial_approved'],
        ];
    }

    /**
     * An amount for people. Amounts are kept in cents.
     *
     * @param int $cents
     * @return string
     */
    public static function money(int $cents): string {
        $sign = $cents < 0 ? '−' : '';
        $cents = abs($cents);
        $rest = $cents % 100 ? get_string('decsep', 'langconfig') . sprintf('%02d', $cents % 100) : '';
        return $sign . intdiv($cents, 100) . $rest . "\u{00a0}€";
    }
}
