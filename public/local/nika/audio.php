<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Sends the sound of a lesson or a word.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_nika\audio;

require_login(null, false, null, false, true);
$name = required_param('f', PARAM_PATH);
$path = isguestuser() || !audio::may_hear($name) ? null : audio::path($name);
if (!$path) {
    send_header_404();
    exit;
}
\core\session\manager::write_close();
send_file($path, basename($name), 30 * DAYSECS, 0, false, false, 'audio/mpeg', false, ['cacheability' => 'private']);
