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

use local_nika\demo;
use local_nika\request;
use local_nika\schedule;
use local_nika\service;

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
$do = optional_param('do', '', PARAM_ALPHA);
if ($do && data_submitted()) {
    local_nika\output_page::act(function () use ($do, $id) {
        switch ($do) {
            case 'adddemo':
                $time = schedule::parse_time(required_param('start', PARAM_RAW_TRIMMED));
                demo::add($time ? $time->getTimestamp() : 0, required_param('seats', PARAM_INT), optional_param('force', false, PARAM_BOOL));
                break;
            case 'hold':
                demo::hold($id, optional_param_array('came', [], PARAM_INT));
                break;
            case 'cancel':
                demo::cancel($id, required_param('reason', PARAM_TEXT));
                break;
        }
    });
}
if ($id && data_submitted()) {
    local_nika\output_page::act(function () use ($DB, $id) {
        $request = $DB->get_record('local_nika_request', ['id' => $id], '*', MUST_EXIST);
        $status = required_param('status', PARAM_ALPHA);
        request::update($request, $status, required_param('demo', PARAM_INT), optional_param('group', 0, PARAM_INT), optional_param('reason', '', PARAM_TEXT));
        if ($status === 'student' && !request::order($request)) {
            \core\notification::warning(get_string('request_nogroup', 'local_nika'));
        }
    }, new core\url($PAGE->url, null, "request-$id"));
}

$options = fn(string $prefix, array $keys, string $current): array => array_map(
    fn($key, $name) => ['key' => $key, 'name' => $name, 'selected' => $key === $current],
    $keys,
    array_map(fn($key) => get_string("{$prefix}_$key", 'local_nika'), $keys),
);
$groups = local_nika\cohort::all(request::courseid());
$planned = demo::planned();
$cards = [];
$language = optional_param('language', '', PARAM_ALPHA);
foreach ($DB->get_records('local_nika_request', null, 'timecreated DESC') as $request) {
    $order = request::order($request);
    $lang = in_array($language, request::LANGS, true) ? $language : ($request->lang ?: request::LANGS[0]);
    $message = request::message($request, $lang);
    $result = $request->answers !== '' && service::data() ? service::result($request->answers) : null;
    $cards[] = [
        'id' => $request->id,
        'name' => $request->name,
        'contact' => $request->contact,
        'received' => local_nika\output_page::time((int) $request->timecreated),
        'level' => get_string("level_$request->level", 'local_nika'),
        'goal' => $request->goal,
        'statuses' => $options('status', request::STATUSES, $request->status),
        'source' => $request->source ? get_string("source_$request->source", 'local_nika') : '',
        'result' => $result ? "$result[score]. $result[title]" : '',
        'weak' => $result ? implode(', ', array_column($result['weak'], 'name')) : '',
        'demos' => array_values(array_map(fn($demo) => [
            'id' => $demo->id,
            'name' => schedule::when((int) $demo->timestart) . ', ' . get_string('demo_free', 'local_nika', $demo->free),
            'selected' => $demo->id == $request->demoid,
        ], array_filter($planned, fn($demo) => $demo->free || $demo->id == $request->demoid))),
        'pastdemo' => $request->demoid && !isset($planned[$request->demoid]) ? $request->demoid : 0,
        'closed' => in_array($request->status, ['student', 'declined', 'noanswer'], true) && !$message,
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
        'replyurl' => $message ? request::reply_url($request->contact, $message) : '',
        'notapproved' => !$message && in_array($request->status, ['attended', 'offered'], true),
        'languages' => array_map(fn($code) => [
            'code' => strtoupper($code),
            'url' => (new core\url($PAGE->url, ['language' => $code], "request-$request->id"))->out(false),
            'current' => $code === $lang,
        ], request::LANGS),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/requests', [
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'requests' => $cards,
    'planned' => array_values(array_map(fn($demo) => [
        'id' => $demo->id,
        'when' => schedule::when((int) $demo->timestart),
        'seats' => get_string('demo_free', 'local_nika', $demo->free),
        'people' => array_values(array_map(fn($person) => ['id' => $person->id, 'name' => $person->name], $demo->people)),
        'over' => $demo->timestart < time(),
        'roomurl' => (new core\url('/local/nika/classroom.php', ['demo' => $demo->id]))->out(false),
    ], $planned)),
    'seats' => local_nika\setting::get('demo_seats'),
]);
echo $OUTPUT->footer();
