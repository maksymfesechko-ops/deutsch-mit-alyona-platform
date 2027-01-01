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

use local_nika\desk;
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
        if (required_param('status', PARAM_ALPHA) === 'delivered') {
            desk::save_next($lesson, optional_param_array('nextstep', [], PARAM_TEXT));
        }
    });
}

$marks = $DB->get_records_menu('local_nika_attendance', ['lessonid' => $id], '', 'userid, status');
$material = $DB->get_record('local_nika_material', ['courseid' => $lesson->courseid, 'number' => $lesson->number]);
$notes = desk::marks($id);
$desk = desk::export($lesson);
$rows = [];
foreach ($desk['students'] as $row) {
    $note = $notes[$row['id']] ?? null;
    // Who was seen in the room was there. Without the desk everybody was, until the teacher says something else.
    $mark = $marks[$row['id']] ?? ($lesson->timebegun && !($note->present ?? 0) ? 'absent' : 'present');
    $rows[] = $row + [
        'attendance' => output_page::options('attendance', lesson::ATTENDANCE, $mark),
        'nextstep' => ($note->nextstep ?? '') ?: desk::suggest($lesson, $row['id'], $mark === 'present', $note->points ?? ''),
    ];
}
$PAGE->requires->js_call_amd('local_nika/desk', 'init');
// A lesson that should have begun half an hour ago without the desk needs its record more than its plan.
$after = $lesson->timebegun || $lesson->timestart < time() - 30 * MINSECS;
output_page::show('lesson', [
    'when' => local_nika\schedule::when((int) $lesson->timestart),
    'group' => $lesson->studentid ? '' : format_string((string) $DB->get_field('groups', 'name', ['id' => $lesson->groupid])),
    'after' => $after,
    'planned' => $lesson->status === 'planned',
    'classurl' => (new core\url(local_nika\classroom::url((int) $lesson->courseid, (int) $lesson->groupid, (int) $lesson->studentid), ['lesson' => $id]))->out(false),
    'statuses' => output_page::options('lesson', lesson::STATUSES, $lesson->status === 'planned' && $after ? 'delivered' : $lesson->status),
    'desk' => ['students' => $rows] + $desk,
    'before' => desk::before($lesson),
    'listening' => $material->listening ?? '',
]);
