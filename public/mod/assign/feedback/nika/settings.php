<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Where the checker of German runs.
 *
 * @package    assignfeedback_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$settings->add(new admin_setting_configtext(
    'assignfeedback_nika/url',
    get_string('url', 'assignfeedback_nika'),
    get_string('url_desc', 'assignfeedback_nika'),
    '',
    '/^(https?:\/\/\S+)?$/',
));
