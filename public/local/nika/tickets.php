<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The list of everything people have reported: who takes care of it, what was answered, what is done.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\audit;
use local_nika\output_page;
use local_nika\setting;
use local_nika\ticket;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$role = ticket::role();
if ($role === 'student') {
    require_capability('local/nika:manageschool', context_system::instance());
}
$show = optional_param('show', 'waiting', PARAM_ALPHA);
$show = in_array($show, ['waiting', 'all', ...ticket::STATUSES], true) ? $show : 'waiting';
output_page::start('tickets', ['show' => $show]);
$PAGE->set_primary_active_tab($role === 'owner' ? 'local_nika_panel' : 'local_nika_students');

if (data_submitted()) {
    $id = required_param('id', PARAM_INT);
    output_page::act(function () use ($DB, $id) {
        $ticket = $DB->get_record('local_nika_ticket', ['id' => $id], '*', MUST_EXIST);
        if (!ticket::may_handle($ticket)) {
            throw new core\exception\moodle_exception('nopermissions', 'error', '', get_string('tickets', 'local_nika'));
        }
        ticket::update($ticket, required_param('status', PARAM_ALPHA), required_param('assignee', PARAM_ALPHA), required_param('answer', PARAM_RAW));
    }, new core\url($PAGE->url, null, "ticket-$id"));
}

$all = array_filter($DB->get_records('local_nika_ticket', null, 'id DESC'), ticket::may_handle(...));
$fits = fn(string $name) => array_filter($all, fn($ticket) => match ($name) {
    'all' => true,
    'waiting' => in_array($ticket->status, ticket::WAITING, true),
    default => $ticket->status === $name,
});
$late = time() - setting::get('tickets_hours') * HOURSECS;
$shown = array_slice($fits($show), 0, 100, true);
$history = [];
if ($shown) {
    [$in, $params] = $DB->get_in_or_equal(array_keys($shown));
    foreach ($DB->get_records_select('local_nika_change', "item = 'ticket' AND itemid $in", $params, 'id') as $change) {
        $who = $change->userid ? core_user::get_user($change->userid) : null;
        $history[$change->itemid][] = [
            'time' => output_page::time((int) $change->timecreated),
            'who' => $who ? fullname($who) : 'Claude',
            'text' => audit::describe($change),
        ];
    }
}
output_page::show('tickets', [
    'filters' => array_map(fn($name) => [
        'name' => get_string("ticket_$name", 'local_nika'),
        'count' => count($fits($name)),
        'url' => (new core\url('/local/nika/tickets.php', ['show' => $name]))->out(false),
        'current' => $name === $show,
    ], ['waiting', ...ticket::STATUSES, 'all']),
    'tickets' => array_values(array_map(function ($ticket) use ($history, $late) {
        $user = $ticket->userid ? core_user::get_user($ticket->userid) : null;
        return ticket::export($ticket) + [
            'who' => $user && !$user->deleted ? fullname($user) : get_string('ticket_nobody', 'local_nika'),
            'role' => get_string("ticketrole_$ticket->role", 'local_nika'),
            'page' => $ticket->page,
            'pageurl' => $ticket->page === '' ? '' : (new core\url($ticket->page))->out(false),
            'device' => $ticket->device,
            'late' => setting::get('tickets_hours') && in_array($ticket->status, ticket::WAITING, true) && $ticket->timemodified < $late,
            'assigneename' => get_string("ticketfor_$ticket->assignee", 'local_nika'),
            'statuses' => output_page::options('ticket', ticket::STATUSES, $ticket->status),
            'assignees' => output_page::options('ticketfor', ticket::ASSIGNEES, $ticket->assignee),
            'history' => $history[$ticket->id] ?? [],
        ];
    }, $shown)),
    'claude' => (bool) setting::get('tickets_claude'),
    'hours' => setting::get('tickets_hours'),
    'settingsurl' => $role === 'owner' ? (new core\url('/local/nika/configure.php', ['module' => 'tickets']))->out(false) : '',
    'writeurl' => ticket::is_open() ? (new core\url('/local/nika/ticket.php'))->out(false) : '',
]);
