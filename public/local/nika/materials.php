<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * All lessons and tests of the course with their state.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\material;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
[$courseid, $context] = output_page::teacher_course();
output_page::start('materials', ['course' => $courseid]);

$counts = array_count_values(array_column(material::all($courseid), 'status'));
$groups = array_map(fn($row) => [
    'name' => ($row->number ? "$row->number. " : '') . format_string($row->name),
    'reserve' => $row->kind === 'reserve',
    'state' => $row->status,
    'status' => get_string("material_$row->status", 'local_nika'),
    'shown' => $row->visible ? get_string($row->status === 'published' ? 'material_isopen' : 'material_istest', 'local_nika') : '',
    'url' => (new core\url('/local/nika/material.php', ['id' => $row->id]))->out(false),
], material::all($courseid));
// The first course and its continuations.
$courses = [];
foreach (array_unique(array_column($DB->get_records('local_nika_material', null, 'courseid', 'id, courseid'), 'courseid')) as $id) {
    if (has_capability('local/nika:teach', context_course::instance($id))) {
        $courses[] = [
            'name' => format_string(get_course($id)->fullname),
            'url' => (new core\url('/local/nika/materials.php', ['course' => $id]))->out(false),
            'current' => $id == $courseid,
        ];
    }
}
usort($courses, fn($a, $b) => strnatcmp($a['name'], $b['name']));
output_page::show('materials', [
    'courses' => count($courses) > 1 ? $courses : [],
    'materials' => array_values($groups),
    'counts' => array_map(fn($status) => [
        'name' => get_string("material_$status", 'local_nika'),
        'count' => $counts[$status] ?? 0,
    ], material::STATUSES),
]);
