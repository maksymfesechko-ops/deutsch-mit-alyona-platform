<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Release gates with the last check of each.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\gates;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('gates');
$PAGE->set_primary_active_tab('local_nika_panel');

if (data_submitted()) {
    $code = required_param('code', PARAM_ALPHANUM);
    output_page::act(function () use ($code) {
        gates::record(
            $code,
            required_param('status', PARAM_ALPHA),
            required_param('version', PARAM_TEXT),
            required_param('actual', PARAM_TEXT),
            required_param('evidence', PARAM_TEXT),
        );
    }, new core\url($PAGE->url, null, $code));
}

$rows = array_map(fn($gate) => [
    'code' => $gate->code,
    'name' => get_string("gate_$gate->code", 'local_nika'),
    'owner' => get_string('owner_' . gates::GATES[$gate->code], 'local_nika'),
    'state' => $gate->status,
    'status' => get_string("gate_$gate->status", 'local_nika'),
    'actual' => $gate->actual,
    'evidence' => $gate->evidence,
    'version' => $gate->version,
    'time' => output_page::time((int) $gate->timecreated),
    'statuses' => output_page::options('gate', gates::STATUSES, $gate->status),
], array_values(gates::latest()));
$directions = gates::directions();
output_page::show('gates', [
    'go' => gates::is_go(),
    'directions' => array_map(fn($key) => [
        'name' => get_string("direction_$key", 'local_nika'),
        'state' => $directions[$key],
        'status' => get_string("gate_$directions[$key]", 'local_nika'),
        'gates' => array_map(fn($code) => ['code' => $code], gates::DIRECTIONS[$key]),
    ], array_keys($directions)),
    'permissions' => array_map(fn($what) => [
        'name' => get_string("permission_$what", 'local_nika'),
        'missing' => implode(', ', array_map(fn($key) => get_string("direction_$key", 'local_nika'), gates::missing($what))),
    ], array_keys(gates::PERMISSIONS)),
    'gates' => $rows,
]);
