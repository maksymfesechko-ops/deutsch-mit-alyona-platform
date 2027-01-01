<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Request for a trial lesson.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nika\request;
use local_nika\service;
use local_nika\site;

$PAGE->set_context(context_system::instance());
$PAGE->set_url(site::url('trial'));
$PAGE->set_pagelayout('nikasite');
$PAGE->set_title(site::about_page('trial')['title']);

$texts = site::texts('trial');
$state = site::is_open() ? '' : '_closed';
$values = ['name' => '', 'contact' => '', 'level' => '', 'goal' => '', 'source' => ''];
// Whoever has taken the diagnostic does not have to say the same again.
$diagnostic = service::is_ready() ? $SESSION->local_nika_diagnostic ?? null : null;
$result = $diagnostic ? service::result($diagnostic['answers']) : null;
if ($diagnostic) {
    $values['level'] = ['zu_frueh' => 'zero', 'zu_hoch' => 'a2'][$result['band']] ?? 'a1';
    $goals = array_column(service::data()['goals'], null, 'id');
    $values['goal'] = $diagnostic['goal'] ? service::text($goals[$diagnostic['goal']]) : '';
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $field => $value) {
        $values[$field] = trim(optional_param($field, '', PARAM_TEXT));
    }
    $errors = array_map(fn($field) => $texts["error_$field"], request::missing($values));
    if (!confirm_sesskey()) {
        $errors['session'] = $texts['error_session'];
    }
    // People do not see this field, programs that fill in every form do.
    $robot = optional_param('website', '', PARAM_RAW) !== '';
    if (!$errors && !$robot && !request::create((object) ($values + ['answers' => $diagnostic['answers'] ?? '']))) {
        $errors['session'] = $texts['busy'];
    }
    if (!$errors) {
        unset($SESSION->local_nika_diagnostic);
        redirect(new core\url($PAGE->url, ['sent' => 1]));
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/trial', [
    'texts' => $texts,
    'result' => $result,
    'diagnoseurl' => !$diagnostic && service::is_ready() ? (new core\url('/local/nika/diagnose.php'))->out(false) : '',
    'sources' => local_nika\output_page::options('source', array_values(array_diff(request::SOURCES, ['ads'])), $values['source']),
    'sent' => optional_param('sent', 0, PARAM_BOOL),
    'senttext' => $texts['sent' . ($state ?: '_text')],
    'intro' => $texts["text$state"],
    'closed' => $state !== '',
    'submit' => $texts["submit$state"],
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'homeurl' => site::url('home')->out(false),
    'privacyurl' => site::url('datenschutz')->out(false),
    'problem' => $errors['session'] ?? ($errors ? $texts['error'] : null),
    'values' => $values,
    'goals' => array_map(
        fn($name) => ['name' => $name, 'selected' => $name === $values['goal']],
        array_unique(array_filter([$values['goal'], ...array_column(site::goals()['items'], 'name')])),
    ),
    'errors' => $errors,
    'levels' => array_map(fn($key, $name) => [
        'key' => $key,
        'name' => $name,
        'selected' => $key === $values['level'],
    ], array_keys($texts['levels']), $texts['levels']),
]);
echo $OUTPUT->footer();
