<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The teacher reads, approves and opens the lessons.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\material;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
[$courseid, $context] = output_page::teacher_course();
$id = optional_param('id', 0, PARAM_INT);
output_page::start('materials', ['course' => $courseid]);
$mayapprove = has_capability('local/nika:approve', $context, null, false);

if (data_submitted()) {
    require_capability('local/nika:approve', $context, null, false);
    output_page::act(function () use ($id, $courseid) {
        if (material::get($id)->courseid != $courseid) {
            throw new core\exception\moodle_exception('invalidrecord', 'error');
        }
        match (required_param('do', PARAM_ALPHA)) {
            'approve' => material::approve($id),
            'withdraw' => material::withdraw($id),
            'open' => material::open($id, true),
            'close' => material::open($id, false),
        };
    }, new core\url($PAGE->url, null, "material-$id"));
}

$modinfo = get_fast_modinfo($courseid);
$groups = [];
foreach (material::all($courseid) as $row) {
    $approved = $row->status === 'approved';
    $groups[] = [
        'id' => $row->id,
        'name' => ($row->number ? "$row->number. " : '') . format_string($row->name),
        'reserve' => $row->kind === 'reserve',
        'approved' => $approved,
        'state' => $approved ? get_string('material_approvedby', 'local_nika', [
            'name' => fullname(core_user::get_user($row->userid)),
            'time' => userdate($row->timeapproved, get_string('strftimedate', 'langconfig')),
        ]) : get_string('material_draft', 'local_nika'),
        'open' => (bool) $row->visible,
        'parts' => array_map(fn($cmid) => [
            'name' => $modinfo->get_cm($cmid)->get_formatted_name(),
            'url' => $modinfo->get_cm($cmid)->url?->out(false),
        ], array_values(array_filter($modinfo->sections[$row->section] ?? [], fn($cmid) => $modinfo->get_cm($cmid)->url))),
        'plan' => $row->plan,
        'listening' => $row->listening,
        'mayapprove' => $mayapprove,
    ];
}
$waiting = count(array_filter($groups, fn($group) => !$group['approved']));
output_page::show('materials', ['materials' => $groups, 'waiting' => $waiting ? get_string('material_waiting', 'local_nika', $waiting) : '']);
