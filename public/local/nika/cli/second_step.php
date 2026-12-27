<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Switches the second step at login on, or helps a person who has lost the phone.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unknown] = cli_get_params(['enable' => false, 'reset' => '', 'help' => false]);
if ($unknown || $options['help'] || (!$options['enable'] && $options['reset'] === '')) {
    cli_writeln("php second_step.php --enable           a code from an app for administrators, teachers and owners\n"
        . 'php second_step.php --reset=USERNAME   forget the app of this person and end their sessions');
    exit($options['help'] ? 0 : 1);
}
if ($options['enable']) {
    local_nika\second_step::enable();
    cli_writeln('The second step is on.');
}
if ($options['reset'] !== '') {
    $user = $DB->get_record('user', ['username' => $options['reset'], 'deleted' => 0]) ?: cli_error('No such user.');
    cli_writeln('Forgotten: ' . local_nika\second_step::reset($user->id));
}
