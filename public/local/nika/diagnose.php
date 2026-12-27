<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The free diagnostic: twenty questions, the result at once, the contact only afterwards and only if the visitor wants.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nika\request;
use local_nika\service;
use local_nika\site;

$key = optional_param('k', '', PARAM_ALPHANUM);
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/nika/diagnose.php', array_filter(['k' => $key]));
$PAGE->set_pagelayout('nikasite');
$PAGE->set_title(get_string('diagnose', 'local_nika') . ' | Deutsch mit Alyona');
// The address may be a personal key: do not pass it on to other websites.
header('Referrer-Policy: same-origin');

if (!service::is_ready()) {
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_nika/questions', [
        'title' => get_string('diagnose', 'local_nika'),
        'text' => get_string('diagnose_soon', 'local_nika'),
        'buttonurl' => site::url('trial')->out(false),
        'buttontext' => site::texts('menu')['trial'],
    ]);
    echo $OUTPUT->footer();
    exit;
}

$request = $key === '' ? null : request::by_key($key);
$goals = array_column(service::data()['goals'], null, 'id');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $answers = service::mark(service::questions(), optional_param_array('q', [], PARAM_ALPHANUM));
    $goal = optional_param('goal', '', PARAM_ALPHA);
    if ($request && $request->answers === '') {
        $DB->update_record('local_nika_request', (object) ['id' => $request->id, 'answers' => $answers, 'score' => substr_count($answers, '1'), 'timemodified' => time()]);
    }
    // Kept for this visit only, until the person sends a request or leaves.
    $SESSION->local_nika_diagnostic = ['answers' => $answers, 'goal' => isset($goals[$goal]) ? $goal : ''];
    redirect(new core\url($PAGE->url, ['result' => 1]));
}

echo $OUTPUT->header();
$done = $SESSION->local_nika_diagnostic ?? null;
if ($done && optional_param('result', false, PARAM_BOOL)) {
    $result = service::result($done['answers']);
    echo $OUTPUT->render_from_template('local_nika/diagnose_result', $result + [
        'goal' => $done['goal'] ? service::text($goals[$done['goal']]) : '',
        'known' => (bool) $request,
        'nexturl' => ($request ? request::link($request) : site::url('trial'))->out(false),
        'againurl' => $PAGE->url->out(false),
    ]);
} else {
    $texts = array_map(fn($text) => service::text($text), service::data()['ui']);
    echo $OUTPUT->render_from_template('local_nika/questions', [
        'title' => get_string('diagnose', 'local_nika'),
        'text' => $texts['intro'],
        'pick' => $texts['pick'],
        'unknown' => $texts['dontknow'],
        'questions' => array_map(fn($question) => [
            'options' => array_map(fn($text, $i) => ['index' => $i, 'text' => $text], $question['options'], array_keys($question['options'])),
        ] + $question, service::questions()),
        'goaltitle' => $texts['goal'],
        'goals' => array_values(array_map(fn($goal) => ['id' => $goal['id'], 'name' => service::text($goal)], $goals)),
        'submit' => get_string('diagnose_submit', 'local_nika'),
        'action' => $PAGE->url->out(false),
        'sesskey' => sesskey(),
    ]);
}
echo $OUTPUT->footer();
