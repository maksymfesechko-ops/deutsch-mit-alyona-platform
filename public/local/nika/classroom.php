<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The live lesson page.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\classroom;
use local_nika\cohort;
use local_nika\material;
use local_nika\schedule;

require(__DIR__ . '/../../config.php');

$courseid = optional_param('id', 0, PARAM_INT);
$groupid = optional_param('group', 0, PARAM_INT);
$studentid = optional_param('student', 0, PARAM_INT);
$demoid = optional_param('demo', 0, PARAM_INT);
$lessonid = optional_param('lesson', 0, PARAM_INT);

if ($demoid) {
    // A demonstration, seen by the teacher. The guests enter through visit.php.
    require_login(null, false);
    $context = context_system::instance();
    require_capability('local/nika:managerequests', $context);
    $demo = local_nika\demo::get($demoid);
    $PAGE->set_context($context);
    $PAGE->set_url('/local/nika/classroom.php', ['demo' => $demoid]);
    $PAGE->set_pagelayout('embedded');
    $PAGE->set_title(get_string('trial', 'local_nika'));
    classroom::show([
        'title' => get_string('trial', 'local_nika') . ': ' . schedule::when((int) $demo->timestart),
        'backurl' => new core\url('/local/nika/requests.php'),
        'room' => local_nika\demo::room($demoid),
        'teacher' => true,
        'visit' => "demo$demoid",
    ]);
    exit;
}

$courseid = classroom::courseid($courseid);
$course = get_course($courseid);
require_login($course, false);
$context = context_course::instance($course->id);
$teacher = has_capability('local/nika:teach', $context);

// Without a room in the address: the first group, or the own room of a student with private lessons only.
if (!$groupid && !$studentid) {
    $groupid = (int) array_key_first(cohort::of($context, $USER->id));
    $studentid = $groupid || $teacher ? 0 : (int) $USER->id;
}
$PAGE->set_url(classroom::url($course->id, $groupid, $studentid));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('classroom', 'local_nika'));

if (!classroom::can_enter($context, $groupid, $studentid, $USER->id)) {
    throw new core\exception\moodle_exception('classroom_noaccess', 'local_nika', new core\url('/my/courses.php'));
}

$rooms = array_map(fn($group) => [
    'name' => format_string($group->name),
    'url' => classroom::url($course->id, $group->id, 0)->out(false),
    'current' => !$studentid && $group->id == $groupid,
], array_values(cohort::of($context, $USER->id)));
$single = $teacher ? classroom::students($context) : [(int) $USER->id => get_string('classroom_single', 'local_nika')];
foreach ($single as $id => $name) {
    $rooms[] = ['name' => $name, 'url' => classroom::url($course->id, 0, $id)->out(false), 'current' => $id === $studentid];
}

$next = '';
$here = fn($lesson) => $studentid ? $lesson->studentid == $studentid : !$lesson->studentid && $lesson->groupid == $groupid;
$lessons = array_filter(schedule::upcoming($context, $USER->id), $here);
if ($lesson = $lessons[$lessonid] ?? current($lessons)) {
    $time = local_nika\schedule::when((int) $lesson->timestart);
    $next = "$time. $lesson->number. " . (material::lesson_names($course->id)[$lesson->number] ?? '');
}

classroom::show([
    'title' => current(array_filter($rooms, fn($room) => $room['current']))['name'],
    'backurl' => new core\url('/course/view.php', ['id' => $course->id]),
    'room' => classroom::room($course->id, $groupid, $studentid),
    'teacher' => $teacher,
    'courseid' => (int) $course->id,
    'groupid' => $groupid,
    'studentid' => $studentid,
    'next' => $next,
    'rooms' => $rooms,
    'desk' => $teacher && $lesson ? local_nika\desk::export($lesson) : null,
]);
