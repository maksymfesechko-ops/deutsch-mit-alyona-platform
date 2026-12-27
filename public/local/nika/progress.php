<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Progress of a student: for the student and for the teacher.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\orders;
use local_nika\output_page;
use local_nika\progress;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$userid = optional_param('user', 0, PARAM_INT) ?: (int) $USER->id;
$courseid = local_nika\classroom::courseid(0);
$own = $userid === (int) $USER->id;
if (!$own) {
    require_capability('local/nika:teach', context_course::instance($courseid));
    if (!isset(local_nika\classroom::students(context_course::instance($courseid))[$userid])) {
        throw new core\exception\moodle_exception('invaliduserid', 'error');
    }
}
$user = core_user::get_user($userid, '*', MUST_EXIST);
output_page::start('progress', $own ? [] : ['user' => $userid], $own ? '' : fullname($user));
if (!$own) {
    $PAGE->set_primary_active_tab('local_nika_students');
}

$figures = progress::of($courseid, $userid);
$mistakes = progress::mistakes($courseid, $userid);
$packages = [];
foreach ($own ? $DB->get_records('local_nika_order', ['userid' => $userid], 'id DESC') : [] as $order) {
    $money = orders::summary($order);
    $given = count(orders::given($order));
    $packages[] = [
        'number' => $order->number,
        'status' => get_string("order_$order->status", 'local_nika'),
        'lessons' => get_string('order_given', 'local_nika', ['given' => $given, 'all' => $order->lessons - orders::cancelled($order)]),
        'price' => local_nika\offer::money($money['price']),
        'debt' => $money['debt'] ? local_nika\offer::money($money['debt']) : '',
        'test' => (bool) $order->test,
    ];
}
$lessons = $DB->get_records_sql(
    'SELECT l.id, l.timestart, l.number, a.status FROM {local_nika_attendance} a JOIN {local_nika_lesson} l ON l.id = a.lessonid
      WHERE a.userid = ? AND l.courseid = ? ORDER BY l.timestart DESC',
    [$userid, $courseid],
);
$names = local_nika\material::lesson_names($courseid);
output_page::show('progress', [
    'own' => $own,
    'steps' => $figures->steps ? round($figures->stepsdone / $figures->steps * 100) : 0,
    'stepstext' => "$figures->stepsdone / $figures->steps",
    'attendance' => "$figures->present / $figures->lessons",
    'words' => $figures->wordssolid,
    'wordsseen' => get_string('progress_wordsseen', 'local_nika', $figures->wordsseen),
    'homework' => $figures->homework,
    'advice' => progress::advice($figures, $mistakes),
    'tests' => array_values(array_filter($figures->tests, fn($test) => $test['percent'] !== null)),
    'testsopen' => count(array_filter($figures->tests, fn($test) => $test['percent'] === null)),
    'mistakes' => $mistakes,
    'lessons' => array_values(array_map(fn($lesson) => [
        'name' => "$lesson->number. " . ($names[$lesson->number] ?? ''),
        'time' => output_page::time($lesson->timestart),
        'mark' => get_string("attendance_$lesson->status", 'local_nika'),
    ], $lessons)),
    'packages' => $packages,
    'supporturl' => local_nika\site::url('contacts')->out(false),
]);
