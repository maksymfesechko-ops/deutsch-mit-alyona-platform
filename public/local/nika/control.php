<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Commercial rules: what is broken and what the owner has decided.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\control;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('control');
$PAGE->set_primary_active_tab('local_nika_panel');

if (data_submitted()) {
    output_page::act(fn() => control::decide(required_param('rule', PARAM_ALPHAEXT), required_param('reason', PARAM_TEXT)));
}

$rules = control::check();
output_page::show('control', [
    'free' => !control::reasons('group'),
    'rules' => array_map(fn($rule, $state) => [
        'key' => $rule,
        'name' => get_string("rule_$rule", 'local_nika'),
        'state' => $state['broken'] ? ($state['decision'] ? 'blocked' : 'fail') : 'pass',
        'statename' => get_string('control_' . ($state['broken'] ? ($state['decision'] ? 'decided' : 'broken') : 'kept'), 'local_nika'),
        'actual' => $state['actual'],
        // This rule names what is missing instead of a figure.
        'open' => $rule === 'second_group' && $state['broken'],
        'norm' => $state['norm'],
        'reason' => $state['broken'] ? $state['reason'] : '',
        'decision' => $state['decision'] ? get_string('control_by', 'local_nika', [
            'name' => fullname(core_user::get_user($state['decision']['userid'])),
            'time' => output_page::time($state['decision']['time']),
            'reason' => $state['decision']['reason'],
        ]) : '',
        'maydecide' => $state['broken'] && !$state['decision'],
    ], array_keys($rules), $rules),
]);
