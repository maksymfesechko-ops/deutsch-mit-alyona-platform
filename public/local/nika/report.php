<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The report after a package: the teacher adds a few words and sends it, the student reads it.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\orders;
use local_nika\output_page;
use local_nika\renewal;
use local_nika\service;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$order = orders::get(required_param('order', PARAM_INT));
$context = context_course::instance((int) $DB->get_field('groups', 'courseid', ['id' => $order->groupid], MUST_EXIST));
$teacher = has_capability('local/nika:teach', $context);
if (!$teacher && ($order->userid != $USER->id || !$order->report)) {
    throw new core\exception\moodle_exception('nopermissions', 'error', '', get_string('report', 'local_nika'));
}
output_page::start('report', ['order' => $order->id]);
$PAGE->set_primary_active_tab($teacher ? 'local_nika_students' : 'local_nika_progress');
if (!$order->userid || !service::data()) {
    throw new core\exception\moodle_exception('report_nodata', 'local_nika');
}
if ($teacher && data_submitted()) {
    output_page::act(function () use ($order) {
        $send = optional_param('send', false, PARAM_BOOL);
        renewal::save_report($order, required_param('word', PARAM_TEXT), $send);
        return $send ? get_string('report_sent', 'local_nika') : '';
    });
}

$titles = array_map(fn($text) => service::text($text), array_intersect_key(service::data()['report'], array_flip(['title', 's1', 's2', 's3', 's4', 's5', 's6'])));
output_page::show('report', service::report(service::figures($order)) + [
    'titles' => $titles,
    'teacher' => $teacher,
    'person' => $teacher ? fullname(core_user::get_user($order->userid)) : '',
    'number' => $order->number,
    'senttime' => output_page::time((int) $order->report),
    'word' => (string) $order->teacherword,
    'progressurl' => (new core\url('/local/nika/progress.php', $teacher ? ['user' => $order->userid, 'course' => $DB->get_field('groups', 'courseid', ['id' => $order->groupid])] : null))->out(false),
]);
