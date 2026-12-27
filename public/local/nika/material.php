<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * One lesson: read, correct, check, approve, publish.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\material;
use local_nika\output_page;
use local_nika\words;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
require_login(null, false);
$material = material::get($id);
$context = context_course::instance($material->courseid);
require_capability('local/nika:teach', $context);
$name = ($material->number ? "$material->number. " : '') . format_string($material->name);
output_page::start('material', ['id' => $id], $name);
$PAGE->set_primary_active_tab('local_nika_materials');
$mayapprove = has_capability('local/nika:approve', $context, null, false);
$mayedit = has_capability('moodle/course:manageactivities', $context);

if (data_submitted()) {
    output_page::act(function () use ($material, $mayapprove, $mayedit) {
        $do = required_param('do', PARAM_ALPHA);
        if ($do === 'status') {
            $status = required_param('status', PARAM_ALPHA);
            if (!in_array($status, material::next($material, $mayapprove), true)) {
                throw new core\exception\moodle_exception('material_notapproved', 'local_nika');
            }
            material::set_status($material->id, $status, required_param('note', PARAM_TEXT));
            return;
        }
        if (!$mayedit) {
            throw new core\exception\moodle_exception('nopermissions', 'error', '', get_string('edit'));
        }
        if ($do === 'texts') {
            material::save_texts($material->id, required_param('plan', PARAM_RAW), required_param('listening', PARAM_RAW), $mayapprove);
        } else {
            words::save($material, required_param_array('word', PARAM_TEXT), $mayapprove);
        }
    });
}

$modinfo = get_fast_modinfo($material->courseid);
$section = $modinfo->get_section_info_by_id($material->sectionid, MUST_EXIST);
$parts = array_map(fn($cmid) => $modinfo->get_cm($cmid), $modinfo->sections[$section->sectionnum] ?? []);
if ($mayedit) {
    foreach (['plan', 'listening'] as $field) {
        editors_get_preferred_editor(FORMAT_HTML)->use_editor("nika-$field", ['context' => $context, 'autosave' => false]);
    }
}
output_page::show('material', [
    'state' => $material->status,
    'status' => get_string("material_$material->status", 'local_nika'),
    'explain' => get_string("material_{$material->status}_text", 'local_nika'),
    'approval' => $material->userid ? get_string('material_approvedby', 'local_nika', [
        'name' => fullname(core_user::get_user($material->userid)),
        'time' => output_page::time((int) $material->timeapproved),
    ]) : '',
    'next' => array_map(fn($status) => ['key' => $status, 'name' => get_string("material_$status", 'local_nika')], material::next($material, $mayapprove)),
    'mayapprove' => $mayapprove,
    'mayedit' => $mayedit,
    'parts' => array_values(array_map(fn($cm) => [
        'name' => $cm->get_formatted_name(),
        'url' => $cm->url?->out(false),
        'editurl' => (new core\url(...$cm->modname === 'quiz'
            ? ['/mod/quiz/edit.php', ['cmid' => $cm->id]]
            : ['/course/modedit.php', ['update' => $cm->id, 'return' => 1]]))->out(false),
    ], $parts)),
    'plan' => $material->plan,
    'listening' => $material->listening,
    'words' => words::of($material),
    'history' => array_values(array_map(fn($change) => [
        'time' => output_page::time((int) $change->timecreated),
        'who' => $change->userid ? fullname(core_user::get_user($change->userid)) : '',
        'text' => in_array($change->newvalue, material::STATUSES) ? get_string("material_$change->newvalue", 'local_nika') : '',
        'note' => $change->reason,
    ], material::history($id))),
]);
