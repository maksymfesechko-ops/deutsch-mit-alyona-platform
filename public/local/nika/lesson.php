<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Record of one live lesson: the plan before it, who came and notes after it.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\lesson;
use local_nika\material;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
require_login(null, false);
$lesson = $DB->get_record('local_nika_lesson', ['id' => $id], '*', MUST_EXIST);
require_capability('local/nika:teach', context_course::instance($lesson->courseid));
$name = material::lesson_names($lesson->courseid)[$lesson->number] ?? '';
output_page::start('lesson', ['id' => $id], "$lesson->number. $name");
$PAGE->set_primary_active_tab('local_nika_students');

if (data_submitted()) {
    output_page::act(function () use ($lesson) {
        lesson::record(
            $lesson,
            required_param('status', PARAM_ALPHA),
            optional_param_array('attendance', [], PARAM_ALPHA),
            required_param('note', PARAM_TEXT),
            required_param('reason', PARAM_TEXT),
        );
    });
}

$marks = $DB->get_records_menu('local_nika_attendance', ['lessonid' => $id], '', 'userid, status');
$students = lesson::students($lesson);
$material = $DB->get_record('local_nika_material', ['courseid' => $lesson->courseid, 'number' => $lesson->number]);
output_page::show('lesson', [
    'when' => userdate($lesson->timestart, get_string('strftimedaydatetime', 'langconfig')),
    'statuses' => output_page::options('lesson', lesson::STATUSES, $lesson->status === 'planned' && $lesson->timestart < time() ? 'delivered' : $lesson->status),
    'students' => array_map(fn($userid, $name) => [
        'id' => $userid,
        'name' => $name,
        'marks' => output_page::options('attendance', lesson::ATTENDANCE, $marks[$userid] ?? 'present'),
    ], array_keys($students), $students),
    'note' => $lesson->note,
    'plan' => $material->plan ?? '',
    'listening' => $material->listening ?? '',
]);
