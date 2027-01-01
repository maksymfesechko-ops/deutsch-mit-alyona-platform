<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Personal page of a trial lesson request: the time, the lesson and the own login. It needs no account.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\classroom;
use local_nika\request;

require(__DIR__ . '/../../config.php');

$key = required_param('k', PARAM_ALPHANUM);
$enter = optional_param('enter', false, PARAM_BOOL);

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/nika/visit.php', ['k' => $key]);
$PAGE->set_title(get_string('trial', 'local_nika'));
$PAGE->set_heading(get_string('trial', 'local_nika'));
// The address is a personal key: do not pass it on to other websites.
header('Referrer-Policy: same-origin');

$request = request::by_key($key);

if ($request && $enter && request::is_open($request)) {
    $PAGE->set_pagelayout('embedded');
    classroom::show([
        'title' => get_string('trial', 'local_nika'),
        'backurl' => request::link($request),
        'room' => request::room($request),
        'visit' => $key,
    ]);
    exit;
}

$PAGE->set_pagelayout('nikasite');
$form = $request && request::is_invited($request);
$fields = ['firstname' => 'given-name', 'lastname' => 'family-name', 'email' => 'email', 'password' => 'new-password'];
$values = ['firstname' => $request->name ?? '', 'lastname' => '', 'email' => '', 'password' => ''];
$errors = [];
if ($form && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    foreach (array_keys($fields) as $field) {
        $values[$field] = $field === 'password' ? required_param($field, PARAM_RAW) : trim(required_param($field, PARAM_TEXT));
    }
    $errors = request::account_errors($values);
    if (!$errors) {
        complete_user_login(request::create_account($request, (object) $values));
        redirect(new core\url('/my/courses.php'), get_string('account_ready', 'local_nika'));
    }
}

$text = '';
$button = null;
$image = local_nika\teacher::face()['places']['trial'] ?? local_nika\teacher::face()['photo'] ?? '';
if (!$request) {
    $title = get_string('visit_invalid', 'local_nika');
    $text = get_string('visit_invalid_text', 'local_nika');
    $button = [local_nika\site::url('contacts'), local_nika\site::texts('menu')['contacts']];
} else if ($form) {
    $title = get_string('account_title', 'local_nika');
    $text = get_string('account_text', 'local_nika');
    $image = "$CFG->wwwroot/theme/nika/site/img/nika-proud.webp";
} else if ($request->userid) {
    $title = get_string('account_exists', 'local_nika');
    $button = [new core\url('/login/index.php'), local_nika\site::texts('ui')['login']];
} else if ($request->status === 'student') {
    $title = get_string('account_expired', 'local_nika');
    $text = get_string('visit_invalid_text', 'local_nika');
    $button = [local_nika\site::url('contacts'), local_nika\site::texts('menu')['contacts']];
} else if ($request->status === 'scheduled' && $request->trialtime && !request::is_over($request)) {
    $title = local_nika\schedule::when((int) $request->trialtime, core_date::get_server_timezone());
    $open = request::is_open($request);
    $text = get_string($open ? 'visit_open' : 'visit_wait', 'local_nika', local_nika\setting::get('demo_opens'));
    $button = $open ? [new core\url($PAGE->url, ['enter' => 1]), get_string('trial_enter', 'local_nika')] : null;
} else if (in_array($request->status, ['attended', 'offered'], true) || ($request->trialtime && request::is_over($request))) {
    $title = get_string('visit_after', 'local_nika');
    $text = get_string('visit_after_text', 'local_nika');
} else {
    $title = get_string('visit_new', 'local_nika');
    $text = get_string('visit_new_text', 'local_nika');
    if ($request->answers === '' && local_nika\service::is_ready()) {
        $button = [new core\url('/local/nika/diagnose.php', ['k' => $key]), get_string('diagnose_start', 'local_nika')];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/visit', [
    'image' => $image,
    'title' => $title,
    'text' => $text,
    'buttonurl' => $button ? $button[0]->out(false) : '',
    'buttontext' => $button[1] ?? '',
    'form' => $form,
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'fields' => array_map(fn($field, $autocomplete) => [
        'field' => $field,
        'label' => get_string($field),
        'type' => ['email' => 'email', 'password' => 'password'][$field] ?? 'text',
        'autocomplete' => $autocomplete,
        'value' => $field === 'password' ? '' : $values[$field],
        'hint' => $field === 'password' ? trim(html_to_text(print_password_policy(), 0, false)) : '',
        'error' => $errors[$field] ?? null,
    ], array_keys($fields), $fields),
]);
echo $OUTPUT->footer();
