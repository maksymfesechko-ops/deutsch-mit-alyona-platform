<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Settings of every module of the school.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\output_page;
use local_nika\setting;
use local_nika\system_map;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$modules = setting::editable();
if (!$modules) {
    require_capability('local/nika:manageschool', context_system::instance());
}
$module = optional_param('module', $modules[0], PARAM_ALPHA);
if (!in_array($module, $modules, true)) {
    throw new core\exception\moodle_exception('nopermissions', 'error', '', get_string('configure', 'local_nika'));
}
$owner = has_capability('local/nika:manageschool', context_system::instance());
output_page::start('configure', ['module' => $module]);
$PAGE->set_primary_active_tab($owner ? 'local_nika_panel' : 'local_nika_students');

if (data_submitted()) {
    output_page::act(function () use ($module) {
        if (optional_param('usual', false, PARAM_BOOL)) {
            setting::reset($module);
            return;
        }
        // Each value is checked by the rule of its setting.
        $values = optional_param_array('value', [], PARAM_RAW_TRIMMED);
        foreach (setting::MODULES[$module] as $name => [$kind]) {
            if ($kind === 'set') {
                $values[$name] = optional_param_array("set_$name", [], PARAM_ALPHANUMEXT);
            }
        }
        setting::save($module, $values);
    });
}

$page = fn(string $name) => ['name' => get_string($name, 'local_nika'), 'url' => (new core\url("/local/nika/$name.php"))->out(false)];
output_page::show('configure', [
    'modules' => array_map(fn($key) => [
        'name' => get_string("configure_$key", 'local_nika'),
        'url' => (new core\url('/local/nika/configure.php', ['module' => $key]))->out(false),
        'current' => $key === $module,
    ], $modules),
    'module' => setting::export($module),
    'pages' => array_map($page, [...(system_map::is_installed() ? ['map'] : []), ...($owner ? ['products', 'economy', 'availability', 'teacher', 'launch'] : [])]),
    'changes' => array_values(array_map(fn($change) => [
        'time' => output_page::time((int) $change->timecreated),
        'who' => $change->userid ? fullname(core_user::get_user($change->userid)) : '',
        'name' => $change->reason,
        'text' => "$change->oldvalue → $change->newvalue",
    ], $DB->get_records('local_nika_change', ['item' => 'setting'], 'id DESC', '*', 0, 10))),
]);
