<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Plan and fact, money of the next weeks, products, reasons of students who left.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\ledger;
use local_nika\offer;
use local_nika\output_page;
use local_nika\plan;
use local_nika\product;
use local_nika\renewal;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('plan');
$PAGE->set_primary_active_tab('local_nika_panel');

$money = offer::money(...);
$cover = ledger::cover();
$names = array_column(product::all(), 'name', 'code');
$products = plan::products();
output_page::show('plan', [
    'test' => ledger::is_test(),
    'figures' => array_map(
        fn($key) => ['name' => get_string("plan_$key", 'local_nika'), 'value' => $money($cover[$key]), 'bad' => $key === 'free' && $cover[$key] < 0],
        ['bank', 'reserve', 'free'],
    ),
    'lines' => plan::compare(),
    'weeks' => array_map(fn($week) => [
        'start' => userdate($week['start'], '%d.%m'),
        'in' => $money($week['in']),
        'out' => $money($week['out']),
        'balance' => $money($week['balance']),
        'bad' => $week['balance'] < 0,
    ], plan::forecast()),
    'products' => array_map(fn($code, $row) => ['name' => $names[$code] ?? get_string('plan_common', 'local_nika')] + array_map($money, $row), array_keys($products), $products),
    'reasons' => renewal::reasons(),
    'moneyurl' => (new core\url('/local/nika/money.php'))->out(false),
]);
