<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Six questions about a weak topic. The answers are checked at once, the next training comes after some days.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\output_page;
use local_nika\service;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$topic = required_param('topic', PARAM_ALPHA);
$about = service::data()['topics'][$topic] ?? throw new core\exception\moodle_exception('invalidrecord', 'error', '', 'topic');
local_nika\classroom::courseid(0);
output_page::start('training', ['topic' => $topic], get_string('training', 'local_nika') . ': ' . service::text($about));
$PAGE->set_primary_active_tab('local_nika_progress');

$questions = service::questions($topic);
$checked = [];
$right = null;
if (data_submitted()) {
    require_sesskey();
    $answers = optional_param_array('q', [], PARAM_ALPHANUM);
    $marks = service::mark($questions, $answers);
    $right = substr_count($marks, '1');
    service::save_training((int) $USER->id, $topic, $right);
    foreach ($questions as $i => $question) {
        $answer = $answers[$question['number']] ?? '';
        $checked[] = [
            'stem' => $question['stem'],
            'good' => $marks[$i] === '1',
            'answer' => is_numeric($answer) ? $question['options'][(int) $answer] ?? '' : '',
            'right' => $question['options'][$question['right']],
            'hint' => $question['hint'],
        ];
    }
}
$again = userdate(time() + local_nika\setting::list('service_steps')[0] * DAYSECS, '%d.%m.%Y');
output_page::show('training', [
    'look' => service::text($about['look']),
    'checked' => $checked,
    'score' => $right === null ? '' : get_string('training_score', 'local_nika', ['right' => $right, 'all' => count($questions)]),
    'next' => $right === null ? '' : get_string($right < service::limit('training_pass') ? 'training_again' : 'training_good', 'local_nika', $again),
    'unknown' => service::text(service::data()['ui']['dontknow']),
    'questions' => $checked ? [] : array_map(fn($question) => [
        'options' => array_map(fn($text, $i) => ['index' => $i, 'text' => $text], $question['options'], array_keys($question['options'])),
    ] + $question, $questions),
    'backurl' => (new core\url('/local/nika/progress.php'))->out(false),
]);
