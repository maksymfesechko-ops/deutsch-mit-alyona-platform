<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The owner's view of the school: seats, requests, lessons, money and gates.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\availability;
use local_nika\cohort;
use local_nika\gates;
use local_nika\ledger;
use local_nika\material;
use local_nika\plan;
use local_nika\offer;
use local_nika\output_page;
use local_nika\request;
use local_nika\teacher;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('panel');

$courseid = request::courseid();
$balance = ledger::balances();
$groups = cohort::all($courseid);
$seats = array_sum(array_column($groups, 'seats'));
$taken = array_sum(array_column($groups, 'taken'));
$sources = [];
foreach ($DB->get_records_sql_menu("SELECT source, COUNT(*) FROM {local_nika_request} WHERE test = ? GROUP BY source ORDER BY COUNT(*) DESC", [(int) ledger::is_test()]) as $source => $count) {
    $sources[get_string($source === '' ? 'control_nodata' : "source_$source", 'local_nika')] = (int) $count;
}
$bars = fn(array $counts) => array_map(fn($name, $count) => [
    'name' => $name,
    'count' => $count,
    'width' => round($count / max(1, ...array_values($counts)) * 100),
], array_keys($counts), $counts);
$load = array_map(fn($teacher) => availability::weeks($teacher, 1)[0], teacher::all());
$hours = array_sum(array_column(teacher::all(), 'hours'));
$planned = array_sum(array_column($load, 'hours'));
$materials = material::all($courseid);
$status = array_count_values(array_column(gates::latest(), 'status'));
$figure = fn(string $name, string $value, string $page = '') => [
    'name' => get_string("panel_$name", 'local_nika'),
    'value' => $value,
    'url' => $page ? (new core\url("/local/nika/$page.php"))->out(false) : '',
];

output_page::show('panel', [
    'test' => ledger::is_test(),
    'figures' => [
        $figure('seats', "$taken / $seats"),
        $figure('waiting', (string) array_sum(array_column($groups, 'waiting'))),
        $figure('cash', offer::money($balance['bank']), 'money'),
        $figure('advance', offer::money(max(0, -$balance['lessons'] - $balance['owed'])), 'money'),
        $figure('debt', offer::money($balance['owed']), 'money'),
        $figure('result', offer::money(-$balance['income'] - $balance['expense']), 'money'),
        $figure('week', get_string('panel_load', 'local_nika', ['hours' => format_float($planned, 1, true, true), 'percent' => round($planned / $hours * 100)]), 'availability'),
        $figure('approved', count(array_filter($materials, fn($row) => in_array($row->status, material::TEACHER))) . ' / ' . count($materials)),
    ],
    'funnel' => $bars(plan::funnel()),
    'sources' => $bars($sources),
    'groups' => array_values(array_map(fn($group) => [
        'name' => format_string($group->name),
        'seats' => get_string('group_seats', 'local_nika', ['taken' => $group->taken, 'seats' => $group->seats, 'waiting' => $group->waiting]),
    ], $groups)),
    'pages' => array_map(fn($name) => ['name' => get_string($name, 'local_nika'), 'url' => (new core\url("/local/nika/$name.php"))->out(false)], [...(local_nika\system_map::is_installed() ? ['map'] : []), 'launch', 'configure', 'products', 'economy', 'control', 'plan', 'availability', 'teacher', 'gates']),
    'gates' => array_map(fn($key) => ['state' => $key, 'name' => get_string("gate_$key", 'local_nika'), 'count' => $status[$key] ?? 0], gates::STATUSES),
    'go' => gates::is_go(),
    'gatesurl' => (new core\url('/local/nika/gates.php'))->out(false),
    'offerapproved' => offer::is_approved(),
    'open' => local_nika\site::is_open(),
    'changes' => array_values(array_map(fn($change) => [
        'time' => output_page::time($change->timecreated),
        'who' => $change->userid ? fullname(core_user::get_user($change->userid)) : '',
        'what' => get_string("change_$change->item", 'local_nika') . ($change->itemid ? " $change->itemid" : ''),
        'text' => local_nika\audit::describe($change),
    ], $DB->get_records('local_nika_change', null, 'id DESC', '*', 0, 10))),
]);
