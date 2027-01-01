<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Ticks a regular duty and goes back to "Today".
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

require_login(null, false);
require_sesskey();
local_nika\duty::tick(required_param('duty', PARAM_ALPHANUM), required_param('done', PARAM_BOOL));
redirect(new core\url('/my/courses.php', null, 'duties'));
