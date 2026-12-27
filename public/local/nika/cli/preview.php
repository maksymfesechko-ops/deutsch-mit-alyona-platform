<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Shows lessons the teacher has not approved yet to volunteers, or hides them again.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unknown] = cli_get_params(['on' => false, 'off' => false, 'help' => false]);
if ($unknown || $options['help'] || $options['on'] === $options['off']) {
    cli_writeln("php preview.php --on    volunteers see lessons nobody has approved yet, every page says so\nphp preview.php --off   students see only published lessons");
    exit($options['help'] ? 0 : 1);
}
\core\session\manager::set_user(get_admin());
set_config('preview', (int) $options['on'], 'local_nika');
if ($options['on']) {
    // The lessons and the first test. The other tests keep their secret until they are needed.
    foreach ($DB->get_records_select('local_nika_material', "status IN ('draft', 'aichecked') AND (kind = 'lesson' OR code = 'diagnostic')") as $material) {
        local_nika\material::set_status($material->id, 'testing', 'preview.php --on');
    }
}
local_nika\material::apply_preview();
cli_writeln(local_nika\material::is_preview() ? 'Volunteers see the lessons that are ready for a test.' : 'Students see only published lessons.');
