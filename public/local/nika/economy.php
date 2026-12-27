<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Economy of a package: change any number and see what follows.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\economy;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_capability('local/nika:manageschool', context_system::instance());
output_page::start('economy');
$PAGE->set_primary_active_tab('local_nika_panel');

if (data_submitted()) {
    output_page::act(function () {
        $values = economy::from_form(required_param_array('value', PARAM_RAW_TRIMMED));
        // A box that is not ticked is not sent.
        economy::save($values + ['admin_by_teacher' => 0]);
    });
}

$params = economy::params();
$PAGE->requires->js_call_amd('local_nika/economy', 'init');
output_page::show('economy', [
    'confirmed' => local_nika\launch::is_confirmed('finance'),
    'groups' => array_map(fn($group, $names) => [
        'name' => get_string("economy_$group", 'local_nika'),
        'open' => in_array($group, ['offer', 'work']),
        'fields' => array_map(function ($name) use ($params) {
            [, $least, $most, $kind] = economy::PARAMS[$name];
            $factor = $kind === 'part' ? 100 : 1;
            return [
                'key' => $name,
                'name' => get_string("economy_$name", 'local_nika'),
                'unit' => ['eur' => '€', 'part' => '%', 'minutes' => get_string('min')][$kind] ?? '',
                'flag' => $kind === 'flag',
                'checked' => $kind === 'flag' && $params[$name],
                'value' => round($params[$name] * $factor, 4),
                'least' => $least * $factor,
                'most' => $most * $factor,
                'step' => $kind === 'number' ? 1 : 'any',
            ];
        }, $names),
    ], array_keys(economy::GROUPS), economy::GROUPS),
    'result' => $OUTPUT->render_from_template('local_nika/economy_result', economy::export($params)),
]);
