<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * First set-up of the school, step by step.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\availability;
use local_nika\economy;
use local_nika\launch;
use local_nika\offer;
use local_nika\output_page;
use local_nika\teacher;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$owner = has_capability('local/nika:manageschool', context_system::instance());
$first = teacher::get();
if (!$owner && $first->userid != $USER->id) {
    require_capability('local/nika:manageschool', context_system::instance());
}
output_page::start('launch');
$PAGE->set_primary_active_tab($owner ? 'local_nika_panel' : 'local_nika_schedule');

if (data_submitted()) {
    output_page::act(function () use ($owner) {
        $do = required_param('do', PARAM_ALPHA);
        if ($do === 'confirm') {
            launch::confirm(required_param('step', PARAM_ALPHA));
        } else if ($do === 'offer' && $owner) {
            $price = str_replace(',', '.', required_param('price', PARAM_RAW_TRIMMED));
            launch::set_offer(
                is_numeric($price) ? (int) round($price * 100) : -1,
                required_param('start', PARAM_RAW_TRIMMED),
                required_param('schedule', PARAM_TEXT),
            );
        } else if ($do === 'open' || $do === 'close') {
            launch::set_open($do === 'open');
        }
    });
}

$page = fn(string $name) => (new core\url("/local/nika/$name.php"))->out(false);
$config = get_config('local_nika');
$least = economy::calculate(economy::params())['min_price_first'];
$price = (int) ($config->offerprice ?? 0) / 100;
$facts = [
    'materials' => ($open = launch::unapproved()) ? get_string('launch_waiting', 'local_nika') . ': ' . implode('; ', $open) : '',
    'schedule' => implode('. ', array_map(fn($teacher) => teacher::name($teacher) . ': ' . availability::describe($teacher->id), teacher::all())),
    'finance' => get_string('economy_min_price_first', 'local_nika') . ': ' . ($least === null ? get_string('economy_never', 'local_nika') : offer::money((int) round($least * 100))),
    'price' => $price && $least !== null && $price < $least ? get_string('launch_lowprice', 'local_nika', offer::money((int) round($least * 100))) : '',
    'teacher' => get_string(match (true) {
        count(teacher::visible()) > 1 => 'look_several',
        !teacher::visible() => 'look_brand',
        (bool) teacher::visible()[0]['photo'] => 'look_photo',
        default => 'look_name',
    }, 'local_nika'),
    'contact' => implode('. ', array_map(
        fn($key, $ready) => get_string("contact_$key", 'local_nika') . ': ' . get_string($ready ? 'contact_ready' : 'contact_missing', 'local_nika'),
        array_keys(launch::connections()),
        launch::connections(),
    )),
    'open' => ($obstacles = launch::obstacles()) ? get_string('launch_obstacles', 'local_nika') . ': ' . implode('; ', $obstacles) : '',
];
$links = ['materials' => $first->userid == $USER->id ? 'materials' : '', 'schedule' => 'availability', 'finance' => $owner ? 'economy' : '', 'teacher' => 'teacher', 'open' => $owner ? 'gates' : ''];
output_page::show('launch', [
    'steps' => array_map(function (string $step, int $i) use ($facts, $links, $page, $owner) {
        $last = launch::confirmation($step);
        $confirmed = isset(launch::CONFIRMED_BY[$step]) && launch::is_confirmed($step);
        return [
            'number' => $i + 1,
            'key' => $step,
            'name' => get_string("launch_$step", 'local_nika'),
            'text' => get_string("launch_{$step}_text", 'local_nika'),
            'fact' => $facts[$step],
            'done' => launch::is_done($step),
            'url' => empty($links[$step]) ? '' : $page($links[$step]),
            'confirm' => !$confirmed && launch::may_confirm($step),
            'waits' => !$confirmed && isset(launch::CONFIRMED_BY[$step]) && !launch::may_confirm($step) ? get_string('launch_waits_' . launch::CONFIRMED_BY[$step], 'local_nika') : '',
            'confirmed' => $confirmed && $last['userid'] ? get_string('launch_by', 'local_nika', [
                'name' => fullname(core_user::get_user($last['userid'])), 'time' => output_page::time($last['time']),
            ]) : '',
            'isprice' => $step === 'price' && $owner,
            'isopen' => $step === 'open' && $owner,
        ];
    }, launch::STEPS, array_keys(launch::STEPS)),
    'count' => count(array_filter(launch::STEPS, launch::is_done(...))),
    'price' => $price ?: '',
    'start' => $config->offerstart ?? '',
    'schedule' => $config->offerschedule ?? '',
    'ready' => !$obstacles,
    'opened' => local_nika\site::is_open(),
]);
