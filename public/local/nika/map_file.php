<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Files of the map. They lie outside the website and only those who may see the map get them.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\system_map;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

require_login(null, false, null, false, true);
system_map::require_see();
$name = required_param('f', PARAM_FILE);
$path = system_map::path($name);
if (!$path) {
    send_file_not_found();
}
\core\session\manager::write_close();
send_file($path, $name, DAYSECS, 0, false, false, system_map::FILES[$name], false, ['cacheability' => 'private']);
