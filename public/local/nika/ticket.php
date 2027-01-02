<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Write to the team: something does not work, a mistake, an idea. Shows the own reports with their answers, and the awards for them.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\output_page;
use local_nika\setting;
use local_nika\ticket;

require(__DIR__ . '/../../config.php');

require_login(null, false);
if (!ticket::is_open()) {
    throw new core\exception\moodle_exception('ticket_closed', 'local_nika');
}
output_page::start('ticket');

// PHP drops the whole form when it is larger than the server allows.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST) {
    redirect($PAGE->url, get_string('ticket_large', 'local_nika', setting::get('tickets_size')), null, core\output\notification::NOTIFY_ERROR);
}
if (data_submitted()) {
    $paths = [];
    $broken = false;
    foreach ($_FILES['files']['error'] ?? [] as $i => $error) {
        if ($error === UPLOAD_ERR_OK && is_uploaded_file($_FILES['files']['tmp_name'][$i])) {
            $paths[] = $_FILES['files']['tmp_name'][$i];
        } else if ($error !== UPLOAD_ERR_NO_FILE) {
            $broken = true;
        }
    }
    $id = optional_param('id', 0, PARAM_INT);
    output_page::act(function () use ($DB, $USER, $id, $paths, $broken) {
        if ($broken) {
            throw new core\exception\moodle_exception('ticket_large', 'local_nika', '', setting::get('tickets_size'));
        }
        $text = optional_param('text', '', PARAM_RAW);
        $text = fix_utf8($text);
        if ($id) {
            $ticket = $DB->get_record('local_nika_ticket', ['id' => $id, 'userid' => $USER->id], '*', MUST_EXIST);
            $works = optional_param('works', false, PARAM_BOOL);
            if (!$works && trim($text) === '') {
                throw new core\exception\moodle_exception('ticket_short', 'local_nika');
            }
            ticket::reply($ticket, $works ? '' : $text, $paths);
            return get_string($works ? 'ticket_thanks' : 'ticket_sentagain', 'local_nika');
        }
        $device = optional_param('screen', '', PARAM_TEXT) . ' ' . clean_param($_SERVER['HTTP_USER_AGENT'] ?? '', PARAM_TEXT);
        $number = ticket::add(required_param('kind', PARAM_ALPHA), $text, optional_param('from', '', PARAM_LOCALURL), trim($device), $paths);
        return get_string('ticket_sent', 'local_nika', $number);
    }, new core\url($PAGE->url, null, $id ? "ticket-$id" : 'mine'));
}

// The page somebody comes from is where it happened. Keys in its address stay out.
$from = '';
$referer = get_local_referer(false);
if ($referer && !str_contains($referer, '/local/nika/ticket')) {
    $url = new core\url($referer);
    $url->remove_params('sesskey', 'k', 'token', 'key');
    $from = core_text::substr($url->out_as_local_url(false), 0, 255);
}

$tickets = $DB->get_records('local_nika_ticket', ['userid' => $USER->id], 'id DESC');
$fresh = array_filter($tickets, fn($ticket) => $ticket->timemodified > $ticket->timeseen);
if ($fresh) {
    [$in, $params] = $DB->get_in_or_equal(array_keys($fresh));
    $DB->set_field_select('local_nika_ticket', 'timeseen', time(), "id $in", $params);
}
$PAGE->requires->js_call_amd('local_nika/ticket', 'init');
output_page::show('ticket', [
    'kinds' => array_map(fn($kind) => [
        'key' => $kind,
        'name' => get_string("ticketkind_$kind", 'local_nika'),
        'text' => get_string("ticketkind_{$kind}_desc", 'local_nika'),
        'first' => $kind === ticket::KINDS[0],
    ], ticket::KINDS),
    'from' => $from,
    'length' => ticket::LENGTH,
    'files' => setting::get('tickets_files'),
    'size' => setting::get('tickets_size'),
    'seconds' => setting::get('tickets_record'),
    'mayfiles' => setting::get('tickets_files') > 0,
    'accept' => implode(',', array_keys(ticket::TYPES)),
    'claude' => (bool) setting::get('tickets_claude'),
    'hours' => setting::get('tickets_hours'),
    'tickets' => array_values(array_map(fn($ticket) => ticket::export($ticket) + [
        'fresh' => isset($fresh[$ticket->id]),
        'mayconfirm' => $ticket->status === 'done' && !$ticket->timeconfirmed,
        'mayreply' => $ticket->status !== 'declined',
    ], $tickets)),
    'rewards' => setting::get('tickets_rewards') ? ticket::rewards((int) $USER->id) : null,
    'staffurl' => ticket::role() === 'student' ? '' : (new core\url('/local/nika/tickets.php'))->out(false),
    'video' => current_language() === 'ru' && is_readable(__DIR__ . '/help/ticket.mp4'),
]);
