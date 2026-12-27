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
 * Products and tariffs of the school. Every page, order and calculation takes prices, dates and sizes from here.
 */
class product {
    /** @var string The product on sale first. */
    public const START = 'START';

    /** @var string[] Tested inside the school, planned for later. */
    public const STATUSES = ['closed', 'future'];

    /** @var array[] Business model of 27.12.2026. Prices are in cents, 0 means that there is no price yet. */
    private const DEFAULTS = [
        [
            'code' => self::START, 'name' => 'START', 'status' => 'closed', 'release' => 'R1.0', 'unit' => 'package',
            'price' => 12900, 'renewalprice' => 13900, 'seats' => 4, 'lessons' => 8, 'minutes' => 60, 'weeks' => 4,
            'startdate' => '2027-02-09', 'weekdays' => '2,4', 'minutestart' => 19 * 60,
        ],
        ['code' => 'ACADEMY', 'name' => 'Deutsch Academy', 'release' => 'R1.2–R1.5', 'unit' => 'open', 'price' => 0],
        ['code' => 'PERSONAL', 'name' => 'Deutsch Personal', 'release' => 'R1.6', 'unit' => 'hour', 'price' => 4900],
        ['code' => 'PAIR', 'name' => 'Deutsch Personal, 2', 'release' => 'R1.6', 'unit' => 'hourperson', 'price' => 2900],
        ['code' => 'DIGITAL', 'name' => 'Deutsch Digital', 'release' => 'R1.6', 'unit' => 'month', 'price' => 1490],
        ['code' => 'CLUB', 'name' => 'Deutsch Club', 'release' => 'R1.6', 'unit' => 'meeting', 'price' => 1000],
        ['code' => 'BUSINESS', 'name' => 'Deutsch Business', 'release' => 'R1.6', 'unit' => 'individual', 'price' => 0],
    ];

    /** @var array[] Numbers that can be changed: least and most. */
    private const LIMITS = [
        'price' => [0, 500000], 'renewalprice' => [0, 500000], 'seats' => [1, 8], 'lessons' => [1, 100], 'minutes' => [15, 180], 'weeks' => [1, 26],
        'minutestart' => [0, 1439],
    ];

    /**
     * Put the products into an empty register.
     */
    public static function seed(): void {
        global $DB;
        foreach (self::DEFAULTS as $i => $product) {
            if (!$DB->record_exists('local_nika_product', ['code' => $product['code']])) {
                $DB->insert_record('local_nika_product', (object) ($product + ['status' => 'future', 'sortorder' => $i, 'timemodified' => time()]));
            }
        }
    }

    /**
     * One product.
     *
     * @param string $code
     * @return stdClass
     */
    public static function get(string $code = self::START): stdClass {
        global $DB;
        return $DB->get_record('local_nika_product', ['code' => $code], '*', MUST_EXIST);
    }

    /**
     * All products in order.
     *
     * @return stdClass[]
     */
    public static function all(): array {
        global $DB;
        return $DB->get_records('local_nika_product', null, 'sortorder');
    }

    /**
     * Change a product. Orders keep the price they were made with. A changed offer waits for a new confirmation.
     *
     * @param string $code
     * @param array $values fields of the table
     */
    public static function save(string $code, array $values): void {
        global $DB;
        $old = self::get($code);
        $change = [];
        foreach (array_intersect_key($values, self::LIMITS) as $name => $value) {
            [$least, $most] = self::LIMITS[$name];
            if (!is_numeric($value) || $value != (int) $value || $value < $least || $value > $most) {
                throw new moodle_exception('product_wrong', 'local_nika', '', get_string("product_$name", 'local_nika'));
            }
            $change[$name] = (int) $value;
        }
        if (isset($values['startdate'])) {
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $values['startdate']);
            if ($values['startdate'] !== '' && $day?->format('Y-m-d') !== $values['startdate']) {
                throw new moodle_exception('product_wrong', 'local_nika', '', get_string('product_startdate', 'local_nika'));
            }
            $change['startdate'] = $values['startdate'];
        }
        if (isset($values['weekdays'])) {
            $change['weekdays'] = implode(',', array_intersect(range(1, 7), $values['weekdays']));
        }
        $change = array_filter($change, fn($value, $name) => (string) $old->$name !== (string) $value, ARRAY_FILTER_USE_BOTH);
        if (!$change) {
            return;
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('local_nika_product', (object) ($change + ['id' => $old->id, 'timemodified' => time()]));
        $show = fn(array $row) => implode(', ', array_map(
            fn($name) => get_string("product_$name", 'local_nika') . ' ' . (str_contains($name, 'price') ? offer::money((int) $row[$name]) : $row[$name]),
            array_keys($change),
        ));
        audit::log('product', $old->id, $show((array) $old), $show($change), $old->name);
        if ($code === self::START) {
            set_config('offerapproved', 0, 'local_nika');
        }
        $transaction->allow_commit();
    }

    /**
     * Days of the week, 1 is Monday.
     *
     * @param stdClass $product
     * @return int[]
     */
    public static function weekdays(stdClass $product): array {
        return array_map(intval(...), array_filter(explode(',', $product->weekdays)));
    }

    /**
     * The hour the lessons begin, hh:mm.
     *
     * @param stdClass $product
     * @return string
     */
    public static function clock(stdClass $product): string {
        return sprintf('%02d:%02d', intdiv($product->minutestart, 60), $product->minutestart % 60);
    }

    /**
     * Days and hour in the language of the reader.
     *
     * @param stdClass $product
     * @return string
     */
    public static function schedule(stdClass $product): string {
        $monday = strtotime('monday 12:00');
        $days = array_map(fn($day) => userdate($monday + ($day - 1) * DAYSECS, '%A'), self::weekdays($product));
        return $days ? implode(', ', $days) . ', ' . self::clock($product) : '';
    }

    /**
     * The first lesson as a time, 0 when there is no date.
     *
     * @param stdClass $product
     * @return int
     */
    public static function first_lesson(stdClass $product): int {
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$product->startdate " . self::clock($product), availability::zone());
        return $time ? $time->getTimestamp() : 0;
    }
}
