<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The reports for Claude, who repairs the school: reads what was given to it, opens the files, writes status and answer. No names and no addresses of people.
 *
 * The caller proves itself with a key in the header X-School-Key. The school knows only its hash, from content/tickets.json outside the website.
 * Without that file nobody gets in.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\ticket;
use local_nika\ticket_key;

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
require(__DIR__ . '/../../config.php');

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/nika/ticket_api.php');
$answer = function (array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    exit;
};
if (!ticket_key::fits($_SERVER['HTTP_X_SCHOOL_KEY'] ?? '')) {
    $answer(['error' => 'key'], 403);
}
// Letters and notifications speak the language of their reader, everything else here is for a program.
force_current_language('en');

$id = optional_param('id', 0, PARAM_INT);
if (!$id) {
    $answer(ticket_key::overview());
}
$ticket = $DB->get_record('local_nika_ticket', ['id' => $id, 'assignee' => 'claude']);
if (!$ticket) {
    $answer(['error' => 'ticket'], 404);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        ticket::update(
            $ticket,
            required_param('status', PARAM_ALPHA),
            optional_param('assignee', 'claude', PARAM_ALPHA),
            fix_utf8(optional_param('answer', '', PARAM_RAW)),
        );
    } catch (core\exception\moodle_exception $problem) {
        $answer(['error' => $problem->getMessage()], 400);
    }
    $answer(['saved' => $id]);
}
$file = optional_param('file', '', PARAM_FILE);
foreach (ticket::files($id) as $one) {
    if ($one->get_filename() === $file) {
        send_stored_file($one, 0, 0, true);
    }
}
$answer(['error' => 'file'], 404);
