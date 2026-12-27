<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Trial lesson requests: status, time of the trial lesson and the personal link.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\request;
use local_nika\schedule;

require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/nika:managerequests', $context);

$PAGE->set_context($context);
$PAGE->set_url('/local/nika/requests.php');
$PAGE->set_title(get_string('requests', 'local_nika'));
$PAGE->set_heading(get_string('requests', 'local_nika'));
$PAGE->set_primary_active_tab('local_nika_requests');

$id = optional_param('id', 0, PARAM_INT);
if ($id && data_submitted()) {
    $time = schedule::parse_time(optional_param('trialtime', '', PARAM_RAW_TRIMMED));
    local_nika\output_page::act(fn() => request::update(
        $DB->get_record('local_nika_request', ['id' => $id], '*', MUST_EXIST),
        required_param('status', PARAM_ALPHA),
        required_param('format', PARAM_ALPHA),
        $time ? $time->getTimestamp() : 0,
        optional_param('group', 0, PARAM_INT),
        optional_param('reason', '', PARAM_TEXT),
    ), new core\url($PAGE->url, null, "request-$id"));
}

$options = fn(string $prefix, array $keys, string $current): array => array_map(
    fn($key, $name) => ['key' => $key, 'name' => $name, 'selected' => $key === $current],
    $keys,
    array_map(fn($key) => get_string("{$prefix}_$key", 'local_nika'), $keys),
);
$groups = local_nika\cohort::all(request::courseid());
$cards = [];
foreach ($DB->get_records('local_nika_request', null, 'timecreated DESC') as $request) {
    $order = request::order($request);
    $link = request::link($request)->out(false);
    $message = '';
    if (request::is_invited($request)) {
        $message = get_string('message_student', 'local_nika', ['name' => $request->name, 'link' => $link]);
    } else if ($request->status === 'scheduled' && $request->trialtime && !request::is_over($request)) {
        $message = get_string('message_trial', 'local_nika', [
            'name' => $request->name,
            'time' => userdate($request->trialtime, get_string('strftimedaydatetime', 'langconfig')),
            'link' => $link,
        ]);
    }
    $cards[] = [
        'id' => $request->id,
        'name' => $request->name,
        'contact' => $request->contact,
        'received' => local_nika\output_page::time((int) $request->timecreated),
        'level' => get_string("level_$request->level", 'local_nika'),
        'goal' => $request->goal,
        'statuses' => $options('status', request::STATUSES, $request->status),
        'formats' => $options('format', request::FORMATS, $request->format),
        'trialtime' => schedule::field_time((int) $request->trialtime),
        'closed' => in_array($request->status, request::CLOSED, true) && !$message,
        'groups' => $order ? [] : array_values(array_map(fn($group) => [
            'id' => $group->id,
            'name' => format_string($group->name) . ', ' . get_string(
                'group_seats',
                'local_nika',
                ['taken' => $group->taken, 'seats' => $group->seats, 'waiting' => $group->waiting],
            ),
        ], $groups)),
        'order' => $order ? "$order->number, " . get_string("order_$order->status", 'local_nika') : '',
        'orderurl' => $order && has_capability('local/nika:managemoney', $context)
            ? (new core\url('/local/nika/money.php', ['order' => $order->id]))->out(false) : '',
        'hasaccount' => (bool) $request->userid,
        'message' => $message,
        'roomurl' => $request->status === 'scheduled'
            ? (new core\url('/local/nika/classroom.php', ['trial' => $request->id]))->out(false) : '',
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/requests', [
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'requests' => $cards,
]);
echo $OUTPUT->footer();
