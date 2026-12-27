<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Products and tariffs of the school.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\offer;
use local_nika\output_page;
use local_nika\product;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('products');
$PAGE->set_primary_active_tab('local_nika_panel');

if (data_submitted()) {
    output_page::act(function () {
        $code = required_param('code', PARAM_ALPHA);
        $values = array_map(fn($value) => str_replace(',', '.', $value), required_param_array('value', PARAM_RAW_TRIMMED));
        foreach (['price', 'renewalprice'] as $name) {
            if (isset($values[$name]) && is_numeric($values[$name])) {
                $values[$name] = (int) round($values[$name] * 100);
            }
        }
        if ($code === product::START) {
            $clock = explode(':', $values['clock'] ?? '');
            $values['minutestart'] = count($clock) >= 2 ? (int) $clock[0] * 60 + (int) $clock[1] : -1;
            $values['weekdays'] = optional_param_array('weekdays', [], PARAM_INT);
        }
        product::save($code, $values);
    });
}

$monday = strtotime('monday 12:00');
$field = fn(stdClass $product, string $name, string $type = 'number') => [
    'key' => $name,
    'name' => get_string("product_$name", 'local_nika'),
    'type' => $type,
    'value' => match (true) {
        str_contains($name, 'price') => sprintf('%.2f', $product->$name / 100),
        $name === 'clock' => product::clock($product),
        default => $product->$name,
    },
    'step' => str_contains($name, 'price') ? '0.01' : '',
];
output_page::show('products', [
    'approved' => offer::is_approved(),
    'launchurl' => (new core\url('/local/nika/launch.php', null, 'price'))->out(false),
    'products' => array_values(array_map(function (stdClass $product) use ($field, $monday) {
        $start = $product->code === product::START;
        return [
            'code' => $product->code,
            'name' => $product->name,
            'text' => get_string("product_text_$product->code", 'local_nika'),
            'release' => $product->release,
            'status' => get_string("product_$product->status", 'local_nika'),
            'unit' => get_string("unit_$product->unit", 'local_nika'),
            'price' => $product->price ? offer::money((int) $product->price) : get_string('product_noprice', 'local_nika'),
            'renewalprice' => $product->renewalprice ? offer::money((int) $product->renewalprice) : '',
            'start' => $start,
            'fields' => $start ? [
                $field($product, 'price'), $field($product, 'renewalprice'), $field($product, 'seats'), $field($product, 'lessons'), $field($product, 'minutes'),
                $field($product, 'weeks'), $field($product, 'startdate', 'date'), $field($product, 'clock', 'time'),
            ] : [$field($product, 'price')],
            'weekdays' => $start ? array_map(fn($day) => [
                'number' => $day,
                'name' => userdate($monday + ($day - 1) * DAYSECS, '%a'),
                'checked' => in_array($day, product::weekdays($product), true),
            ], range(1, 7)) : [],
        ];
    }, product::all())),
]);
