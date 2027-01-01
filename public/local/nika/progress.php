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
use local_nika\renewal;
use local_nika\service;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$userid = optional_param('user', 0, PARAM_INT) ?: (int) $USER->id;
$own = $userid === (int) $USER->id;
$courseid = local_nika\classroom::courseid($own ? 0 : optional_param('course', 0, PARAM_INT));
if (!$own) {
    require_capability('local/nika:teach', context_course::instance($courseid));
    if (!isset(local_nika\classroom::students(context_course::instance($courseid))[$userid])) {
        throw new core\exception\moodle_exception('invaliduserid', 'error');
    }
}
$user = core_user::get_user($userid, '*', MUST_EXIST);
output_page::start('progress', $own ? [] : ['user' => $userid, 'course' => $courseid], $own ? '' : fullname($user));
if (!$own) {
    $PAGE->set_primary_active_tab('local_nika_students');
}

if ($own && data_submitted()) {
    output_page::act(function () use ($userid) {
        if (optional_param('goal', null, PARAM_TEXT) !== null) {
            progress::set_goal($userid, required_param('goal', PARAM_TEXT));
            return;
        }
        $order = orders::get(required_param('order', PARAM_INT));
        renewal::answer($order, required_param('answer', PARAM_ALPHA), optional_param('why', '', PARAM_ALPHAEXT), optional_param('note', '', PARAM_TEXT));
        return get_string('renewal_thanks', 'local_nika');
    });
}

$figures = progress::of($courseid, $userid);
$mistakes = progress::mistakes($courseid, $userid);
$packages = [];
foreach ($DB->get_records('local_nika_order', ['userid' => $userid], 'id DESC') as $order) {
    $money = orders::summary($order);
    $given = count(orders::given($order));
    $packages[] = [
        'number' => $order->number,
        'status' => get_string("order_$order->status", 'local_nika'),
        'lessons' => get_string('order_given', 'local_nika', ['given' => $given, 'all' => $order->lessons - orders::cancelled($order)]),
        'price' => local_nika\offer::money($money['price']),
        'debt' => $money['debt'] ? local_nika\offer::money($money['debt']) : '',
        'payment' => $own && $money['debt'] ? local_nika\setting::get('pay_text') : '',
        'test' => (bool) $order->test,
        'id' => $order->id,
        'asked' => $own && renewal::is_asked($order),
        'said' => $order->answer ? get_string("renewal_$order->answer", 'local_nika') : '',
        'why' => $order->answerreason ? get_string("reason_$order->answerreason", 'local_nika') : '',
        'reasons' => output_page::options('reason', array_values(array_unique([...local_nika\setting::list('renewal_reasons'), ...array_filter([$order->answerreason])])), $order->answerreason),
        'reporturl' => $order->report || !$own && renewal::is_near_end($order) ? (new core\url('/local/nika/report.php', ['order' => $order->id]))->out(false) : '',
    ];
}
$lessons = $DB->get_records_sql(
    'SELECT l.id, l.timestart, l.number, a.status FROM {local_nika_attendance} a JOIN {local_nika_lesson} l ON l.id = a.lessonid
      WHERE a.userid = ? AND l.courseid = ? ORDER BY l.timestart DESC',
    [$userid, $courseid],
);
$names = local_nika\material::lesson_names($courseid);
$nextstep = local_nika\desk::next_step($courseid, $userid);
$decision = local_nika\admission::latest($courseid, $userid);
output_page::show('progress', [
    'nextstep' => $nextstep->nextstep ?? '',
    'admission' => $decision ? ['name' => get_string("admission_$decision->decision", 'local_nika'), 'word' => $decision->word] : null,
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
    'cardsurl' => $own && local_nika\cards::waiting($courseid, $userid) ? (new core\url('/local/nika/cards.php'))->out(false) : '',
    'lessons' => array_values(array_map(fn($lesson) => [
        'name' => "$lesson->number. " . ($names[$lesson->number] ?? ''),
        'time' => output_page::time($lesson->timestart),
        'mark' => get_string("attendance_$lesson->status", 'local_nika'),
    ], $lessons)),
    'packages' => $packages,
    'goal' => progress::goal($userid),
    'goals' => array_map(fn($goal) => ['name' => service::text($goal)], service::data()['goals'] ?? []),
    'trainings' => $own ? service::trainings($courseid, $userid) : array_map(
        fn($topic) => ['name' => service::text(service::data()['topics'][$topic]), 'look' => service::data()['topics'][$topic]['lehrer']],
        service::recommend(service::attempts($courseid, $userid), intdiv(time(), DAYSECS)),
    ),
    'supporturl' => local_nika\site::url('contacts')->out(false),
]);
