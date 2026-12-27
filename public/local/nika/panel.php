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

use local_nika\cohort;
use local_nika\gates;
use local_nika\ledger;
use local_nika\material;
use local_nika\offer;
use local_nika\output_page;
use local_nika\request;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('panel');

if (data_submitted()) {
    output_page::act(function () {
        $spend = required_param('hours', PARAM_INT);
        if ($spend < 0 || $spend > 60) {
            throw new core\exception\moodle_exception('money_wrong', 'local_nika');
        }
        set_config('teacherhours', $spend, 'local_nika');
    });
}

$courseid = request::courseid();
$balance = ledger::balances();
$groups = cohort::all($courseid);
$seats = array_sum(array_column($groups, 'seats'));
$taken = array_sum(array_column($groups, 'taken'));
$counts = $DB->get_records_sql_menu('SELECT status, COUNT(*) FROM {local_nika_request} GROUP BY status');
$requests = array_sum($counts);
$scheduled = $DB->count_records_select('local_nika_lesson', "status = 'planned' AND timestart BETWEEN ? AND ?", [time(), time() + WEEKSECS]);
$hours = (int) get_config('local_nika', 'teacherhours');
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
        $figure('week', $hours ? get_string('panel_load', 'local_nika', ['hours' => $scheduled, 'percent' => round($scheduled / $hours * 100)]) : (string) $scheduled),
        $figure('approved', count(array_filter($materials, fn($row) => $row->status === 'approved')) . ' / ' . count($materials)),
    ],
    'funnel' => array_map(fn($key) => [
        'name' => get_string("status_$key", 'local_nika'),
        'count' => (int) ($counts[$key] ?? 0),
        'width' => $requests ? round(($counts[$key] ?? 0) / $requests * 100) : 0,
    ], request::STATUSES),
    'groups' => array_values(array_map(fn($group) => [
        'name' => format_string($group->name),
        'seats' => get_string('group_seats', 'local_nika', ['taken' => $group->taken, 'seats' => $group->seats, 'waiting' => $group->waiting]),
    ], $groups)),
    'hours' => $hours,
    'gates' => array_map(fn($key) => ['state' => $key, 'name' => get_string("gate_$key", 'local_nika'), 'count' => $status[$key] ?? 0], gates::STATUSES),
    'go' => gates::is_go(),
    'gatesurl' => (new core\url('/local/nika/gates.php'))->out(false),
    'offerapproved' => offer::is_approved(),
    'open' => local_nika\site::is_open(),
    'changes' => array_values(array_map(fn($change) => [
        'time' => output_page::time($change->timecreated),
        'who' => $change->userid ? fullname(core_user::get_user($change->userid)) : '',
        'what' => get_string("change_$change->item", 'local_nika') . ($change->itemid ? " $change->itemid" : ''),
        'text' => trim("$change->oldvalue → $change->newvalue", ' →') . ($change->reason !== '' ? ". $change->reason" : ''),
    ], $DB->get_records('local_nika_change', null, 'id DESC', '*', 0, 10))),
]);
