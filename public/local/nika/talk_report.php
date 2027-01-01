<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The program of the speaking partner asks here whether a talk may begin and tells how long it was. People have no business here.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
require(__DIR__ . '/../../config.php');

$answer = $_SERVER['REQUEST_METHOD'] === 'POST' ? local_nika\talk::report(trim(file_get_contents('php://input', length: 4096))) : null;
header('Content-Type: application/json');
http_response_code($answer === null ? 403 : 200);
echo json_encode((object) $answer);
