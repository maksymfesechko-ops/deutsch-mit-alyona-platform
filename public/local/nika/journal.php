<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Journal of a group: points, homework, tests, and who goes on to the next module.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\admission;
use local_nika\cohort;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
[$courseid, $context] = output_page::teacher_course();
$groupid = required_param('group', PARAM_INT);
$group = cohort::all($courseid)[$groupid] ?? throw new core\exception\moodle_exception('invalidgroupid', 'error');
output_page::start('journal', ['course' => $courseid, 'group' => $groupid], get_string('journal', 'local_nika') . ': ' . format_string($group->name));
$PAGE->set_primary_active_tab('local_nika_students');
$maydecide = has_capability('local/nika:approve', $context);

if (data_submitted()) {
    require_capability('local/nika:approve', $context);
    output_page::act(function () use ($courseid) {
        admission::decide($courseid, required_param('user', PARAM_INT), required_param('decision', PARAM_ALPHA), required_param('word', PARAM_TEXT));
    });
}

$journal = admission::journal($courseid, $groupid);
foreach ($journal['students'] as $userid => &$row) {
    $latest = admission::latest($courseid, $userid);
    $row['url'] = (new core\url('/local/nika/progress.php', ['user' => $userid, 'course' => $courseid]))->out(false);
    $row['checks'] = array_map(fn($check) => $check + [
        'name' => get_string("admission_$check[key]", 'local_nika'),
        'bad' => $check['good'] === false,
        'nodata' => $check['good'] === null,
    ], $row['checks']);
    $row['proposaltext'] = get_string("admission_propose_$row[proposal]", 'local_nika');
    $row['decided'] = $latest ? [
        'name' => get_string("admission_$latest->decision", 'local_nika'),
        'key' => $latest->decision,
        'word' => $latest->word,
        'who' => fullname(core_user::get_user($latest->decidedby)) . ', ' . output_page::time((int) $latest->timecreated),
    ] : null;
    $row['decisions'] = output_page::options('admission', admission::DECISIONS, $latest->decision ?? '');
    $row['maydecide'] = $maydecide;
}
unset($row);
output_page::show('journal', [
    'lessons' => $journal['lessons'],
    'students' => array_values($journal['students']),
]);
