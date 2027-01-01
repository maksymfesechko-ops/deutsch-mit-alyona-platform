<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Schedule of live lessons.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\classroom;
use local_nika\cohort;
use local_nika\material;
use local_nika\schedule;
use local_nika\teacher;

require(__DIR__ . '/../../config.php');

$courseid = classroom::courseid(optional_param('id', 0, PARAM_INT));
$course = get_course($courseid);
$context = context_course::instance($course->id);
if (!can_access_course($course)) {
    throw new core\exception\moodle_exception('classroom_nocourse', 'local_nika', new core\url('/my/courses.php'));
}
$teacher = has_capability('local/nika:teach', $context);

// The page belongs to the site, so that the course index does not take the space.
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/nika/schedule.php', ['id' => $course->id]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('schedule', 'local_nika'));
$PAGE->set_heading(get_string('schedule', 'local_nika'));
$PAGE->set_primary_active_tab('local_nika_schedule');

$names = material::lesson_names($course->id);
if ($teacher && data_submitted() && confirm_sesskey()) {
    if ($move = optional_param('move', 0, PARAM_INT)) {
        local_nika\output_page::act(function () use ($course, $move) {
            $time = schedule::parse_time(required_param('start', PARAM_RAW_TRIMMED));
            if (!$time || $time->getTimestamp() < time()) {
                throw new core\exception\moodle_exception('schedule_wrong', 'local_nika');
            }
            schedule::move($course->id, $move, $time->getTimestamp(), required_param('reason', PARAM_TEXT), optional_param('force', false, PARAM_BOOL));
        });
    }
    if ($delete = optional_param('delete', 0, PARAM_INT)) {
        schedule::delete($course->id, $delete);
        redirect($PAGE->url, get_string('schedule_deleted', 'local_nika'), null, core\output\notification::NOTIFY_SUCCESS);
    }
    // The choice is g and the number of a group, or s and the number of a student.
    $who = required_param('who', PARAM_ALPHANUM);
    $groupid = $who[0] === 'g' ? (int) substr($who, 1) : 0;
    $studentid = $who[0] === 's' ? (int) substr($who, 1) : 0;
    $first = required_param('number', PARAM_INT);
    $count = required_param('count', PARAM_INT);
    $start = schedule::parse_time(required_param('start', PARAM_RAW_TRIMMED));
    $weekdays = optional_param_array('weekdays', [], PARAM_INT);
    if (
        !$start || $start->getTimestamp() < time() || !isset($names[$first]) || $count < 1 || $count > count($names)
        || ($count > 1 && !array_intersect($weekdays, range(1, 7))) || !classroom::can_enter($context, $groupid, $studentid, $USER->id)
    ) {
        redirect($PAGE->url, get_string('schedule_wrong', 'local_nika'), null, core\output\notification::NOTIFY_ERROR);
    }
    try {
        $added = schedule::add($course->id, $groupid, $studentid, $first, $count, $start, $weekdays, optional_param('teacher', 0, PARAM_INT), optional_param('force', false, PARAM_BOOL));
    } catch (core\exception\moodle_exception $problem) {
        redirect($PAGE->url, $problem->getMessage(), null, core\output\notification::NOTIFY_ERROR);
    }
    redirect($PAGE->url, get_string('schedule_added', 'local_nika', $added), null, core\output\notification::NOTIFY_SUCCESS);
}

$students = $teacher ? classroom::students($context) : [];
$groups = array_map(fn($group) => format_string($group->name), cohort::of($context, $USER->id));
$single = get_string('classroom_single', 'local_nika');
$monday = strtotime('monday 12:00');

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/schedule', [
    'teacher' => $teacher,
    'courses' => $teacher ? local_nika\output_page::courses(new core\url('/local/nika/schedule.php'), 'id', (int) $course->id) : [],
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'upcoming' => array_values(array_map(fn($lesson) => [
        'id' => $lesson->id,
        'day' => userdate($lesson->timestart, get_string('strftimedaydate', 'langconfig')),
        'time' => userdate($lesson->timestart, get_string('strftimetime24', 'langconfig')),
        'name' => "$lesson->number. " . ($names[$lesson->number] ?? ''),
        'who' => $lesson->studentid ? ($students[$lesson->studentid] ?? $single) : ($groups[$lesson->groupid] ?? ''),
        'url' => classroom::url($course->id, (int) $lesson->groupid, (int) $lesson->studentid)->out(false),
        'start' => schedule::field_time((int) $lesson->timestart),
        'recordurl' => (new core\url('/local/nika/lesson.php', ['id' => $lesson->id]))->out(false),
    ], schedule::upcoming($context, $USER->id))),
    'people' => $teacher ? [
        ...array_map(fn($id, $name) => ['id' => "g$id", 'name' => $name], array_keys($groups), $groups),
        ...array_map(fn($id, $name) => ['id' => "s$id", 'name' => $name], array_keys($students), $students),
    ] : [],
    'most' => count($names),
    'start' => $teacher ? optional_param('start', '', PARAM_RAW_TRIMMED) : '',
    'teachers' => $teacher && count($all = teacher::all()) > 1 ? array_values(array_map(fn($one) => [
        'id' => $one->id, 'name' => teacher::name($one), 'selected' => $one->id == optional_param('teacher', 0, PARAM_INT),
    ], $all)) : [],
    'availabilityurl' => (new core\url('/local/nika/availability.php'))->out(false),
    'lessons' => array_map(fn($number, $name) => ['number' => $number, 'name' => $name], array_keys($names), $names),
    'weekdays' => array_map(fn($day) => [
        'number' => $day,
        'name' => userdate($monday + ($day - 1) * DAYSECS, '%a'),
        'checked' => in_array($day, local_nika\product::weekdays(local_nika\product::get()), true),
    ], range(1, 7)),
]);
echo $OUTPUT->footer();
