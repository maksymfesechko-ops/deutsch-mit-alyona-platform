<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Web services used by the trainer, the classroom and the calculator.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_nika_calculate' => [
        'classname' => \local_nika\external\calculate::class,
        'description' => 'Economy of a package for the numbers in the form. Saves nothing.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
        'capabilities' => 'local/nika:manageschool',
    ],
    'local_nika_save_answer' => [
        'classname' => \local_nika\external\save_answer::class,
        'description' => 'Store the answer for one word and schedule its next repetition.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_nika_save_desk' => [
        'classname' => \local_nika\external\save_desk::class,
        'description' => 'Save what the teacher notes during a live lesson.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
        'capabilities' => 'local/nika:teach',
    ],
    'local_nika_check_reading' => [
        'classname' => \local_nika\external\check_reading::class,
        'description' => 'Which words of a sentence read aloud to repeat. Stores neither the voice nor the result.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
        // Other pages of the learner do not wait for the check.
        'readonlysession' => true,
    ],
    'local_nika_start_talk' => [
        'classname' => \local_nika\external\start_talk::class,
        'description' => 'Begin a talk with the artificial partner.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_nika_get_pass' => [
        'classname' => \local_nika\external\get_pass::class,
        'description' => 'A pass for the live classroom, made at the moment somebody enters.',
        'type' => 'read',
        'ajax' => true,
        // Guests of a trial lesson have a key instead of a login, the function checks both.
        'loginrequired' => false,
    ],
    'local_nika_get_lesson' => [
        'classname' => \local_nika\external\get_lesson::class,
        'description' => 'Material of one lesson for the live classroom.',
        'type' => 'read',
        'ajax' => true,
        // Guests of a trial lesson have a key instead of a login, the function checks both.
        'loginrequired' => false,
    ],
];
