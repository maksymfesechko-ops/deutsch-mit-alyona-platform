<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The teacher's group: who comes, who falls behind, which lessons still need a record.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\classroom;
use local_nika\cohort;
use local_nika\orders;
use local_nika\output_page;
use local_nika\progress;

require(__DIR__ . '/../../config.php');

require_login(null, false);
[$courseid, $context] = output_page::teacher_course();
output_page::start('students', ['course' => $courseid]);

if (data_submitted()) {
    output_page::act(function () use ($courseid) {
        local_nika\control::require_free('group');
        $name = required_param('name', PARAM_TEXT);
        cohort::create($courseid, $name, required_param('seats', PARAM_INT));
    });
}

$names = local_nika\material::lesson_names($courseid);
$open = $DB->get_records_select(
    'local_nika_lesson',
    "courseid = ? AND status = 'planned' AND timestart < ?",
    [$courseid, time()],
    'timestart',
);
$students = classroom::students($context);
$groups = [];
foreach (cohort::all($courseid) as $group) {
    $members = array_filter($students, fn($id) => groups_is_member($group->id, $id), ARRAY_FILTER_USE_KEY);
    $rows = [];
    foreach ($members as $id => $name) {
        $figures = progress::of($courseid, $id);
        $left = 0;
        foreach ($DB->get_records('local_nika_order', ['userid' => $id, 'groupid' => $group->id, 'status' => 'accepted']) as $order) {
            $left += $order->lessons - count(orders::given($order)) - orders::cancelled($order);
        }
        $rows[] = [
            'name' => $name,
            'url' => (new core\url('/local/nika/progress.php', ['user' => $id, 'course' => $courseid]))->out(false),
            'attendance' => "$figures->present / $figures->lessons",
            'steps' => $figures->steps ? round($figures->stepsdone / $figures->steps * 100) . ' %' : '',
            'homework' => $figures->homework,
            'words' => $figures->wordssolid,
            'left' => $left,
        ];
    }
    $groups[] = [
        'name' => format_string($group->name),
        'seats' => get_string('group_seats', 'local_nika', ['taken' => $group->taken, 'seats' => $group->seats, 'waiting' => $group->waiting]),
        'students' => $rows,
        'roomurl' => classroom::url($courseid, $group->id, 0)->out(false),
        'journalurl' => (new core\url('/local/nika/journal.php', ['course' => $courseid, 'group' => $group->id]))->out(false),
    ];
}

output_page::show('students', [
    'courses' => output_page::courses(new core\url('/local/nika/students.php'), 'course', $courseid),
    'groups' => $groups,
    'torecord' => array_values(array_map(fn($lesson) => [
        'name' => output_page::time($lesson->timestart) . ". $lesson->number. " . ($names[$lesson->number] ?? ''),
        'url' => (new core\url('/local/nika/lesson.php', ['id' => $lesson->id]))->out(false),
    ], $open)),
    'seats' => local_nika\product::get()->seats,
    'configureurl' => local_nika\setting::editable() ? (new core\url('/local/nika/configure.php'))->out(false) : '',
]);
