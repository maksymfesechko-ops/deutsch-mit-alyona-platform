<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Event observers.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => \core\event\user_enrolment_deleted::class,
        'callback' => \local_nika\classroom::class . '::expel',
    ],
    [
        'eventname' => \core\event\user_enrolment_updated::class,
        'callback' => \local_nika\access::class . '::enrolment_updated',
    ],
    [
        'eventname' => \core\event\group_member_removed::class,
        'callback' => \local_nika\classroom::class . '::expel',
    ],
    [
        'eventname' => \core\event\user_updated::class,
        'callback' => \local_nika\access::class . '::user_updated',
    ],
    [
        'eventname' => \core\event\course_module_updated::class,
        'callback' => \local_nika\material::class . '::changed',
    ],
    [
        'eventname' => \core\event\course_module_created::class,
        'callback' => \local_nika\material::class . '::changed',
    ],
    [
        'eventname' => \core\event\question_updated::class,
        'callback' => \local_nika\material::class . '::changed',
    ],
    [
        'eventname' => \core\event\user_enrolment_created::class,
        'callback' => \local_nika\course_view::class . '::enrolled',
    ],
];
