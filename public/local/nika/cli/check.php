<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Tells whether the school is in order: counts to compare before and after a restore, the ledger, the cron, the video server, the checker of homework.
 *
 * Ends with code 1 when something needs attention. With --notify the administrators and the owner get an email when the state changes.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');

[$options] = cli_get_params(['notify' => false]);

$release = core_plugin_manager::instance()->get_plugin_info('local_nika')->release;
cli_writeln("release: $release");
$tables = ['user', 'local_nika_order', 'local_nika_entry', 'local_nika_posting', 'local_nika_lesson', 'local_nika_attendance', 'local_nika_material', 'files'];
foreach ($tables as $table) {
    cli_writeln("$table: " . $DB->count_records($table));
}

$problems = [];
if ($unbalanced = local_nika\ledger::unbalanced()) {
    $problems[] = "$unbalanced entries of the ledger do not balance";
}
$last = (int) $DB->get_field_sql('SELECT MAX(lastruntime) FROM {task_scheduled}');
if ($last < time() - 15 * MINSECS) {
    $problems[] = 'cron has not run for 15 minutes';
}
$video = (string) get_config('local_nika', 'videourl');
if ($video !== '') {
    // The video server refuses a visitor without a pass. No other program answers this way.
    $curl = new curl(['ignoresecurity' => true]);
    $curl->get(preg_replace('/^ws/', 'http', rtrim($video, '/')) . '/rtc/validate', [], ['CURLOPT_TIMEOUT' => 5]);
    if (($curl->get_info()['http_code'] ?? 0) !== 401) {
        $problems[] = 'the video server does not answer';
    }
}
$pronunciation = (string) get_config('local_nika', 'pronunciationurl');
if ($pronunciation !== '') {
    $curl = new curl(['ignoresecurity' => true]);
    $curl->get(rtrim($pronunciation, '/') . '/health', [], ['CURLOPT_TIMEOUT' => 5]);
    if (($curl->get_info()['http_code'] ?? 0) !== 200) {
        $problems[] = 'the pronunciation check does not answer';
    }
}
$checker = (string) get_config('assignfeedback_nika', 'url');
if ($checker !== '') {
    $curl = new curl(['ignoresecurity' => true, 'proxy' => false]);
    $curl->get("$checker/v2/languages", [], ['CURLOPT_TIMEOUT' => 5]);
    if (($curl->get_info()['http_code'] ?? 0) !== 200) {
        $problems[] = 'the checker of homework does not answer';
    }
}
if (local_nika\talk::is_open()) {
    $curl = new curl(['ignoresecurity' => true, 'proxy' => false]);
    $curl->get('http://127.0.0.1:8083/', [], ['CURLOPT_TIMEOUT' => 5]);
    if (($curl->get_info()['http_code'] ?? 0) !== 200) {
        $problems[] = 'the speaking partner does not answer';
    }
}
$total = disk_total_space($CFG->dataroot);
if ($total && disk_free_space($CFG->dataroot) / $total < 0.1) {
    $problems[] = 'less than 10% of the disk is free';
}
// The script school-backup leaves the time of the last whole copy here.
$backup = (int) get_config('local_nika', 'lastbackup');
if ($backup && $backup < time() - 26 * HOURSECS) {
    $problems[] = 'no backup for more than a day';
}
foreach ($problems as $problem) {
    cli_writeln("PROBLEM: $problem");
}
cli_writeln($problems ? 'Needs attention.' : 'Everything is in order.');

$state = implode("\n", $problems);
if ($options['notify'] && $state !== (string) get_config('local_nika', 'health')) {
    $people = get_admins() + get_users_by_capability(context_system::instance(), 'local/nika:manageschool');
    foreach ($people as $user) {
        $strings = get_string_manager();
        $subject = $strings->get_string($problems ? 'health_bad' : 'health_good', 'local_nika', null, $user->lang);
        email_to_user($user, core_user::get_noreply_user(), $subject, "$subject\n\n$state\n\n$CFG->wwwroot");
    }
    set_config('health', $state, 'local_nika');
}
if ($options['notify']) {
    set_config('healthtime', time(), 'local_nika');
}
exit($problems ? 1 : 0);
