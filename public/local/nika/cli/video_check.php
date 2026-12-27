<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Makes two personal links to one video room, to try the video server with real devices and without passwords.
 *
 * Works only while the school is closed to visitors. The links are valid for two days, the next call replaces them.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

if (local_nika\site::is_open()) {
    cli_error('The school is open. Plan a demonstration instead.');
}

$transaction = $DB->start_delegated_transaction();
foreach ($DB->get_fieldset('local_nika_demo', 'id', ['status' => 'check']) as $id) {
    $DB->delete_records('local_nika_request', ['demoid' => $id]);
    $DB->delete_records('local_nika_demo', ['id' => $id]);
}
$demoid = $DB->insert_record('local_nika_demo', (object) [
    'timestart' => time(),
    'seats' => 2,
    'teacherid' => (int) local_nika\teacher::get(0)->id,
    'status' => 'check',
    'timecreated' => time(),
]);
set_config('visithours', 48, 'local_nika');
foreach (['Телефон', 'Компьютер'] as $name) {
    $request = (object) [
        'name' => $name,
        'contact' => 'video-check',
        'level' => 'unsure',
        'format' => 'group',
        'goal' => '',
        'lang' => 'ru',
        'status' => 'scheduled',
        'demoid' => $demoid,
        'trialtime' => time(),
        'accesskey' => random_string(32),
        'timecreated' => time(),
        'timemodified' => time(),
    ];
    $DB->insert_record('local_nika_request', $request);
    $link = local_nika\request::link($request);
    $link->param('lang', 'ru');
    cli_writeln("$name: " . $link->out(false));
}
$transaction->allow_commit();
