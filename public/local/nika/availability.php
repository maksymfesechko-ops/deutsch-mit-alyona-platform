<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * When a teacher works: hours, days off, free times, planned load.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\availability;
use local_nika\material;
use local_nika\output_page;
use local_nika\schedule;
use local_nika\teacher;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$teacher = teacher::of_page();
output_page::start('availability', ['teacher' => $teacher->id]);
$PAGE->set_primary_active_tab('local_nika_schedule');

if (data_submitted()) {
    output_page::act(function () use ($teacher) {
        if ($delete = optional_param('delete', 0, PARAM_INT)) {
            availability::delete_absence($teacher->id, $delete);
        } else if (optional_param('kind', '', PARAM_ALPHA)) {
            $lessons = availability::add_absence(
                $teacher->id,
                required_param('kind', PARAM_ALPHA),
                required_param('first', PARAM_RAW_TRIMMED),
                optional_param('last', '', PARAM_RAW_TRIMMED),
            );
            return $lessons ? get_string('time_tomove', 'local_nika', $lessons) : '';
        } else {
            $rows = array_map(
                null,
                required_param_array('weekday', PARAM_INT),
                required_param_array('start', PARAM_RAW_TRIMMED),
                required_param_array('end', PARAM_RAW_TRIMMED),
            );
            availability::save($teacher, $rows, required_param('hours', PARAM_INT), required_param('reserve', PARAM_INT));
        }
    });
}

$monday = strtotime('monday 12:00');
$weekdays = fn(int $chosen) => array_map(fn($day) => [
    'number' => $day,
    'name' => userdate($monday + ($day - 1) * DAYSECS, '%A'),
    'selected' => $day === $chosen,
], range(1, 7));
$clock = fn(int $minutes) => sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
$lessonurl = fn(int $id) => (new core\url('/local/nika/lesson.php', ['id' => $id]))->out(false);
$conflicts = [];
foreach (availability::conflicts($teacher->id) as $id => $problem) {
    $lesson = $DB->get_record('local_nika_lesson', ['id' => $id]);
    $conflicts[] = ['when' => schedule::when((int) $lesson->timestart), 'why' => get_string("problem_$problem", 'local_nika'), 'url' => $lessonurl($id)];
}
output_page::show('availability', [
    'name' => teacher::name($teacher),
    'teachers' => teacher::links('availability', $teacher->id),
    'confirmed' => local_nika\launch::is_confirmed('schedule'),
    'rows' => [
        ...array_map(fn($row) => [
            'weekdays' => $weekdays((int) $row->weekday), 'start' => $clock($row->minutestart), 'end' => $clock($row->minuteend),
        ], array_values(availability::windows($teacher->id))),
        ['weekdays' => $weekdays(1), 'start' => '', 'end' => ''],
    ],
    'hours' => $teacher->hours,
    'reserve' => $teacher->reserve,
    'absences' => array_values(array_map(fn($row) => [
        'id' => $row->id,
        'kind' => get_string("absence_$row->kind", 'local_nika'),
        'days' => implode(' – ', array_unique([
            userdate($row->timestart, '%d.%m.%Y', core_date::get_server_timezone()),
            userdate($row->timeend - 1, '%d.%m.%Y', core_date::get_server_timezone()),
        ])),
    ], availability::absences($teacher->id))),
    'kinds' => output_page::options('absence', availability::ABSENCES, 'vacation'),
    'conflicts' => $conflicts,
    'weeks' => array_map(fn($week) => [
        'start' => userdate($week['start'], '%d.%m'),
        'text' => get_string('time_week', 'local_nika', [
            'lessons' => count($week['lessons']),
            'hours' => format_float($week['hours'], 1, true, true),
            'limit' => format_float($week['limit'], 1, true, true),
        ]),
        'width' => min(100, $week['percent']),
        'full' => $week['hours'] > $week['limit'] + 0.001,
    ], availability::weeks($teacher)),
    'slots' => array_map(fn($time) => [
        'when' => schedule::when($time),
        'url' => (new core\url('/local/nika/schedule.php', ['start' => schedule::field_time($time), 'teacher' => $teacher->id], 'add'))->out(false),
    ], array_slice(availability::slots($teacher->id), 0, 12)),
    'profileurl' => (new core\url('/local/nika/teacher.php', ['teacher' => $teacher->id]))->out(false),
]);
